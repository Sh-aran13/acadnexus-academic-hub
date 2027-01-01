<?php
// faculty/register.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/file_service.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    header('Location: ../' . $_SESSION['role'] . '/dashboard.php');
    exit();
}

$pdo = getDBConnection();
$departments = $pdo->query("SELECT id, code, name FROM departments ORDER BY name ASC")->fetchAll();
$deptIds = array_map(fn($d) => (int)$d['id'], $departments);

$genders = ['Male', 'Female', 'Other', 'Prefer not to say'];
$designations = [
    'Assistant Professor',
    'Associate Professor',
    'Professor',
    'Head of Department',
    'Visiting Faculty',
    'Guest Faculty',
    'Lecturer'
];
$qualifications = ['B.Tech', 'B.E.', 'M.Tech', 'M.E.', 'MCA', 'M.Sc', 'MBA', 'PhD', 'Other'];

$errors = [];
$old = $_POST ?? [];
$successData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();

    // Step 1: Personal
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = trim($_POST['phone'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $gender    = trim($_POST['gender'] ?? '');

    // Step 2: Professional
    // Auto-generate unique Faculty Employee ID in FACXXXX format
    $facultyIdNum = '';
    $chkEmp = $pdo->prepare('SELECT 1 FROM faculty_profiles WHERE UPPER(faculty_id_number) = UPPER(?) LIMIT 1');
    for ($attempt = 0; $attempt < 50; $attempt++) {
        $candidateEmp = 'FAC' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $chkEmp->execute([$candidateEmp]);
        if (!$chkEmp->fetchColumn()) {
            $facultyIdNum = $candidateEmp;
            break;
        }
    }
    if ($facultyIdNum === '') {
        $facultyIdNum = 'FAC' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }
    $departmentId   = (int)($_POST['department_id'] ?? 0);
    $designation    = trim($_POST['designation'] ?? '');
    $qualification  = trim($_POST['qualification'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $joiningDate    = trim($_POST['joining_date'] ?? '');
    $expRaw         = trim($_POST['experience_years'] ?? '');
    $officeRoom     = trim($_POST['office_room'] ?? '');

    // Step 3: Additional
    $bio               = trim($_POST['bio'] ?? '');
    $researchInterests = trim($_POST['research_interests'] ?? '');
    $linkedinUrl       = trim($_POST['linkedin_url'] ?? '');
    $scholarUrl        = trim($_POST['google_scholar_url'] ?? '');
    $portfolioUrl      = trim($_POST['portfolio_url'] ?? '');

    // Step 4: Security
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($firstName === '') $errors[] = 'First Name is required.';
    if ($lastName === '')  $errors[] = 'Last Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid Official Email address.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = 'Please enter a valid Mobile Number.';
    }
    if ($dob !== '') {
        $dobObj = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $dob || $dobObj > new DateTime('today')) {
            $errors[] = 'Date of Birth must be a valid past date.';
        }
    }
    if ($gender !== '' && !in_array($gender, $genders, true)) {
        $errors[] = 'Invalid gender selection.';
    }

    if ($facultyIdNum === '' || strlen($facultyIdNum) < 3 || strlen($facultyIdNum) > 50) {
        $errors[] = 'Faculty Employee ID is required (3–50 characters).';
    }
    if (!in_array($departmentId, $deptIds, true)) {
        $errors[] = 'Please select a valid Department.';
    }
    if (!in_array($designation, $designations, true)) {
        $errors[] = 'Please select a valid Designation.';
    }
    if (!in_array($qualification, $qualifications, true)) {
        $errors[] = 'Please select a valid Highest Qualification.';
    }
    if ($specialization === '') {
        $errors[] = 'Area of Specialization is required.';
    }
    $joinObj = DateTime::createFromFormat('Y-m-d', $joiningDate);
    if (!$joinObj || $joinObj->format('Y-m-d') !== $joiningDate || $joinObj > new DateTime('today')) {
        $errors[] = 'Date of Joining must be a valid date not in the future.';
    }

    $experienceYears = null;
    if ($expRaw !== '') {
        if (!ctype_digit($expRaw) || (int)$expRaw < 0 || (int)$expRaw > 60) {
            $errors[] = 'Years of Experience must be a non-negative whole number.';
        } else {
            $experienceYears = (int)$expRaw;
        }
    }

    foreach (['LinkedIn URL' => $linkedinUrl, 'Google Scholar URL' => $scholarUrl, 'Portfolio URL' => $portfolioUrl] as $label => $u) {
        if ($u !== '' && !filter_var($u, FILTER_VALIDATE_URL)) {
            $errors[] = "$label must be a valid URL.";
        }
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    if (empty($errors)) {
        $chkEmail = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $chkEmail->execute([$email]);
        if ($chkEmail->fetchColumn()) {
            $errors[] = 'An account with this Email already exists.';
        }

        $chkEmp = $pdo->prepare('SELECT 1 FROM faculty_profiles WHERE UPPER(faculty_id_number) = UPPER(?) LIMIT 1');
        $chkEmp->execute([$facultyIdNum]);
        if ($chkEmp->fetchColumn()) {
            $errors[] = 'This Faculty Employee ID is already registered.';
        }
    }

    $avatarPath = null;
    if (empty($errors) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Failed to upload profile photo.';
        } else {
            $deptSlug = 'General';
            foreach ($departments as $d) {
                if ((int)$d['id'] === $departmentId) {
                    $deptSlug = $d['name'];
                    break;
                }
            }
            $up = FileService::upload($_FILES['avatar'], 'avatar', "faculty/{$deptSlug}/{$facultyIdNum}/profile");
            if (!$up['success']) {
                $errors[] = $up['error'] ?? 'Invalid profile photo.';
            } else {
                $avatarPath = $up['file_path'];
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $uniqueCode = generateUniqueCode($pdo);
            $username   = generateUniqueUsername($pdo, 'faculty', $facultyIdNum);
            $hash       = password_hash($password, PASSWORD_DEFAULT);

            $uStmt = $pdo->prepare("
                INSERT INTO users (unique_code, email, username, password_hash, role, status)
                VALUES (?, ?, ?, ?, 'faculty', 'pending')
                RETURNING id
            ");
            $uStmt->execute([$uniqueCode, $email, $username, $hash]);
            $newUserId = (int)$uStmt->fetchColumn();

            $fStmt = $pdo->prepare("
                INSERT INTO faculty_profiles (
                    user_id, faculty_id_number, first_name, last_name, gender, dob, phone,
                    department_id, designation, qualification, specialization, joining_date,
                    experience_years, office_room, avatar, bio, research_interests,
                    linkedin_url, google_scholar_url, portfolio_url
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?
                )
            ");
            $fStmt->execute([
                $newUserId,
                $facultyIdNum,
                $firstName,
                $lastName,
                $gender !== '' ? $gender : null,
                $dob !== '' ? $dob : null,
                $phone,
                $departmentId,
                $designation,
                $qualification,
                $specialization,
                $joiningDate,
                $experienceYears,
                $officeRoom !== '' ? $officeRoom : null,
                $avatarPath,
                $bio !== '' ? $bio : null,
                $researchInterests !== '' ? $researchInterests : null,
                $linkedinUrl !== '' ? $linkedinUrl : null,
                $scholarUrl !== '' ? $scholarUrl : null,
                $portfolioUrl !== '' ? $portfolioUrl : null
            ]);

            $pdo->commit();

            setToast('success', 'Faculty registration successful! Your AcadNexus account has been created.');
            $successData = [
                'name'       => $firstName . ' ' . $lastName,
                'uniqueCode' => $uniqueCode,
                'empId'      => $facultyIdNum,
                'status'     => 'Pending Admin Approval'
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($avatarPath) {
                FileService::delete($avatarPath);
            }
            error_log('Faculty registration error: ' . $e->getMessage());
            $errors[] = 'Registration could not be completed. Please verify your details and try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Registration | AcadNexus</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 45%, #f0f9ff 100%);
            color: #0f172a;
            padding: 32px 16px;
        }
        .reg-wrap { max-width: 820px; margin: 0 auto; }
        .reg-header {
            background: linear-gradient(135deg, #1e1b4b 0%, #3730a3 50%, #4f46e5 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 28px 32px;
            margin-bottom: 24px;
            box-shadow: 0 14px 36px rgba(55, 48, 163, 0.24);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .reg-header h1 { margin: 0 0 6px; font-size: 24px; font-weight: 800; }
        .reg-header p { margin: 0; font-size: 13.5px; opacity: 0.92; }
        .reg-switch {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            text-decoration: none;
            padding: 9px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
        .reg-card {
            background: #ffffff;
            border-radius: 22px;
            border: 1px solid #e2e8f0;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .stepper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 28px;
        }
        .step-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12.5px;
            font-weight: 700;
            color: #64748b;
        }
        .step-item.active { background: #eef2ff; border-color: #6366f1; color: #3730a3; }
        .step-item.done { background: #4338ca; border-color: #4338ca; color: #ffffff; }
        .step-num {
            width: 24px; height: 24px; border-radius: 8px;
            background: rgba(15, 23, 42, 0.08);
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; flex-shrink: 0;
        }
        .step-item.active .step-num { background: #4f46e5; color: #ffffff; }
        .step-item.done .step-num { background: rgba(255, 255, 255, 0.25); color: #ffffff; }

        .step-pane { display: none; }
        .step-pane.active { display: block; animation: fadeIn 0.22s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        @media (max-width: 640px) { .grid-2, .stepper { grid-template-columns: 1fr; } }
        .fg { margin-bottom: 16px; }
        .fg label { display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        .req { color: #dc2626; }
        .fc {
            width: 100%; padding: 11px 14px; border-radius: 12px;
            border: 1px solid #cbd5e1; font-size: 14px; color: #0f172a; background: #ffffff;
        }
        .fc:focus { outline: none; border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.16); }
        .err-box {
            background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
            border-radius: 14px; padding: 14px 18px; margin-bottom: 20px; font-size: 13.5px;
        }
        .err-box ul { margin: 6px 0 0; padding-left: 18px; }
        .step-actions {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 24px; padding-top: 18px; border-top: 1px solid #f1f5f9;
        }
        .btn {
            padding: 11px 22px; border-radius: 12px; font-size: 14px; font-weight: 700;
            cursor: pointer; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-prev { background: #f1f5f9; color: #334155; }
        .btn-next { background: linear-gradient(135deg, #6366f1, #4338ca); color: #ffffff; box-shadow: 0 6px 16px rgba(67, 56, 202, 0.25); }
        .btn-next:disabled { opacity: 0.6; cursor: not-allowed; }
        .pw-wrap { position: relative; }
        .pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #64748b; font-size: 12px; font-weight: 700; cursor: pointer;
        }
        .strength-bar { height: 6px; border-radius: 999px; background: #e2e8f0; margin-top: 8px; overflow: hidden; }
        .strength-fill { height: 100%; width: 0%; transition: width 0.2s ease, background 0.2s ease; }
        .success-box { text-align: center; padding: 20px 10px; }
        .success-meta {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px;
            padding: 18px; max-width: 440px; margin: 20px auto; text-align: left; font-size: 14px;
        }
        .success-meta div { margin-bottom: 8px; }
        .success-meta div:last-child { margin-bottom: 0; }
    </style>
</head>
<body>
<div class="reg-wrap">
    <div class="reg-header">
        <div>
            <h1>👨‍🏫 Faculty Registration</h1>
            <p>Create your official AcadNexus university faculty account.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="../login.php" class="reg-switch">Sign In</a>
        </div>
    </div>

    <div class="reg-card">
        <?php if ($successData): ?>
            <div class="success-box">
                <div style="font-size: 48px; margin-bottom: 10px;">🎉</div>
                <h2 style="margin: 0 0 8px; color: #3730a3;">Registration Successful!</h2>
                <p style="margin: 0; color: #475569; font-size: 14.5px;">
                    Faculty registration successful! Your AcadNexus account has been created.
                </p>
                <div class="success-meta">
                    <div><strong>Full Name:</strong> <?php echo htmlspecialchars($successData['name']); ?></div>
                    <div><strong>AcadNexus Unique Code:</strong> <span style="color: #4338ca; font-weight: 800;"><?php echo htmlspecialchars($successData['uniqueCode']); ?></span></div>
                    <div><strong>Faculty Employee ID:</strong> <?php echo htmlspecialchars($successData['empId']); ?></div>
                    <div><strong>Account Status:</strong> <span style="color: #b45309; font-weight: 700;"><?php echo htmlspecialchars($successData['status']); ?></span></div>
                </div>
                <p style="font-size: 13px; color: #64748b;">Redirecting to login page in 3 seconds...</p>
                <a href="../login.php" class="btn btn-next">Go to Login Now →</a>
            </div>
            <script>
                setTimeout(function () { window.location.href = '../login.php'; }, 3000);
            </script>
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="err-box">
                    <strong>Please fix the following issues:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?php echo htmlspecialchars($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="stepper" id="stepper">
                <div class="step-item active" data-step="1"><span class="step-num">1</span> Personal</div>
                <div class="step-item" data-step="2"><span class="step-num">2</span> Professional</div>
                <div class="step-item" data-step="3"><span class="step-num">3</span> Additional</div>
                <div class="step-item" data-step="4"><span class="step-num">4</span> Security</div>
            </div>

            <form id="facultyRegForm" action="register.php" method="POST" enctype="multipart/form-data" novalidate>
                <?php echo csrfField(); ?>

                <!-- STEP 1: PERSONAL -->
                <div class="step-pane active" data-step="1">
                    <div class="grid-2">
                        <div class="fg">
                            <label>First Name <span class="req">*</span></label>
                            <input type="text" name="first_name" class="fc" required value="<?php echo htmlspecialchars($old['first_name'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>Last Name <span class="req">*</span></label>
                            <input type="text" name="last_name" class="fc" required value="<?php echo htmlspecialchars($old['last_name'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>Official Email <span class="req">*</span></label>
                            <input type="email" name="email" class="fc" required value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" placeholder="faculty@university.edu">
                        </div>
                        <div class="fg">
                            <label>Mobile Number <span class="req">*</span></label>
                            <input type="tel" name="phone" class="fc" required value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>" placeholder="+91 9876543210">
                        </div>
                        <div class="fg">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="fc" max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($old['dob'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>Gender</label>
                            <select name="gender" class="fc">
                                <option value="">-- Select Gender --</option>
                                <?php foreach ($genders as $g): ?>
                                    <option value="<?php echo htmlspecialchars($g); ?>" <?php echo (($old['gender'] ?? '') === $g) ? 'selected' : ''; ?>><?php echo htmlspecialchars($g); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="fg">
                        <label>Profile Photo (Optional, JPG/PNG)</label>
                        <input type="file" name="avatar" class="fc" accept="image/png, image/jpeg, image/jpg">
                    </div>
                    <div class="step-actions">
                        <span></span>
                        <button type="button" class="btn btn-next" onclick="nextStep(1)">Next: Professional Info →</button>
                    </div>
                </div>

                <!-- STEP 2: PROFESSIONAL -->
                <div class="step-pane" data-step="2">
                    <div class="grid-2">
                        <div class="fg">
                            <label>Department <span class="req">*</span></label>
                            <select name="department_id" class="fc" required>
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo (int)$d['id']; ?>" <?php echo ((int)($old['department_id'] ?? 0) === (int)$d['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($d['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Designation <span class="req">*</span></label>
                            <select name="designation" class="fc" required>
                                <option value="">-- Select Designation --</option>
                                <?php foreach ($designations as $des): ?>
                                    <option value="<?php echo htmlspecialchars($des); ?>" <?php echo (($old['designation'] ?? '') === $des) ? 'selected' : ''; ?>><?php echo htmlspecialchars($des); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Highest Qualification <span class="req">*</span></label>
                            <select name="qualification" class="fc" required>
                                <option value="">-- Select Qualification --</option>
                                <?php foreach ($qualifications as $q): ?>
                                    <option value="<?php echo htmlspecialchars($q); ?>" <?php echo (($old['qualification'] ?? '') === $q) ? 'selected' : ''; ?>><?php echo htmlspecialchars($q); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Area of Specialization <span class="req">*</span></label>
                            <input type="text" name="specialization" class="fc" required value="<?php echo htmlspecialchars($old['specialization'] ?? ''); ?>" placeholder="e.g. Artificial Intelligence">
                        </div>
                        <div class="fg">
                            <label>Date of Joining <span class="req">*</span></label>
                            <input type="date" name="joining_date" class="fc" required max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($old['joining_date'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>Years of Experience (Optional)</label>
                            <input type="number" min="0" max="60" name="experience_years" class="fc" value="<?php echo htmlspecialchars($old['experience_years'] ?? ''); ?>" placeholder="Leave blank if N/A">
                        </div>
                        <div class="fg">
                            <label>Office Room Number (Optional)</label>
                            <input type="text" name="office_room" class="fc" value="<?php echo htmlspecialchars($old['office_room'] ?? ''); ?>" placeholder="e.g. AB2-104">
                        </div>
                    </div>
                    <div class="step-actions">
                        <button type="button" class="btn btn-prev" onclick="prevStep(2)">← Back</button>
                        <button type="button" class="btn btn-next" onclick="nextStep(2)">Next: Additional Info →</button>
                    </div>
                </div>

                <!-- STEP 3: ADDITIONAL -->
                <div class="step-pane" data-step="3">
                    <div class="fg">
                        <label>Faculty Biography (Optional)</label>
                        <textarea name="bio" rows="3" class="fc" placeholder="Brief academic background..."><?php echo htmlspecialchars($old['bio'] ?? ''); ?></textarea>
                    </div>
                    <div class="fg">
                        <label>Research Interests (Optional)</label>
                        <input type="text" name="research_interests" class="fc" value="<?php echo htmlspecialchars($old['research_interests'] ?? ''); ?>" placeholder="e.g. Machine Learning, Cloud Security">
                    </div>
                    <div class="grid-2">
                        <div class="fg">
                            <label>LinkedIn Profile URL</label>
                            <input type="url" name="linkedin_url" class="fc" value="<?php echo htmlspecialchars($old['linkedin_url'] ?? ''); ?>" placeholder="https://linkedin.com/in/...">
                        </div>
                        <div class="fg">
                            <label>Google Scholar URL</label>
                            <input type="url" name="google_scholar_url" class="fc" value="<?php echo htmlspecialchars($old['google_scholar_url'] ?? ''); ?>" placeholder="https://scholar.google.com/...">
                        </div>
                    </div>
                    <div class="fg">
                        <label>Research Portfolio URL</label>
                        <input type="url" name="portfolio_url" class="fc" value="<?php echo htmlspecialchars($old['portfolio_url'] ?? ''); ?>" placeholder="https://...">
                    </div>
                    <div class="step-actions">
                        <button type="button" class="btn btn-prev" onclick="prevStep(3)">← Back</button>
                        <button type="button" class="btn btn-next" onclick="nextStep(3)">Next: Account Security →</button>
                    </div>
                </div>

                <!-- STEP 4: ACCOUNT SECURITY -->
                <div class="step-pane" data-step="4">
                    <div class="grid-2">
                        <div class="fg">
                            <label>Password (min. 8 characters) <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input type="password" id="pwInput" name="password" class="fc" required minlength="8" oninput="checkStrength()">
                                <button type="button" class="pw-toggle" onclick="togglePw('pwInput', this)">Show</button>
                            </div>
                            <div class="strength-bar"><div id="strengthFill" class="strength-fill"></div></div>
                            <div id="strengthText" style="font-size: 11.5px; color: #64748b; margin-top: 4px;"></div>
                        </div>
                        <div class="fg">
                            <label>Confirm Password <span class="req">*</span></label>
                            <div class="pw-wrap">
                                <input type="password" id="pwConfirm" name="confirm_password" class="fc" required minlength="8">
                                <button type="button" class="pw-toggle" onclick="togglePw('pwConfirm', this)">Show</button>
                            </div>
                        </div>
                    </div>
                    <p style="font-size: 12.5px; color: #64748b; margin: 4px 0 0;">
                        Your AcadNexus Unique Code and Username will be generated automatically upon registration.
                    </p>
                    <div class="step-actions">
                        <button type="button" class="btn btn-prev" onclick="prevStep(4)">← Back</button>
                        <button type="submit" id="submitBtn" class="btn btn-next">Complete Registration ✓</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
let currentStep = 1;

function showStep(step) {
    currentStep = step;
    document.querySelectorAll('.step-pane').forEach(p => {
        p.classList.toggle('active', parseInt(p.dataset.step, 10) === step);
    });
    document.querySelectorAll('.step-item').forEach(s => {
        const n = parseInt(s.dataset.step, 10);
        s.classList.toggle('active', n === step);
        s.classList.toggle('done', n < step);
    });
}

function validateStep(step) {
    const pane = document.querySelector('.step-pane[data-step="' + step + '"]');
    const inputs = pane.querySelectorAll('input[required], select[required], textarea[required]');
    for (const el of inputs) {
        if (!el.checkValidity()) {
            el.reportValidity();
            return false;
        }
    }
    return true;
}

function nextStep(step) {
    if (validateStep(step)) showStep(step + 1);
}

function prevStep(step) {
    showStep(step - 1);
}

function togglePw(id, btn) {
    const el = document.getElementById(id);
    if (el.type === 'password') {
        el.type = 'text';
        btn.textContent = 'Hide';
    } else {
        el.type = 'password';
        btn.textContent = 'Show';
    }
}

function checkStrength() {
    const v = document.getElementById('pwInput').value;
    const fill = document.getElementById('strengthFill');
    const txt = document.getElementById('strengthText');
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const widths = ['0%', '25%', '50%', '75%', '100%'];
    const colors = ['#e2e8f0', '#ef4444', '#f59e0b', '#3b82f6', '#10b981'];
    const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
    fill.style.width = widths[score];
    fill.style.background = colors[score];
    txt.textContent = score ? 'Strength: ' + labels[score] : '';
}

document.getElementById('facultyRegForm')?.addEventListener('submit', function (e) {
    if (!validateStep(4)) {
        e.preventDefault();
        return;
    }
    const p1 = document.getElementById('pwInput').value;
    const p2 = document.getElementById('pwConfirm').value;
    if (p1 !== p2) {
        e.preventDefault();
        alert('Password and Confirm Password do not match.');
        return;
    }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.textContent = 'Creating Account...';
});
</script>
</body>
</html>

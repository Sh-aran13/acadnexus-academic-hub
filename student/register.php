<?php
// student/register.php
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

$programs = ['B.Tech', 'M.Tech', 'B.Sc', 'M.Sc', 'BCA', 'MCA', 'MBA', 'Other'];
$genders = ['Male', 'Female', 'Other', 'Prefer not to say'];
$sections = ['A', 'B', 'C', 'D', 'E', 'F'];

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

    // Step 2: Academic
    $hallTicket     = normalizeAcademicId($_POST['student_id_number'] ?? '');
    $regNumber      = normalizeAcademicId($_POST['reg_number'] ?? '');
    $departmentId   = (int)($_POST['department_id'] ?? 0);
    $program        = trim($_POST['program'] ?? '');
    $yearOfStudy    = (int)($_POST['year_of_study'] ?? 0);
    $semester       = (int)($_POST['semester'] ?? 0);
    $section        = strtoupper(trim($_POST['section'] ?? ''));
    $admissionYear  = (int)($_POST['admission_year'] ?? 0);
    $graduationYear = (int)($_POST['graduation_year'] ?? 0);
    $cgpaRaw        = trim($_POST['cgpa'] ?? '');

    // Step 3: Address
    $address    = trim($_POST['address'] ?? '');
    $city       = trim($_POST['city'] ?? '');
    $state      = trim($_POST['state'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');

    // Step 4: Security
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Server-side validation
    if ($firstName === '') $errors[] = 'First Name is required.';
    if ($lastName === '')  $errors[] = 'Last Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid University Email address.';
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

    if ($hallTicket === '' || strlen($hallTicket) < 3 || strlen($hallTicket) > 50) {
        $errors[] = 'Hall Ticket Number / Student ID is required (3–50 characters).';
    }
    if (!in_array($departmentId, $deptIds, true)) {
        $errors[] = 'Please select a valid Department.';
    }
    if (!in_array($program, $programs, true)) {
        $errors[] = 'Please select a valid Program / Degree.';
    }
    if ($yearOfStudy < 1 || $yearOfStudy > 5) {
        $errors[] = 'Please select a valid Year of Study.';
    }
    $validSemesters = [($yearOfStudy * 2) - 1, $yearOfStudy * 2];
    if (!in_array($semester, $validSemesters, true)) {
        $errors[] = 'Selected Semester is not compatible with the Year of Study.';
    }
    if (!in_array($section, $sections, true)) {
        $errors[] = 'Please select a valid Section.';
    }
    $currentYear = (int)date('Y');
    if ($admissionYear < 1990 || $admissionYear > $currentYear + 1) {
        $errors[] = 'Please enter a valid Admission Year.';
    }
    if ($graduationYear < $admissionYear || $graduationYear > $admissionYear + 8) {
        $errors[] = 'Expected Graduation Year must not precede Admission Year.';
    }

    $cgpa = null;
    if ($cgpaRaw !== '') {
        if (!is_numeric($cgpaRaw) || (float)$cgpaRaw < 0 || (float)$cgpaRaw > 10) {
            $errors[] = 'Current CGPA must be between 0.00 and 10.00.';
        } else {
            $cgpa = round((float)$cgpaRaw, 2);
        }
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and Confirm Password do not match.';
    }

    // Duplicate checks
    if (empty($errors)) {
        $chkEmail = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $chkEmail->execute([$email]);
        if ($chkEmail->fetchColumn()) {
            $errors[] = 'An account with this Email already exists.';
        }

        $chkHt = $pdo->prepare('SELECT 1 FROM student_profiles WHERE UPPER(student_id_number) = UPPER(?) LIMIT 1');
        $chkHt->execute([$hallTicket]);
        if ($chkHt->fetchColumn()) {
            $errors[] = 'This Hall Ticket Number / Student ID is already registered.';
        }
    }

    // Optional avatar upload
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
            $up = FileService::upload($_FILES['avatar'], 'avatar', "student/{$deptSlug}/{$hallTicket}/profile");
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
            $username   = generateUniqueUsername($pdo, 'student', $hallTicket);
            $hash       = password_hash($password, PASSWORD_DEFAULT);

            $uStmt = $pdo->prepare("
                INSERT INTO users (unique_code, email, username, password_hash, role, status)
                VALUES (?, ?, ?, ?, 'student', 'pending')
                RETURNING id
            ");
            $uStmt->execute([$uniqueCode, $email, $username, $hash]);
            $newUserId = (int)$uStmt->fetchColumn();

            $sStmt = $pdo->prepare("
                INSERT INTO student_profiles (
                    user_id, student_id_number, reg_number, first_name, last_name,
                    gender, dob, phone, department_id, program, year_of_study,
                    semester, section, admission_year, graduation_year, cgpa,
                    address, city, state, postal_code, avatar
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?
                )
            ");
            $sStmt->execute([
                $newUserId,
                $hallTicket,
                $regNumber !== '' ? $regNumber : null,
                $firstName,
                $lastName,
                $gender !== '' ? $gender : null,
                $dob !== '' ? $dob : null,
                $phone,
                $departmentId,
                $program,
                $yearOfStudy,
                $semester,
                $section,
                $admissionYear,
                $graduationYear,
                $cgpa,
                $address !== '' ? $address : null,
                $city !== '' ? $city : null,
                $state !== '' ? $state : null,
                $postalCode !== '' ? $postalCode : null,
                $avatarPath
            ]);

            $pdo->commit();

            setToast('success', 'Student registration successful! Your AcadNexus account has been created.');
            $successData = [
                'name'       => $firstName . ' ' . $lastName,
                'uniqueCode' => $uniqueCode,
                'hallTicket' => $hallTicket,
                'status'     => 'Pending Admin Approval'
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($avatarPath) {
                FileService::delete($avatarPath);
            }
            error_log('Student registration error: ' . $e->getMessage());
            $errors[] = 'Registration could not be completed. Please verify your details and try again.';
        }
    }
}

$currentYear = (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | AcadNexus</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #F7F4ED;
            color: #1F2933;
            padding: 32px 16px;
        }
        .reg-wrap {
            max-width: 820px;
            margin: 0 auto;
        }
        .reg-header {
            background: linear-gradient(135deg, #263238 0%, #1B252B 65%, #C2410C 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 28px 32px;
            margin-bottom: 24px;
            box-shadow: 0 14px 36px rgba(38, 50, 56, 0.22);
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
            transition: all 0.2s ease;
        }
        .step-item.active {
            background: #FFEDD5;
            border-color: #C2410C;
            color: #9A3412;
        }
        .step-item.done {
            background: #263238;
            border-color: #263238;
            color: #ffffff;
        }
        .step-num {
            width: 24px;
            height: 24px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            flex-shrink: 0;
        }
        .step-item.active .step-num { background: #C2410C; color: #ffffff; }
        .step-item.done .step-num { background: rgba(255, 255, 255, 0.25); color: #ffffff; }

        .step-pane { display: none; }
        .step-pane.active { display: block; animation: fadeIn 0.22s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
        @media (max-width: 640px) {
            .grid-2, .stepper { grid-template-columns: 1fr; }
        }
        .fg { margin-bottom: 16px; }
        .fg label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .req { color: #dc2626; }
        .fc {
            width: 100%;
            padding: 11px 14px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            font-size: 14px;
            color: #0f172a;
            background: #ffffff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .fc:focus {
            outline: none;
            border-color: #C2410C;
            box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.16);
        }
        .err-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 20px;
            font-size: 13.5px;
        }
        .err-box ul { margin: 6px 0 0; padding-left: 18px; }
        .step-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #f1f5f9;
        }
        .btn {
            padding: 11px 22px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-prev { background: #f1f5f9; color: #334155; }
        .btn-next { background: linear-gradient(135deg, #C2410C, #9A3412); color: #ffffff; box-shadow: 0 6px 16px rgba(194, 65, 12, 0.25); }
        .btn-next:disabled { opacity: 0.6; cursor: not-allowed; }
        .pw-wrap { position: relative; }
        .pw-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .strength-bar {
            height: 6px;
            border-radius: 999px;
            background: #e2e8f0;
            margin-top: 8px;
            overflow: hidden;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.2s ease, background 0.2s ease;
        }
        .inline-err {
            color: #dc2626;
            font-size: 12px;
            font-weight: 600;
            margin-top: 4px;
            display: none;
        }
        .success-box {
            text-align: center;
            padding: 20px 10px;
        }
        .success-meta {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 18px;
            max-width: 440px;
            margin: 20px auto;
            text-align: left;
            font-size: 14px;
        }
        .success-meta div { margin-bottom: 8px; }
        .success-meta div:last-child { margin-bottom: 0; }
    </style>
</head>
<body>
<div class="reg-wrap">
    <div class="reg-header">
        <div>
            <h1>🎓 Student Registration</h1>
            <p>Create your official AcadNexus university student account.</p>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="../login.php" class="reg-switch">Sign In</a>
        </div>
    </div>

    <div class="reg-card">
        <?php if ($successData): ?>
            <div class="success-box">
                <div style="font-size: 48px; margin-bottom: 10px;">🎉</div>
                <h2 style="margin: 0 0 8px; color: #065f46;">Registration Successful!</h2>
                <p style="margin: 0; color: #475569; font-size: 14.5px;">
                    Student registration successful! Your AcadNexus account has been created.
                </p>
                <div class="success-meta">
                    <div><strong>Full Name:</strong> <?php echo htmlspecialchars($successData['name']); ?></div>
                    <div><strong>AcadNexus Unique Code:</strong> <span style="color: #047857; font-weight: 800;"><?php echo htmlspecialchars($successData['uniqueCode']); ?></span></div>
                    <div><strong>Hall Ticket / Student ID:</strong> <?php echo htmlspecialchars($successData['hallTicket']); ?></div>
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
                <div class="step-item" data-step="2"><span class="step-num">2</span> Academic</div>
                <div class="step-item" data-step="3"><span class="step-num">3</span> Address</div>
                <div class="step-item" data-step="4"><span class="step-num">4</span> Security</div>
            </div>

            <form id="studentRegForm" action="register.php" method="POST" enctype="multipart/form-data" novalidate>
                <?php echo csrfField(); ?>

                <!-- STEP 1: PERSONAL INFORMATION -->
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
                            <label>University Email <span class="req">*</span></label>
                            <input type="email" name="email" class="fc" required value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" placeholder="name@university.edu">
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
                        <button type="button" class="btn btn-next" onclick="nextStep(1)">Next: Academic Info →</button>
                    </div>
                </div>

                <!-- STEP 2: ACADEMIC INFORMATION -->
                <div class="step-pane" data-step="2">
                    <div class="grid-2">
                        <div class="fg">
                            <label>Hall Ticket Number / Student ID <span class="req">*</span></label>
                            <input type="text" name="student_id_number" class="fc" required value="<?php echo htmlspecialchars($old['student_id_number'] ?? ''); ?>" placeholder="e.g. 22VV1A1201" style="text-transform: uppercase;">
                        </div>
                        <div class="fg">
                            <label>University Registration Number</label>
                            <input type="text" name="reg_number" class="fc" value="<?php echo htmlspecialchars($old['reg_number'] ?? ''); ?>" placeholder="Optional" style="text-transform: uppercase;">
                        </div>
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
                            <label>Program / Degree <span class="req">*</span></label>
                            <select name="program" id="programSelect" class="fc" required>
                                <option value="">-- Select Program --</option>
                                <?php foreach ($programs as $p): ?>
                                    <option value="<?php echo htmlspecialchars($p); ?>" <?php echo (($old['program'] ?? '') === $p) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Year of Study <span class="req">*</span></label>
                            <select name="year_of_study" id="yearSelect" class="fc" required onchange="updateSemesterOptions()">
                                <option value="">-- Select Year --</option>
                                <?php for ($y = 1; $y <= 5; $y++): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ((int)($old['year_of_study'] ?? 0) === $y) ? 'selected' : ''; ?>>
                                        <?php echo $y . ($y === 1 ? 'st' : ($y === 2 ? 'nd' : ($y === 3 ? 'rd' : 'th'))) . ' Year'; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Current Semester <span class="req">*</span></label>
                            <select name="semester" id="semesterSelect" class="fc" required>
                                <option value="">-- Select Semester --</option>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Section <span class="req">*</span></label>
                            <select name="section" class="fc" required>
                                <option value="">-- Select Section --</option>
                                <?php foreach ($sections as $sec): ?>
                                    <option value="<?php echo $sec; ?>" <?php echo (($old['section'] ?? '') === $sec) ? 'selected' : ''; ?>>Section <?php echo $sec; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Current CGPA (0–10, Optional)</label>
                            <input type="number" step="0.01" min="0" max="10" name="cgpa" class="fc" value="<?php echo htmlspecialchars($old['cgpa'] ?? ''); ?>" placeholder="Leave blank if N/A">
                        </div>
                        <div class="fg">
                            <label>Admission Year <span class="req">*</span></label>
                            <select name="admission_year" class="fc" required>
                                <option value="">-- Select Year --</option>
                                <?php for ($yr = $currentYear + 1; $yr >= 2010; $yr--): ?>
                                    <option value="<?php echo $yr; ?>" <?php echo ((int)($old['admission_year'] ?? 0) === $yr) ? 'selected' : ''; ?>><?php echo $yr; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="fg">
                            <label>Expected Graduation Year <span class="req">*</span></label>
                            <select name="graduation_year" class="fc" required>
                                <option value="">-- Select Year --</option>
                                <?php for ($yr = $currentYear; $yr <= $currentYear + 7; $yr++): ?>
                                    <option value="<?php echo $yr; ?>" <?php echo ((int)($old['graduation_year'] ?? 0) === $yr) ? 'selected' : ''; ?>><?php echo $yr; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="step-actions">
                        <button type="button" class="btn btn-prev" onclick="prevStep(2)">← Back</button>
                        <button type="button" class="btn btn-next" onclick="nextStep(2)">Next: Address Info →</button>
                    </div>
                </div>

                <!-- STEP 3: ADDRESS INFORMATION -->
                <div class="step-pane" data-step="3">
                    <div class="fg">
                        <label>Residential Address (Optional)</label>
                        <textarea name="address" rows="3" class="fc" placeholder="Street, Door No., Landmark..."><?php echo htmlspecialchars($old['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="grid-2">
                        <div class="fg">
                            <label>City / District</label>
                            <input type="text" name="city" class="fc" value="<?php echo htmlspecialchars($old['city'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>State</label>
                            <input type="text" name="state" class="fc" value="<?php echo htmlspecialchars($old['state'] ?? ''); ?>">
                        </div>
                        <div class="fg">
                            <label>Postal PIN Code</label>
                            <input type="text" name="postal_code" class="fc" value="<?php echo htmlspecialchars($old['postal_code'] ?? ''); ?>">
                        </div>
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
const oldSem = <?php echo json_encode((int)($old['semester'] ?? 0)); ?>;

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

function updateSemesterOptions() {
    const yr = parseInt(document.getElementById('yearSelect').value || '0', 10);
    const semSel = document.getElementById('semesterSelect');
    semSel.innerHTML = '<option value="">-- Select Semester --</option>';
    if (yr >= 1 && yr <= 5) {
        const s1 = (yr * 2) - 1;
        const s2 = yr * 2;
        [s1, s2].forEach(s => {
            const opt = document.createElement('option');
            opt.value = s;
            opt.textContent = 'Semester ' + s;
            if (oldSem === s) opt.selected = true;
            semSel.appendChild(opt);
        });
    }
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

document.getElementById('studentRegForm')?.addEventListener('submit', function (e) {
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

updateSemesterOptions();
</script>
</body>
</html>

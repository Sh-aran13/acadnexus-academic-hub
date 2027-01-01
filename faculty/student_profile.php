<?php
// faculty/student_profile.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('faculty');

$pdo = getDBConnection();
$studentId = (int)($_GET['id'] ?? 0);

if ($studentId <= 0) {
    setToast('error', 'Invalid student ID.');
    header('Location: students.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT sp.*, u.email, d.name AS dept_name
    FROM student_profiles sp
    JOIN users u ON sp.user_id = u.id
    LEFT JOIN departments d ON sp.department_id = d.id
    WHERE sp.id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    setToast('error', 'Student profile not found.');
    header('Location: students.php');
    exit();
}

$fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
$initials = strtoupper(substr($student['first_name'] ?? 'S', 0, 1) . substr($student['last_name'] ?? '', 0, 1));
$roll = !empty($student['reg_number']) ? $student['reg_number'] : ($student['student_id_number'] ?? '-');

$avatarRaw = trim((string)($student['avatar'] ?? ''));
$hasAvatar = false;
$avatarUrl = '';
if ($avatarRaw !== '') {
    if (preg_match('#^(https?://|data:image/)#i', $avatarRaw)) {
        $hasAvatar = true;
        $avatarUrl = $avatarRaw;
    } else {
        $rel = ltrim(str_replace(['\\', '../'], ['/', ''], $avatarRaw), '/');
        $fullPath = __DIR__ . '/../' . $rel;
        if (file_exists($fullPath) && is_readable($fullPath)) {
            $mime = function_exists('mime_content_type') ? @mime_content_type($fullPath) : 'image/jpeg';
            $data = @file_get_contents($fullPath);
            if ($data !== false) {
                $hasAvatar = true;
                $avatarUrl = 'data:' . ($mime ?: 'image/jpeg') . ';base64,' . base64_encode($data);
            }
        }
    }
}

$pageTitle = 'Student Profile';
$pageHeading = 'Student Academic Profile';
$activeNav = 'students';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
.fsp-card {
    background: #ffffff;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    padding: 28px;
    box-shadow: 0 6px 24px rgba(15, 23, 42, 0.05);
    max-width: 880px;
    margin: 0 auto;
}
.fsp-header {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
    padding-bottom: 22px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 22px;
}
.fsp-avatar {
    width: 88px;
    height: 88px;
    border-radius: 20px;
    background: linear-gradient(135deg, #4f46e5, #0ea5e9);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 800;
    overflow: hidden;
    flex-shrink: 0;
}
.fsp-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.fsp-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
}
.fsp-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
}
.fsp-label {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    margin-bottom: 4px;
}
.fsp-val {
    font-size: 14.5px;
    font-weight: 700;
    color: #0f172a;
    word-break: break-word;
}
</style>

<div style="max-width: 880px; margin: 0 auto 16px;">
    <a href="students.php" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; color: #334155; font-size: 13px; font-weight: 700; text-decoration: none;">
        ← Back to Students
    </a>
</div>

<div class="fsp-card">
    <div class="fsp-header">
        <div class="fsp-avatar">
            <?php if ($hasAvatar): ?>
                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="<?php echo htmlspecialchars($fullName); ?>">
            <?php else: ?>
                <?php echo htmlspecialchars($initials); ?>
            <?php endif; ?>
        </div>
        <div>
            <h2 style="margin: 0 0 6px; font-size: 22px; font-weight: 800; color: #0f172a;">
                <?php echo htmlspecialchars($fullName); ?>
            </h2>
            <div style="font-size: 13.5px; color: #64748b;">
                Roll / ID: <strong style="color: #4f46e5;"><?php echo htmlspecialchars($roll); ?></strong>
                &bull;
                <?php echo htmlspecialchars($student['dept_name'] ?? 'Department'); ?>
            </div>
        </div>
    </div>

    <div class="fsp-grid">
        <div class="fsp-item">
            <div class="fsp-label">Email</div>
            <div class="fsp-val"><?php echo htmlspecialchars($student['email'] ?? '-'); ?></div>
        </div>
        <div class="fsp-item">
            <div class="fsp-label">Phone</div>
            <div class="fsp-val"><?php echo htmlspecialchars($student['phone'] ?? '-'); ?></div>
        </div>
        <div class="fsp-item">
            <div class="fsp-label">Program</div>
            <div class="fsp-val"><?php echo htmlspecialchars($student['program'] ?? '-'); ?></div>
        </div>
        <div class="fsp-item">
            <div class="fsp-label">Semester / Batch</div>
            <div class="fsp-val"><?php echo htmlspecialchars(($student['semester'] ?? '-') . ' / ' . ($student['batch'] ?? '-')); ?></div>
        </div>
        <div class="fsp-item">
            <div class="fsp-label">CGPA</div>
            <div class="fsp-val"><?php echo htmlspecialchars($student['cgpa'] ?? '-'); ?></div>
        </div>
        <div class="fsp-item">
            <div class="fsp-label">Student ID Number</div>
            <div class="fsp-val"><?php echo htmlspecialchars($student['student_id_number'] ?? '-'); ?></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

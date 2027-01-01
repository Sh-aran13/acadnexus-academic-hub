<?php
// config/functions.php
date_default_timezone_set('Asia/Kolkata');
@ini_set('upload_max_filesize', '25M');
@ini_set('post_max_size', '30M');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/file_service.php';

/**
 * HTML escaping helper for safe output encoding.
 */
function e($text) {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitizes input data recursively.
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)($data ?? '')), ENT_QUOTES, 'UTF-8');
}

/**
 * Sets a flash toast notification into session.
 */
function setToast($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['toast'] = [
        'type'    => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message
    ];
}

/**
 * Logs security and operational actions into activity_logs with actor context.
 */
function logActivity($userId, $action) {
    try {
        $pdo = getDBConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
        $stmt->execute([(int)$userId, $action, $ip]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Retrieves user profile information joined with department data.
 */
function getUserProfile($userId, $role) {
    $pdo = getDBConnection();
    if ($role === 'student') {
        $stmt = $pdo->prepare("
            SELECT u.email, u.username, u.role, u.status, s.*, d.name as department_name, d.code as department_code 
            FROM users u
            JOIN student_profiles s ON u.id = s.user_id
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE u.id = ?
        ");
    } else if ($role === 'faculty') {
        $stmt = $pdo->prepare("
            SELECT u.email, u.username, u.role, u.status, f.*, d.name as department_name, d.code as department_code 
            FROM users u
            JOIN faculty_profiles f ON u.id = f.user_id
            LEFT JOIN departments d ON f.department_id = d.id
            WHERE u.id = ?
        ");
    } else {
        $stmt = $pdo->prepare("SELECT id, email, username, role, status FROM users WHERE id = ?");
    }
    $stmt->execute([(int)$userId]);
    return $stmt->fetch();
}

/**
 * Gets count of unread notifications for a user.
 */
function getUnreadNotificationCount($userId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([(int)$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Upload helper delegating to FileService for hardened validation.
 */
function handleFileUpload($file, $targetSubDir, $allowedExtensions = null) {
    // Determine category based on targetSubDir
    $category = 'material';
    if (str_contains($targetSubDir, 'profile')) {
        $category = 'avatar';
    } elseif (str_contains($targetSubDir, 'assignments')) {
        $category = 'assignment_attachment';
    } elseif (str_contains($targetSubDir, 'submissions')) {
        $category = 'submission';
    } elseif (str_contains($targetSubDir, 'circular') || str_contains($targetSubDir, 'announcements')) {
        $category = 'announcement';
    } elseif (str_contains($targetSubDir, 'projects')) {
        $category = 'project';
    }

    $options = [];
    if (!empty($allowedExtensions)) {
        $options['extensions'] = $allowedExtensions;
    }

    return FileService::upload($file, $category, $targetSubDir, $options);
}

/* ==========================================================================
   REUSABLE SERVER-SIDE VALIDATION HELPERS
   ========================================================================== */

class Validator {
    private $errors = [];
    private $data = [];

    public function __construct(array $data) {
        $this->data = $data;
    }

    public function required(string $field, ?string $label = null): self {
        $val = $this->data[$field] ?? null;
        if ($val === null || (is_string($val) && trim($val) === '') || (is_array($val) && empty($val))) {
            $this->addError($field, ($label ?? ucfirst($field)) . ' is required.');
        }
        return $this;
    }

    public function email(string $field, ?string $label = null): self {
        $val = trim($this->data[$field] ?? '');
        if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, ($label ?? ucfirst($field)) . ' must be a valid email address.');
        }
        return $this;
    }

    public function minLength(string $field, int $min, ?string $label = null): self {
        $val = trim($this->data[$field] ?? '');
        if ($val !== '' && mb_strlen($val) < $min) {
            $this->addError($field, ($label ?? ucfirst($field)) . " must be at least {$min} characters.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, ?string $label = null): self {
        $val = trim($this->data[$field] ?? '');
        if ($val !== '' && mb_strlen($val) > $max) {
            $this->addError($field, ($label ?? ucfirst($field)) . " cannot exceed {$max} characters.");
        }
        return $this;
    }

    public function in(string $field, array $allowed, ?string $label = null): self {
        $val = $this->data[$field] ?? null;
        if ($val !== null && $val !== '' && !in_array($val, $allowed, true)) {
            $this->addError($field, ($label ?? ucfirst($field)) . ' contains an invalid selection.');
        }
        return $this;
    }

    public function numericRange(string $field, float $min, float $max, ?string $label = null): self {
        $val = $this->data[$field] ?? null;
        if ($val !== null && $val !== '') {
            $num = (float)$val;
            if ($num < $min || $num > $max) {
                $this->addError($field, ($label ?? ucfirst($field)) . " must be between {$min} and {$max}.");
            }
        }
        return $this;
    }

    public function integerRange(string $field, int $min, int $max, ?string $label = null): self {
        $val = $this->data[$field] ?? null;
        if ($val !== null && $val !== '') {
            $intVal = filter_var($val, FILTER_VALIDATE_INT);
            if ($intVal === false || $intVal < $min || $intVal > $max) {
                $this->addError($field, ($label ?? ucfirst($field)) . " must be an integer between {$min} and {$max}.");
            }
        }
        return $this;
    }

    public function date(string $field, string $format = 'Y-m-d', ?string $label = null): self {
        $val = trim($this->data[$field] ?? '');
        if ($val !== '') {
            $d = DateTime::createFromFormat($format, $val);
            if (!$d || $d->format($format) !== $val) {
                $this->addError($field, ($label ?? ucfirst($field)) . " must be a valid date ({$format}).");
            }
        }
        return $this;
    }

    public function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function passes(): bool {
        return empty($this->errors);
    }

    public function fails(): bool {
        return !empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getFirstError(): ?string {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
}

/**
 * Normalize an academic/employee identifier: trim spaces, uppercase letters, preserve leading zeros.
 */
function normalizeAcademicId(string $id): string {
    return strtoupper(trim($id));
}

/**
 * Generate a cryptographically secure, unique AcadNexus code (e.g. AN8F29X4).
 */
function generateUniqueCode(PDO $pdo, int $maxRetries = 15): string {
    $alphabet = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $len = strlen($alphabet);
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE unique_code = ? LIMIT 1');

    for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
        $code = 'AN';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, $len - 1)];
        }
        $stmt->execute([$code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique AcadNexus code. Please try again.');
}

/**
 * Generate a unique username from a role prefix and academic/employee identifier.
 */
function generateUniqueUsername(PDO $pdo, string $prefix, string $identifier): string {
    $cleanId = preg_replace('/[^A-Za-z0-9_]/', '', strtoupper(trim($identifier)));
    if ($cleanId === '') {
        $cleanId = bin2hex(random_bytes(4));
    }
    $base = strtolower($prefix) . '_' . $cleanId;
    $candidate = $base;
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');

    $suffix = 1;
    while (true) {
        $stmt->execute([$candidate]);
        if (!$stmt->fetchColumn()) {
            return $candidate;
        }
        $suffix++;
        $candidate = $base . '_' . $suffix;
    }
}


/**
 * Recursively delete a directory and all files inside it (confined to uploads/).
 */
function deleteDirectoryRecursive(string $dir): void {
    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    $targetReal  = realpath($dir);
    if (!$uploadsRoot || !$targetReal || strpos($targetReal, $uploadsRoot) !== 0 || $targetReal === $uploadsRoot) {
        return;
    }
    if (!is_dir($targetReal)) {
        return;
    }
    $items = scandir($targetReal);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $targetReal . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            deleteDirectoryRecursive($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($targetReal);
}

/**
 * Delete all uploaded files and storage folders belonging to a user before deleting their account.
 */
function deleteUserStorageFiles(PDO $pdo, int $userId): void {
    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    if (!$uploadsRoot) {
        return;
    }

    $deleteFilePath = static function (?string $relPath) use ($uploadsRoot): void {
        $relPath = trim((string)$relPath);
        if ($relPath === '' || preg_match('#^https?://#i', $relPath)) {
            return;
        }
        $clean = ltrim(str_replace(['\\', '../', '..\\'], ['/', '', ''], $relPath), '/');
        if (strpos($clean, 'uploads/') === 0) {
            $clean = substr($clean, 8);
        }
        $full = realpath($uploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean));
        if ($full && strpos($full, $uploadsRoot) === 0 && is_file($full)) {
            @unlink($full);
        }
    };

    $uStmt = $pdo->prepare('SELECT id, role, unique_code FROM users WHERE id = ? LIMIT 1');
    $uStmt->execute([$userId]);
    $userRow = $uStmt->fetch(PDO::FETCH_ASSOC);
    if (!$userRow) {
        return;
    }

    $role = $userRow['role'] ?? '';
    if ($role === 'student') {
        $spStmt = $pdo->prepare('
            SELECT sp.id, sp.avatar, d.name AS dept_name
            FROM student_profiles sp
            LEFT JOIN departments d ON sp.department_id = d.id
            WHERE sp.user_id = ? LIMIT 1
        ');
        $spStmt->execute([$userId]);
        $sp = $spStmt->fetch(PDO::FETCH_ASSOC);
        if ($sp) {
            $deleteFilePath($sp['avatar'] ?? '');
            $subStmt = $pdo->prepare('SELECT file_path FROM assignment_submissions WHERE student_id = ?');
            $subStmt->execute([$sp['id']]);
            foreach ($subStmt->fetchAll(PDO::FETCH_COLUMN) as $fp) {
                $deleteFilePath($fp);
            }
            $cleanDept = preg_replace('/[^A-Za-z0-9\-\_ ]/', '', (string)($sp['dept_name'] ?? ''));
            $cleanCode = preg_replace('/[^A-Za-z0-9\-\_]/', '', (string)($userRow['unique_code'] ?? ''));
            if ($cleanDept !== '' && $cleanCode !== '') {
                deleteDirectoryRecursive($uploadsRoot . DIRECTORY_SEPARATOR . 'student' . DIRECTORY_SEPARATOR . $cleanDept . DIRECTORY_SEPARATOR . $cleanCode);
            }
        }
    } elseif ($role === 'faculty') {
        $fpStmt = $pdo->prepare('
            SELECT fp.id, fp.first_name, fp.last_name, fp.avatar, d.name AS dept_name
            FROM faculty_profiles fp
            LEFT JOIN departments d ON fp.department_id = d.id
            WHERE fp.user_id = ? LIMIT 1
        ');
        $fpStmt->execute([$userId]);
        $fp = $fpStmt->fetch(PDO::FETCH_ASSOC);
        if ($fp) {
            $deleteFilePath($fp['avatar'] ?? '');
            foreach ([
                'SELECT file_path FROM materials WHERE faculty_id = ?',
                'SELECT attachment_path FROM assignments WHERE faculty_id = ?',
                'SELECT attachment_path FROM announcements WHERE faculty_id = ?'
            ] as $q) {
                try {
                    $s = $pdo->prepare($q);
                    $s->execute([$fp['id']]);
                    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $fileCol) {
                        $deleteFilePath($fileCol);
                    }
                } catch (Throwable $e) {
                    // Ignore if table/column differs
                }
            }
            $cleanDept = preg_replace('/[^A-Za-z0-9\-\_ ]/', '', (string)($fp['dept_name'] ?? ''));
            $cleanName = preg_replace('/[^A-Za-z0-9\-\_]/', '', trim(($fp['first_name'] ?? '') . ($fp['last_name'] ?? '')));
            if ($cleanDept !== '' && $cleanName !== '') {
                deleteDirectoryRecursive($uploadsRoot . DIRECTORY_SEPARATOR . 'faculty' . DIRECTORY_SEPARATOR . $cleanDept . DIRECTORY_SEPARATOR . $cleanName);
            }
        }
    }
}

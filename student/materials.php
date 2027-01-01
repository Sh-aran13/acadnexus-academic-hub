<?php
// student/materials.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('student');

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$student = getUserProfile($userId, 'student');
$studentId = $student['id'];

$courseFilter = (int)($_GET['course_id'] ?? 0);

// Fetch student enrolled courses for filter dropdown
$coursesStmt = $pdo->prepare("
    SELECT c.id, c.code, c.name
    FROM course_enrollments ce
    JOIN courses c ON ce.course_id = c.id
    WHERE ce.student_id = ?
    ORDER BY c.code ASC
");
$coursesStmt->execute([$studentId]);
$enrolledCourses = $coursesStmt->fetchAll();

$sql = "
    SELECT m.*, c.name as course_name, c.code as course_code,
           f.first_name as fac_fn, f.last_name as fac_ln
    FROM materials m
    JOIN course_enrollments ce ON m.course_id = ce.course_id
    JOIN courses c ON m.course_id = c.id
    LEFT JOIN faculty_profiles f ON m.faculty_id = f.id
    WHERE ce.student_id = ?
";
$params = [$studentId];

if ($courseFilter > 0) {
    $sql .= " AND m.course_id = ?";
    $params[] = $courseFilter;
}
$sql .= " ORDER BY c.code ASC, m.uploaded_at DESC, m.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

// Group materials into course folders
$courseFolders = [];
foreach ($materials as $m) {
    $cid = (int)$m['course_id'];
    if (!isset($courseFolders[$cid])) {
        $courseFolders[$cid] = [
            'course_id'   => $cid,
            'course_code' => $m['course_code'],
            'course_name' => $m['course_name'],
            'items'       => []
        ];
    }
    $courseFolders[$cid]['items'][] = $m;
}

$pageTitle = 'Course Materials';
$pageHeading = 'Study Materials & Lecture Library';
$activeNav = 'materials';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .materials-hero {
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #2563eb 100%);
        border-radius: 24px;
        padding: 32px 36px;
        color: #ffffff;
        margin-bottom: 24px;
        box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.2);
    }

    .materials-hero h2 {
        font-size: clamp(1.35rem, 2.5vw, 1.75rem);
        font-weight: 800;
        margin-bottom: 6px;
        letter-spacing: -0.4px;
    }

    .materials-hero p {
        font-size: 14px;
        color: rgba(255, 255, 255, 0.82);
        margin: 0;
    }

    /* Controls Hub */
    .mat-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .mat-filter-group {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1 1 240px;
        min-width: 0;
    }

    .mat-select-filter {
        width: 100%;
        max-width: 340px;
        padding: 12px 16px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        background: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        color: var(--text-main);
        outline: none;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        cursor: pointer;
    }

    .mat-search-input {
        padding: 12px 16px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        background: #ffffff;
        font-size: 13.5px;
        outline: none;
        width: 100%;
        max-width: 320px;
        box-sizing: border-box;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .mat-search-input:focus,
    .mat-select-filter:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Course Folders */
    .course-folders-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .course-folder {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .course-folder-header {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 18px 22px;
        background: #f8fafc;
        border: none;
        border-bottom: 1px solid transparent;
        cursor: pointer;
        text-align: left;
        transition: background-color 0.2s ease;
    }

    .course-folder.is-open .course-folder-header {
        border-bottom-color: var(--border-color);
        background: #f1f5f9;
    }

    .course-folder-header:hover {
        background: #f1f5f9;
    }

    .folder-left {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
        flex: 1;
    }

    .folder-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 6px 14px rgba(37, 99, 235, 0.22);
    }

    .folder-title-wrap {
        min-width: 0;
        flex: 1;
    }

    .folder-course-code {
        display: inline-block;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #2563eb;
        background: rgba(37, 99, 235, 0.1);
        padding: 3px 9px;
        border-radius: 6px;
        margin-bottom: 4px;
    }

    .folder-course-name {
        font-size: 16px;
        font-weight: 800;
        color: var(--text-main);
        margin: 0;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .folder-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    .folder-count-pill {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        background: #ffffff;
        border: 1px solid var(--border-color);
        padding: 5px 11px;
        border-radius: 999px;
        white-space: nowrap;
    }

    .folder-chevron {
        width: 20px;
        height: 20px;
        color: #64748b;
        transition: transform 0.25s ease;
    }

    .course-folder.is-open .folder-chevron {
        transform: rotate(180deg);
    }

    .course-folder-body {
        display: none;
        padding: 22px;
    }

    .course-folder.is-open .course-folder-body {
        display: block;
    }

    /* Materials Grid */
    .materials-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
    }

    .mat-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid var(--border-color);
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .mat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px -10px rgba(37, 99, 235, 0.16);
        border-color: rgba(37, 99, 235, 0.35);
    }

    .mat-card-top {
        margin-bottom: 16px;
    }

    .mat-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 14px;
    }

    .mat-type-badge {
        font-size: 11px;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .type-pdf { background: #fee2e2; color: #dc2626; }
    .type-ppt { background: #f3e8ff; color: #7c3aed; }
    .type-doc { background: #dbeafe; color: #2563eb; }
    .type-file { background: #e2e8f0; color: #475569; }

    .mat-course-code {
        font-size: 12px;
        font-weight: 800;
        color: var(--text-muted);
    }

    .mat-file-icon-large {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        font-size: 22px;
    }

    .icon-bg-pdf { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
    .icon-bg-ppt { background: rgba(124, 58, 237, 0.1); color: #7c3aed; }
    .icon-bg-doc { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
    .icon-bg-file { background: rgba(100, 116, 139, 0.1); color: #64748b; }

    .mat-title {
        font-size: 16px;
        font-weight: 800;
        color: var(--text-main);
        line-height: 1.35;
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }

    .mat-desc {
        font-size: 13px;
        color: #64748b;
        line-height: 1.5;
        margin-bottom: 14px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        overflow-wrap: anywhere;
    }

    .mat-meta-info {
        font-size: 12px;
        color: #64748b;
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        overflow-wrap: anywhere;
    }

    .mat-btn-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-top: 12px;
        width: 100%;
    }

    .btn-mat-action {
        min-height: 40px;
        padding: 10px 12px;
        border-radius: 12px;
        font-size: 12.5px;
        font-weight: 800;
        text-decoration: none;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: all 0.2s ease;
        box-sizing: border-box;
        line-height: 1.2;
    }

    .btn-mat-action.view {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    }

    .btn-mat-action.view:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.35);
    }

    .btn-mat-action.download {
        background: #f1f5f9;
        color: #334155;
        border: 1.5px solid #cbd5e1;
    }

    .btn-mat-action.download:hover {
        transform: translateY(-2px);
        background: #e2e8f0;
        color: #0f172a;
    }

    .mat-empty-state {
        background: #ffffff;
        border-radius: 22px;
        padding: 48px 20px;
        text-align: center;
        color: var(--text-muted);
        border: 1px solid var(--border-color);
    }

    @media (max-width: 1100px) {
        .materials-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 768px) {
        .materials-hero {
            padding: 22px 20px;
            border-radius: 18px;
        }
        .mat-controls {
            flex-direction: column;
            align-items: stretch;
        }
        .mat-select-filter,
        .mat-search-input {
            max-width: 100%;
        }
        .course-folder-header {
            padding: 14px 16px;
        }
        .course-folder-body {
            padding: 14px;
        }
        .materials-grid {
            grid-template-columns: 1fr;
            gap: 14px;
        }
    }

    @media (max-width: 480px) {
        .folder-count-pill {
            display: none;
        }
        .mat-btn-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Hero Section -->
<div class="materials-hero">
    <h2>Course Materials &amp; Lecture Library 📖</h2>
    <p>Organized by course folders — access lecture slides, PDF documents, and study guides uploaded by your professors.</p>
</div>

<!-- Controls Hub -->
<div class="mat-controls">
    <div class="mat-filter-group">
        <select onchange="location = this.value;" class="mat-select-filter" aria-label="Filter by course">
            <option value="materials.php">All Enrolled Courses</option>
            <?php foreach ($enrolledCourses as $c): ?>
                <option value="materials.php?course_id=<?php echo (int)$c['id']; ?>" <?php echo ($courseFilter === (int)$c['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($c['code'] . ' - ' . $c['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <input type="text" id="matSearchInput" onkeyup="filterMatCards()" class="mat-search-input" placeholder="🔍 Search material title or course..." aria-label="Search materials">
</div>

<!-- Course Folders List -->
<div class="course-folders-list" id="courseFoldersList">
    <?php if (empty($courseFolders)): ?>
        <div class="mat-empty-state">
            <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin: 0 auto 12px; color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"></path></svg>
            <h3 style="font-size: 18px; font-weight: 800; color: var(--text-main); margin-bottom: 6px;">No study materials available</h3>
            <p>Your professors haven't uploaded course materials for this view yet.</p>
        </div>
    <?php else: ?>
        <?php $folderIndex = 0; foreach ($courseFolders as $folder): $folderIndex++; ?>
            <?php $docCount = count($folder['items']); ?>
            <section class="course-folder <?php echo ($folderIndex === 1 || $courseFilter > 0) ? 'is-open' : ''; ?>" data-folder-search="<?php echo strtolower(htmlspecialchars($folder['course_code'] . ' ' . $folder['course_name'])); ?>">
                <button type="button" class="course-folder-header" onclick="toggleCourseFolder(this)" aria-expanded="<?php echo ($folderIndex === 1 || $courseFilter > 0) ? 'true' : 'false'; ?>">
                    <div class="folder-left">
                        <div class="folder-icon-box" aria-hidden="true">
                            <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                            </svg>
                        </div>
                        <div class="folder-title-wrap">
                            <span class="folder-course-code"><?php echo htmlspecialchars($folder['course_code']); ?></span>
                            <h3 class="folder-course-name"><?php echo htmlspecialchars($folder['course_name']); ?></h3>
                        </div>
                    </div>
                    <div class="folder-right">
                        <span class="folder-count-pill"><?php echo $docCount . ' ' . ($docCount === 1 ? 'Document' : 'Documents'); ?></span>
                        <svg class="folder-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                </button>

                <div class="course-folder-body">
                    <div class="materials-grid">
                        <?php foreach ($folder['items'] as $m): ?>
                            <?php
                                $fileType = strtolower($m['file_type'] ?? 'file');
                                $typeClass = 'type-file';
                                $iconClass = 'icon-bg-file';
                                $iconEmoji = '📄';

                                if ($fileType === 'pdf') {
                                    $typeClass = 'type-pdf'; $iconClass = 'icon-bg-pdf'; $iconEmoji = '📕';
                                } elseif (in_array($fileType, ['ppt', 'pptx'], true)) {
                                    $typeClass = 'type-ppt'; $iconClass = 'icon-bg-ppt'; $iconEmoji = '📊';
                                } elseif (in_array($fileType, ['doc', 'docx'], true)) {
                                    $typeClass = 'type-doc'; $iconClass = 'icon-bg-doc'; $iconEmoji = '📘';
                                }
                            ?>
                            <article class="mat-card" data-search="<?php echo strtolower(htmlspecialchars($m['title'] . ' ' . $m['course_code'] . ' ' . $m['course_name'])); ?>">
                                <div class="mat-card-top">
                                    <div class="mat-card-header">
                                        <span class="mat-type-badge <?php echo $typeClass; ?>"><?php echo strtoupper(htmlspecialchars($fileType)); ?></span>
                                        <span class="mat-course-code"><?php echo htmlspecialchars($m['course_code']); ?></span>
                                    </div>

                                    <div class="mat-file-icon-large <?php echo $iconClass; ?>">
                                        <?php echo $iconEmoji; ?>
                                    </div>

                                    <h4 class="mat-title"><?php echo htmlspecialchars($m['title']); ?></h4>
                                    <p class="mat-desc"><?php echo htmlspecialchars($m['description'] ?? 'No description provided.'); ?></p>

                                    <div class="mat-meta-info">
                                        <div>👨‍🏫 Uploaded by: <strong>Prof. <?php echo htmlspecialchars(trim(($m['fac_fn'] ?? '') . ' ' . ($m['fac_ln'] ?? ''))); ?></strong></div>
                                        <div>📅 Date: <?php echo date('M d, Y', strtotime($m['uploaded_at'])); ?> • Size: <strong><?php echo round(($m['file_size'] ?? 0) / 1024 / 1024, 2); ?> MB</strong></div>
                                    </div>
                                </div>

                                <div class="mat-btn-grid">
                                    <a href="../download.php?type=material&id=<?php echo (int)$m['id']; ?>&inline=1" target="_blank" rel="noopener noreferrer" class="btn-mat-action view">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span>View Document</span>
                                    </a>
                                    <a href="../download.php?type=material&id=<?php echo (int)$m['id']; ?>" class="btn-mat-action download">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                        <span>Download</span>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function toggleCourseFolder(btn) {
    const folder = btn.closest('.course-folder');
    if (!folder) return;
    const isOpen = folder.classList.toggle('is-open');
    btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
}

function filterMatCards() {
    const input = document.getElementById('matSearchInput');
    const filter = (input ? input.value : '').toLowerCase().trim();
    const folders = document.querySelectorAll('#courseFoldersList .course-folder');

    folders.forEach((folder) => {
        const cards = folder.querySelectorAll('.mat-card');
        let visibleCount = 0;

        cards.forEach((card) => {
            const searchText = card.getAttribute('data-search') || '';
            const matches = filter === '' || searchText.includes(filter);
            card.style.display = matches ? 'flex' : 'none';
            if (matches) visibleCount++;
        });

        folder.style.display = visibleCount > 0 ? 'block' : 'none';
        if (filter !== '' && visibleCount > 0) {
            folder.classList.add('is-open');
            const btn = folder.querySelector('.course-folder-header');
            if (btn) btn.setAttribute('aria-expanded', 'true');
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

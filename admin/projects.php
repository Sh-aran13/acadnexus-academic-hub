<?php
// admin/projects.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('admin');

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];

// Handle Create / Assign Project to Faculty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireCSRF();
    if ($_POST['action'] === 'create_project') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $technologies = trim($_POST['technologies'] ?? '');
        $facultyAdvisorId = (int)($_POST['faculty_advisor_id'] ?? 0);

        if (empty($title) || empty($description) || $facultyAdvisorId <= 0) {
            setToast('error', 'Please fill in all required project fields and select a faculty mentor.');
        } else {
            try {
                // Insert project assigned to faculty advisor (Approved so faculty can view & manage immediately)
                $stmt = $pdo->prepare("
                    INSERT INTO projects (title, description, technologies, faculty_advisor_id, status, progress_percent)
                    VALUES (?, ?, ?, ?, 'Approved', 0)
                ");
                $stmt->execute([$title, $description, $technologies, $facultyAdvisorId]);
                $projId = $pdo->lastInsertId();

                // Notify Faculty
                $facUserStmt = $pdo->prepare("SELECT user_id, first_name FROM faculty_profiles WHERE id = ?");
                $facUserStmt->execute([$facultyAdvisorId]);
                $fac = $facUserStmt->fetch();

                if ($fac) {
                    $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, 'faculty/projects.php')");
                    $nStmt->execute([
                        $fac['user_id'],
                        "New Project Assigned by Admin",
                        "Admin assigned a new project '$title' to your mentorship. You can now assign students to this project."
                    ]);
                }

                setToast('success', "Project '$title' created and assigned to faculty member successfully!");
                logActivity($userId, "Admin created project '$title' for faculty ID $facultyAdvisorId");
                header("Location: projects.php");
                exit();
            } catch (Exception $e) {
                setToast('error', 'Database error: ' . $e->getMessage());
            }
        }
    } elseif ($_POST['action'] === 'reassign_faculty') {
        $projId = (int)($_POST['project_id'] ?? 0);
        $newFacultyId = (int)($_POST['faculty_advisor_id'] ?? 0);

        if ($projId > 0 && $newFacultyId > 0) {
            try {
                $upd = $pdo->prepare("UPDATE projects SET faculty_advisor_id = ? WHERE id = ?");
                $upd->execute([$newFacultyId, $projId]);

                setToast('success', 'Project mentor reassigned successfully.');
                header("Location: projects.php");
                exit();
            } catch (Exception $e) {
                setToast('error', 'Failed to reassign faculty: ' . $e->getMessage());
            }
        }
    } elseif ($_POST['action'] === 'approve_proposal') {
        $projId = (int)($_POST['project_id'] ?? 0);
        $facultyAdvisorId = (int)($_POST['faculty_advisor_id'] ?? 0);

        if ($projId <= 0 || $facultyAdvisorId <= 0) {
            setToast('error', 'Please select a faculty advisor to approve and assign this proposal.');
        } else {
            try {
                $upd = $pdo->prepare("UPDATE projects SET status = 'Approved', faculty_advisor_id = ? WHERE id = ?");
                $upd->execute([$facultyAdvisorId, $projId]);

                $pStmt = $pdo->prepare("SELECT title, student_id FROM projects WHERE id = ?");
                $pStmt->execute([$projId]);
                $proj = $pStmt->fetch();
                $projTitle = $proj['title'] ?? 'Project Proposal';

                // Notify Faculty Advisor
                $facUserStmt = $pdo->prepare("SELECT user_id FROM faculty_profiles WHERE id = ?");
                $facUserStmt->execute([$facultyAdvisorId]);
                $fac = $facUserStmt->fetch();
                if ($fac) {
                    $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, 'faculty/projects.php')");
                    $nStmt->execute([
                        $fac['user_id'],
                        "Approved Project Assigned by Admin",
                        "Admin approved '$projTitle' and assigned you as the faculty advisor. You can now view it and create a team."
                    ]);
                }

                // Notify Student Proposer
                if (!empty($proj['student_id'])) {
                    $stuUserStmt = $pdo->prepare("SELECT user_id FROM student_profiles WHERE id = ?");
                    $stuUserStmt->execute([$proj['student_id']]);
                    $stu = $stuUserStmt->fetch();
                    if ($stu) {
                        $nStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, 'student/projects.php')");
                        $nStmt->execute([
                            $stu['user_id'],
                            "Project Proposal Approved",
                            "Your project proposal '$projTitle' has been approved by Admin and assigned to a faculty advisor."
                        ]);
                    }
                }

                setToast('success', "Proposal '$projTitle' approved and assigned to faculty advisor.");
                logActivity($userId, "Admin approved proposal ID $projId and assigned faculty ID $facultyAdvisorId");
                header("Location: projects.php");
                exit();
            } catch (Exception $e) {
                setToast('error', 'Failed to approve proposal: ' . $e->getMessage());
            }
        }
    } elseif ($_POST['action'] === 'reject_proposal') {
        $projId = (int)($_POST['project_id'] ?? 0);
        if ($projId > 0) {
            try {
                $upd = $pdo->prepare("UPDATE projects SET status = 'Rejected' WHERE id = ?");
                $upd->execute([$projId]);
                setToast('success', 'Project proposal rejected.');
                logActivity($userId, "Admin rejected proposal ID $projId");
                header("Location: projects.php");
                exit();
            } catch (Exception $e) {
                setToast('error', 'Failed to reject proposal: ' . $e->getMessage());
            }
        }
    } elseif ($_POST['action'] === 'delete_project') {
        $projId = (int)($_POST['project_id'] ?? 0);

        if ($projId > 0) {
            try {
                $del = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                $del->execute([$projId]);

                setToast('success', 'Project deleted from the application.');
                logActivity($userId, "Admin deleted project ID $projId");
                header("Location: projects.php");
                exit();
            } catch (Exception $e) {
                setToast('error', 'Failed to delete project: ' . $e->getMessage());
            }
        }
    }
}

// Fetch all faculty for dropdown
$facStmt = $pdo->query("
    SELECT f.id, f.first_name, f.last_name, f.faculty_id_number, d.name as dept_name
    FROM faculty_profiles f
    LEFT JOIN departments d ON f.department_id = d.id
    ORDER BY f.first_name ASC
");
$allFaculty = $facStmt->fetchAll();

// Fetch projects with assigned faculty & student info
$projStmt = $pdo->query("
    SELECT p.*, 
           fp.first_name as fac_fn, fp.last_name as fac_ln, fp.faculty_id_number,
           sp.first_name as stu_fn, sp.last_name as stu_ln, sp.student_id_number, sp.reg_number
    FROM projects p
    LEFT JOIN faculty_profiles fp ON p.faculty_advisor_id = fp.id
    LEFT JOIN student_profiles sp ON p.student_id = sp.id
    ORDER BY p.created_at DESC
");
$projectsList = $projStmt->fetchAll();

$pageTitle = 'Admin Project Allocation';
$pageHeading = 'Faculty & Student Project Management';
$activeNav = 'projects';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
.apro-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #4f46e5 100%);
    border-radius: 24px;
    padding: 32px 40px;
    color: #ffffff;
    margin-bottom: 32px;
    box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.25);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}
.apro-hero h2 {
    font-size: 26px;
    font-weight: 800;
    margin-bottom: 6px;
    letter-spacing: -0.5px;
}
.apro-hero p {
    font-size: 14px;
    color: rgba(255, 255, 255, 0.8);
    margin: 0;
}

.apro-grid {
    display: grid;
    grid-template-columns: 1fr 1.6fr;
    gap: 28px;
}
@media (max-width: 992px) {
    .apro-grid { grid-template-columns: 1fr; }
}

.apro-card {
    background: #ffffff;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 18px rgba(0,0,0,0.03);
    padding: 28px;
}
.apro-card-title {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 20px 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #f1f5f9;
}

.apro-form-group {
    margin-bottom: 18px;
}
.apro-label {
    font-size: 13px;
    font-weight: 700;
    color: #334155;
    display: block;
    margin-bottom: 6px;
}
.apro-input, .apro-select, .apro-textarea {
    width: 100%;
    padding: 12px 16px;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    font-size: 13.5px;
    outline: none;
    transition: all 0.2s ease;
}
.apro-input:focus, .apro-select:focus, .apro-textarea:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
}

.apro-submit-btn {
    width: 100%;
    padding: 13px;
    border-radius: 12px;
    background: linear-gradient(135deg, #4f46e5, #4338ca);
    color: #ffffff;
    font-weight: 800;
    font-size: 14px;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.25);
    transition: all 0.2s ease;
}
.apro-submit-btn:hover {
    background: linear-gradient(135deg, #4338ca, #3730a3);
}

.apro-table {
    width: 100%;
    border-collapse: collapse;
}
.apro-table th {
    background: #f8fafc;
    padding: 12px 16px;
    text-align: left;
    font-size: 11.5px;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #e2e8f0;
}
.apro-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13.5px;
    color: #334155;
    vertical-align: middle;
}
.apro-table tr:last-child td {
    border-bottom: none;
}

/* Delete Confirmation Modal */
.apro-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 9999;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.22s ease, visibility 0.22s ease;
}
.apro-modal-overlay.is-open {
    opacity: 1;
    visibility: visible;
}
.apro-modal {
    background: #ffffff;
    border-radius: 20px;
    width: 100%;
    max-width: 440px;
    padding: 28px;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28), 0 0 0 1px rgba(226, 232, 240, 0.8);
    transform: scale(0.94) translateY(10px);
    transition: transform 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    text-align: center;
}
.apro-modal-overlay.is-open .apro-modal {
    transform: scale(1) translateY(0);
}
.apro-modal-icon {
    width: 58px;
    height: 58px;
    margin: 0 auto 16px;
    border-radius: 16px;
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #dc2626;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    box-shadow: 0 8px 20px rgba(220, 38, 38, 0.18);
}
.apro-modal-title {
    margin: 0 0 8px;
    font-size: 19px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.01em;
}
.apro-modal-desc {
    margin: 0 0 18px;
    font-size: 13.5px;
    line-height: 1.55;
    color: #64748b;
}
.apro-modal-project-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    margin-bottom: 22px;
    text-align: left;
}
.apro-modal-project-label {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #94a3b8;
    margin-bottom: 4px;
}
.apro-modal-project-name {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    word-break: break-word;
}
.apro-modal-project-meta {
    font-size: 12px;
    color: #64748b;
    margin-top: 3px;
}
.apro-modal-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.apro-modal-btn-cancel {
    padding: 11px 16px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.apro-modal-btn-cancel:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
}
.apro-modal-btn-delete {
    padding: 11px 16px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(220, 38, 38, 0.28);
    transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
}
.apro-modal-btn-delete:hover {
    filter: brightness(1.05);
    transform: translateY(-1px);
    box-shadow: 0 8px 20px rgba(220, 38, 38, 0.35);
}
.apro-modal-btn-delete:active {
    transform: translateY(0);
}
</style>

<div class="apro-hero">
    <div>
        <h2>Admin Project Allocation Hub</h2>
        <p>Create major capstone projects, allocate them to faculty advisors, and monitor student assignments.</p>
    </div>
    <span style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px); padding: 8px 16px; border-radius: 12px; font-weight: 700; font-size: 14px;">
        💡 <?php echo count($projectsList); ?> Total System Projects
    </span>
</div>

<div class="apro-grid">
    <!-- Left Column: Create & Assign Form -->
    <div class="apro-card">
        <h3 class="apro-card-title">💡 Create & Assign Project to Faculty</h3>

        <form action="projects.php" method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="create_project">

            <div class="apro-form-group">
                <label class="apro-label">Assign Faculty Mentor *</label>
                <select name="faculty_advisor_id" class="apro-select" required>
                    <option value="">-- Choose Faculty Member --</option>
                    <?php foreach ($allFaculty as $f): ?>
                        <option value="<?php echo $f['id']; ?>">
                            Prof. <?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?> (<?php echo htmlspecialchars($f['faculty_id_number']); ?>) - <?php echo htmlspecialchars($f['dept_name'] ?? 'Dept'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="apro-form-group">
                <label class="apro-label">Project Title *</label>
                <input type="text" name="title" class="apro-input" required placeholder="e.g. AI-Powered Smart Campus Logistics">
            </div>

            <div class="apro-form-group">
                <label class="apro-label">Tech Stack Keywords</label>
                <input type="text" name="technologies" class="apro-input" placeholder="e.g. Python, PostgreSQL, TensorFlow, React">
            </div>

            <div class="apro-form-group">
                <label class="apro-label">Project Requirements & Scope *</label>
                <textarea name="description" rows="5" required class="apro-textarea" placeholder="Detail the core objectives, deliverables, and guidelines..."></textarea>
            </div>

            <button type="submit" class="apro-submit-btn">🚀 Allocate Project to Faculty</button>
        </form>
    </div>

    <!-- Right Column: Projects Allocation Table -->
    <div class="apro-card" style="padding: 0; overflow: hidden;">
        <div style="padding: 22px 24px; border-bottom: 1px solid #f1f5f9;">
            <h3 class="apro-card-title" style="margin: 0; border: none; padding: 0;">📋 Master Project Ledger (<?php echo count($projectsList); ?>)</h3>
        </div>

        <?php if (empty($projectsList)): ?>
            <div style="padding: 40px; text-align: center; color: #94a3b8;">
                <div style="font-size: 38px; margin-bottom: 8px;">💡</div>
                <p style="margin: 0; font-size: 14px;">No projects created yet in the system.</p>
            </div>
        <?php else: ?>
            <table class="apro-table">
                <thead>
                    <tr>
                        <th>Project Title & Scope</th>
                        <th>Assigned Faculty</th>
                        <th>Assigned Student</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projectsList as $p): 
                        $facName = !empty($p['fac_fn']) ? ('Prof. ' . $p['fac_fn'] . ' ' . $p['fac_ln']) : 'Unassigned';
                        $stuName = !empty($p['stu_fn']) ? ($p['stu_fn'] . ' ' . $p['stu_ln']) : 'Pending Faculty Assignment';
                        $stuRoll = !empty($p['reg_number']) ? $p['reg_number'] : ($p['student_id_number'] ?? '');
                    ?>
                        <tr>
                            <td>
                                <strong style="font-size: 14.5px; color: #0f172a;"><?php echo htmlspecialchars($p['title']); ?></strong>
                                <div style="font-size: 11.5px; color: #64748b;"><?php echo htmlspecialchars(substr($p['description'], 0, 65)) . '...'; ?></div>
                            </td>
                            <td>
                                <?php if (($p['status'] ?? '') === 'Proposed'): ?>
                                    <form action="projects.php" method="POST" style="display: flex; flex-direction: column; gap: 6px; margin: 0;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="approve_proposal">
                                        <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                        <select name="faculty_advisor_id" required style="padding: 5px 8px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 12px; background: #fff;">
                                            <option value="">-- Assign Faculty --</option>
                                            <?php foreach ($allFaculty as $f): ?>
                                                <option value="<?php echo $f['id']; ?>" <?php echo ((int)($p['faculty_advisor_id'] ?? 0) === (int)$f['id']) ? 'selected' : ''; ?>>
                                                    Prof. <?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" style="padding: 5px 10px; border-radius: 8px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                                            ✓ Approve & Assign
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div style="font-weight: 700; color: #4338ca; font-size: 13px;"><?php echo htmlspecialchars($facName); ?></div>
                                    <div style="font-size: 11px; color: #64748b;"><?php echo htmlspecialchars($p['faculty_id_number'] ?? ''); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($p['stu_fn'])): ?>
                                    <div style="font-weight: 700; color: #0f172a; font-size: 13px;"><?php echo htmlspecialchars($stuName); ?></div>
                                    <div style="font-size: 11px; color: #4f46e5; font-weight: 700;"><?php echo htmlspecialchars($stuRoll); ?></div>
                                <?php else: ?>
                                    <span style="font-size: 11.5px; font-weight: 700; color: #b45309; background: #fffbebfb; padding: 3px 8px; border-radius: 6px;">⏳ Faculty Needs to Assign</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="padding: 4px 10px; border-radius: 8px; background: #eef2ff; color: #4f46e5; font-weight: 800; font-size: 11.5px;">
                                    <?php echo htmlspecialchars($p['status']); ?> (<?php echo (int)$p['progress_percent']; ?>%)
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <?php if (($p['status'] ?? '') === 'Proposed'): ?>
                                        <form action="projects.php" method="POST" style="margin: 0;">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="reject_proposal">
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <button type="submit" style="padding: 6px 10px; border-radius: 8px; background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 12px; font-weight: 700; cursor: pointer;">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="projects.php" method="POST" class="apro-delete-form" style="margin: 0;">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="delete_project">
                                    <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="button"
                                        onclick="openDeleteModal(this)"
                                        data-title="<?php echo htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-faculty="<?php echo htmlspecialchars($facName, ENT_QUOTES, 'UTF-8'); ?>"
                                        style="padding: 6px 12px; border-radius: 8px; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; font-size: 12px; font-weight: 700; cursor: pointer;">
                                        🗑️ Delete
                                    </button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="aproDeleteModal" class="apro-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="aproDeleteModalTitle" onclick="if (event.target === this) closeDeleteModal();">
    <div class="apro-modal">
        <div class="apro-modal-icon">🗑️</div>
        <h3 id="aproDeleteModalTitle" class="apro-modal-title">Delete Project?</h3>
        <p class="apro-modal-desc">
            This will permanently remove the project and its allocation records from the entire application. This action cannot be undone.
        </p>
        <div class="apro-modal-project-box">
            <div class="apro-modal-project-label">Selected Project</div>
            <div id="aproModalProjectName" class="apro-modal-project-name"></div>
            <div id="aproModalProjectMeta" class="apro-modal-project-meta"></div>
        </div>
        <div class="apro-modal-actions">
            <button type="button" class="apro-modal-btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <button type="button" id="aproConfirmDeleteBtn" class="apro-modal-btn-delete" onclick="confirmDeleteProject()">Yes, Delete Project</button>
        </div>
    </div>
</div>

<script>
(function () {
    let pendingDeleteForm = null;
    const modal = document.getElementById('aproDeleteModal');
    const nameEl = document.getElementById('aproModalProjectName');
    const metaEl = document.getElementById('aproModalProjectMeta');
    const confirmBtn = document.getElementById('aproConfirmDeleteBtn');

    window.openDeleteModal = function (btn) {
        pendingDeleteForm = btn.closest('form');
        nameEl.textContent = btn.getAttribute('data-title') || 'Untitled Project';
        const faculty = btn.getAttribute('data-faculty') || 'Unassigned';
        metaEl.textContent = 'Advisor: ' + faculty;
        modal.classList.add('is-open');
        confirmBtn.focus();
    };

    window.closeDeleteModal = function () {
        modal.classList.remove('is-open');
        pendingDeleteForm = null;
    };

    window.confirmDeleteProject = function () {
        if (pendingDeleteForm) {
            pendingDeleteForm.submit();
        }
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeDeleteModal();
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

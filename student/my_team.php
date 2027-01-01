<?php
// student/my_team.php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('student');

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$student = getUserProfile($userId, 'student');
$studentId = $student['id'];

// Ensure project_team_members table exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS project_team_members (
        id SERIAL PRIMARY KEY,
        project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        student_id INT NOT NULL REFERENCES student_profiles(id) ON DELETE CASCADE,
        role VARCHAR(80) DEFAULT 'Member',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(project_id, student_id)
    )
");

// Fetch only projects where this student's role in the team is Team Lead
$pStmt = $pdo->prepare("
    SELECT p.*, f.first_name AS fac_fn, f.last_name AS fac_ln
    FROM projects p
    INNER JOIN project_team_members my_tm ON my_tm.project_id = p.id
    LEFT JOIN faculty_profiles f ON p.faculty_advisor_id = f.id
    WHERE my_tm.student_id = ?
      AND LOWER(my_tm.role) IN ('team lead', 'teamleader', 'team leader')
    ORDER BY p.created_at DESC
");
$pStmt->execute([$studentId]);
$leaderProjects = $pStmt->fetchAll();

// Fetch all team members for those projects
$teamByProject = [];
if (!empty($leaderProjects)) {
    $projIds = array_map(fn($p) => (int)$p['id'], $leaderProjects);
    $placeholders = implode(',', array_fill(0, count($projIds), '?'));
    $tStmt = $pdo->prepare("
        SELECT ptm.project_id, ptm.role, sp.id AS student_id, sp.first_name, sp.last_name, sp.student_id_number, sp.reg_number, sp.program
        FROM project_team_members ptm
        JOIN student_profiles sp ON ptm.student_id = sp.id
        WHERE ptm.project_id IN ($placeholders)
        ORDER BY CASE WHEN LOWER(ptm.role) IN ('team lead', 'teamleader', 'team leader') THEN 0 ELSE 1 END, sp.first_name ASC
    ");
    $tStmt->execute($projIds);
    foreach ($tStmt->fetchAll() as $tm) {
        $teamByProject[(int)$tm['project_id']][] = $tm;
    }
}

$pageTitle = 'My Team';
$pageHeading = 'My Team (Team Leader)';
$activeNav = 'my_team';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
.mt-hero {
    background: linear-gradient(135deg, #263238 0%, #1B252B 65%, #C2410C 100%);
    border-radius: 20px;
    padding: 28px 32px;
    color: #ffffff;
    margin-bottom: 26px;
    box-shadow: 0 10px 30px rgba(38, 50, 56, 0.2);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}
.mt-hero h2 { margin: 0 0 6px; font-size: 22px; font-weight: 800; }
.mt-hero p { margin: 0; font-size: 13.5px; opacity: 0.9; }
.mt-card {
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid #e2e8f0;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}
.mt-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
    padding-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 16px;
}
.mt-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 11.5px;
    font-weight: 800;
    background: #ecfdf5;
    color: #047857;
}
.mt-table {
    width: 100%;
    border-collapse: collapse;
}
.mt-table th {
    text-align: left;
    padding: 10px 14px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.mt-table td {
    padding: 12px 14px;
    font-size: 13.5px;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
}
.mt-table tr:last-child td { border-bottom: none; }

@media (max-width: 768px) {
    .mt-hero {
        padding: 22px 20px;
        border-radius: 18px;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .mt-card {
        padding: 18px 16px;
        border-radius: 18px;
        min-width: 0;
        max-width: 100%;
    }
    .mt-card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    .mt-table,
    .mt-table tbody {
        display: block;
        width: 100%;
    }
    .mt-table thead {
        display: none;
    }
    .mt-table tbody tr {
        display: block;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 14px;
        margin-bottom: 10px;
    }
    .mt-table tbody tr:last-child {
        margin-bottom: 0;
    }
    .mt-table tbody td {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 6px 0;
        border-bottom: 1px dashed #e2e8f0;
        overflow-wrap: anywhere;
        text-align: right;
    }
    .mt-table tbody td:first-child {
        padding-top: 0;
        font-weight: 700;
        justify-content: flex-start;
        text-align: left;
    }
    .mt-table tbody td:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
}
</style>

<div class="mt-hero">
    <div>
        <h2>My Project Teams</h2>
        <p>Showing teams where you are assigned as the <strong>Team Lead</strong>.</p>
    </div>
    <span style="background: rgba(255,255,255,0.18); padding: 8px 16px; border-radius: 12px; font-weight: 700; font-size: 13.5px;">
        👥 <?php echo count($leaderProjects); ?> Team<?php echo count($leaderProjects) === 1 ? '' : 's'; ?> Led
    </span>
</div>

<?php if (empty($leaderProjects)): ?>
    <div class="mt-card" style="text-align: center; padding: 48px 24px; color: #64748b;">
        <div style="font-size: 40px; margin-bottom: 10px;">👥</div>
        <h3 style="margin: 0 0 6px; color: #0f172a; font-size: 17px;">No Teams Found</h3>
        <p style="margin: 0; font-size: 13.5px;">You are not currently assigned as a <strong>Team Lead</strong> on any project.</p>
    </div>
<?php else: ?>
    <?php foreach ($leaderProjects as $p):
        $members = $teamByProject[(int)$p['id']] ?? [];
        $facName = !empty($p['fac_fn']) ? ('Prof. ' . $p['fac_fn'] . ' ' . $p['fac_ln']) : 'Unassigned';
    ?>
        <div class="mt-card">
            <div class="mt-card-header">
                <div>
                    <h3 style="margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #0f172a;">
                        <?php echo htmlspecialchars($p['title']); ?>
                    </h3>
                    <div style="font-size: 13px; color: #64748b;">
                        Faculty Advisor: <strong style="color: #047857;"><?php echo htmlspecialchars($facName); ?></strong>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <span class="mt-badge"><?php echo htmlspecialchars($p['status']); ?> (<?php echo (int)$p['progress_percent']; ?>%)</span>
                </div>
            </div>

            <table class="mt-table">
                <thead>
                    <tr>
                        <th>Member Name</th>
                        <th>ID / Roll No.</th>
                        <th>Program</th>
                        <th>Team Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m):
                        $roll = !empty($m['reg_number']) ? $m['reg_number'] : ($m['student_id_number'] ?? '-');
                        $isLead = in_array(strtolower($m['role']), ['team lead', 'teamleader', 'team leader'], true);
                    ?>
                        <tr>
                            <td style="font-weight: 700;">
                                <?php echo htmlspecialchars($m['first_name'] . ' ' . $m['last_name']); ?>
                                <?php if ((int)$m['student_id'] === (int)$studentId): ?>
                                    <span style="font-size: 11px; color: #047857; font-weight: 800;">(You)</span>
                                <?php endif; ?>
                            </td>
                            <td style="color: #475569;"><?php echo htmlspecialchars($roll); ?></td>
                            <td style="color: #64748b;"><?php echo htmlspecialchars($m['program'] ?? '-'); ?></td>
                            <td>
                                <span style="padding: 3px 9px; border-radius: 7px; font-size: 11.5px; font-weight: 800; <?php echo $isLead ? 'background: #fef3c7; color: #92400e;' : 'background: #eef2ff; color: #4338ca;'; ?>">
                                    <?php echo htmlspecialchars($m['role']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


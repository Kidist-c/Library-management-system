<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Toggle active status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $uid = (int)($_POST['user_id'] ?? 0);
    $db  = get_db();
    $db->prepare('UPDATE users SET is_active = NOT is_active WHERE id = ?')->execute([$uid]);
    set_flash('success', 'Student status updated.');
    header('Location: students.php'); exit;
}

$students = get_all_students();

$page_title   = 'Students';
$active_nav   = 'students';
$topbar_title = 'Registered Students';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> Students</div>
    <h1>Students</h1>
    <p><?= count($students) ?> registered student<?= count($students) != 1 ? 's' : '' ?></p>
  </div>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Students</div>
    <div class="table-actions">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search name, ID, email…" data-search-table="studentsTable"/>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="exportTableCSV('studentsTable','students.csv')">
        <i class="fas fa-download"></i> Export
      </button>
    </div>
  </div>

  <div class="table-scroll">
    <table id="studentsTable">
      <thead><tr>
        <th>#</th><th>Name</th><th>Student ID</th><th>Email</th><th>Phone</th>
        <th>Active Borrows</th><th>Joined</th><th>Status</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php if (empty($students)): ?>
        <tr><td colspan="9">
          <div class="empty-state">
            <i class="fas fa-users"></i>
            <h3>No students yet</h3>
            <p>Students register via the registration page.</p>
          </div>
        </td></tr>
        <?php endif; ?>

        <?php foreach ($students as $i => $s): ?>
        <tr>
          <td style="color:var(--text-muted);font-size:.8rem;"><?= $i + 1 ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:.65rem;">
              <div class="user-avatar" style="width:32px;height:32px;font-size:.75rem;flex-shrink:0;">
                <?= strtoupper(substr($s['full_name'], 0, 1)) ?>
              </div>
              <span style="font-weight:600;"><?= htmlspecialchars($s['full_name']) ?></span>
            </div>
          </td>
          <td><code style="font-size:.8rem;color:var(--teal-500);"><?= htmlspecialchars($s['student_id']) ?></code></td>
          <td style="color:var(--text-secondary);"><?= htmlspecialchars($s['email']) ?></td>
          <td style="color:var(--text-secondary);"><?= $s['phone'] ? htmlspecialchars($s['phone']) : '<span class="text-muted">—</span>' ?></td>
          <td>
            <?php if ($s['active_borrows'] > 0): ?>
              <span class="badge badge-borrowed"><?= $s['active_borrows'] ?> book<?= $s['active_borrows'] != 1 ? 's' : '' ?></span>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--text-secondary);font-size:.85rem;"><?= format_date($s['created_at']) ?></td>
          <td>
            <span class="badge <?= $s['is_active'] ? 'badge-available' : 'badge-overdue' ?>">
              <?= $s['is_active'] ? 'Active' : 'Suspended' ?>
            </span>
          </td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="action" value="toggle"/>
              <input type="hidden" name="user_id" value="<?= $s['id'] ?>"/>
              <button class="btn btn-secondary btn-sm"
                data-confirm="<?= $s['is_active'] ? 'Suspend this student?' : 'Reactivate this student?' ?>">
                <i class="fas fa-<?= $s['is_active'] ? 'ban' : 'circle-check' ?>"></i>
                <?= $s['is_active'] ? 'Suspend' : 'Activate' ?>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

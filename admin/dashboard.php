<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
sync_overdue();

$stats    = get_admin_stats();
$recent   = get_recent_activity(12);
$overdues = get_db()->query("SELECT bb.*, b.title, b.author, u.full_name, u.student_id AS s_id FROM borrowed_books bb JOIN books b ON bb.book_id=b.id JOIN users u ON bb.user_id=u.id WHERE bb.status='overdue' ORDER BY bb.due_date ASC LIMIT 8")->fetchAll();
$recent_borrows = get_db()->query("SELECT bb.*, b.title, u.full_name FROM borrowed_books bb JOIN books b ON bb.book_id=b.id JOIN users u ON bb.user_id=u.id ORDER BY bb.created_at DESC LIMIT 6")->fetchAll();

$page_title   = 'Dashboard';
$active_nav   = 'dashboard';
$topbar_title = 'Dashboard';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<!-- Stats grid -->
<div class="stats-grid stagger">
  <div class="stat-card teal slide-up">
    <div class="stat-icon"><i class="fas fa-books"></i></div>
    <div class="stat-value"><?= $stats['total_books'] ?></div>
    <div class="stat-label">Total Books</div>
  </div>
  <div class="stat-card green slide-up">
    <div class="stat-icon"><i class="fas fa-circle-check"></i></div>
    <div class="stat-value"><?= $stats['available_books'] ?></div>
    <div class="stat-label">Available</div>
  </div>
  <div class="stat-card amber slide-up">
    <div class="stat-icon"><i class="fas fa-arrow-right-from-bracket"></i></div>
    <div class="stat-value"><?= $stats['borrowed_books'] ?></div>
    <div class="stat-label">Borrowed</div>
  </div>
  <div class="stat-card red slide-up">
    <div class="stat-icon"><i class="fas fa-clock-rotate-left"></i></div>
    <div class="stat-value"><?= $stats['overdue_books'] ?></div>
    <div class="stat-label">Overdue</div>
  </div>
  <div class="stat-card purple slide-up">
    <div class="stat-icon"><i class="fas fa-users"></i></div>
    <div class="stat-value"><?= $stats['total_users'] ?></div>
    <div class="stat-label">Students</div>
  </div>
</div>

<div class="grid-2 mb-3">

  <!-- Recent Borrows -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title"><i class="fas fa-arrow-right-from-bracket text-teal" style="margin-right:.4rem;"></i>Recent Borrows</div>
      <a href="borrows.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-scroll">
      <table>
        <thead><tr>
          <th>Student</th><th>Book</th><th>Due</th><th>Status</th>
        </tr></thead>
        <tbody>
          <?php foreach ($recent_borrows as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($r['title']) ?></td>
            <td>
              <?php if ($r['status'] !== 'returned'): ?>
                <?php if (is_overdue($r['due_date'])): ?>
                  <span class="overdue-indicator"><i class="fas fa-triangle-exclamation"></i><?= format_date($r['due_date']) ?></span>
                <?php else: ?>
                  <span class="text-secondary"><?= format_date($r['due_date']) ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted">Returned</span>
              <?php endif; ?>
            </td>
            <td>
              <?php
                $badge = ['borrowed'=>'badge-borrowed','returned'=>'badge-returned','overdue'=>'badge-overdue'];
              ?>
              <span class="badge <?= $badge[$r['status']] ?? '' ?>"><?= ucfirst($r['status']) ?></span>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recent_borrows)): ?>
            <tr><td colspan="4"><div class="empty-state"><i class="fas fa-inbox"></i><p>No borrow records yet</p></div></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Activity Feed -->
  <div class="card">
    <div class="card-title"><i class="fas fa-bolt"></i> Recent Activity</div>
    <ul class="activity-list">
      <?php foreach ($recent as $a):
        $dotClass = match($a['action']) { 'login','logout' => 'login', 'borrow' => 'borrow', 'return' => 'return', default => 'default' };
        $icons = ['login'=>'fa-right-to-bracket','logout'=>'fa-right-from-bracket','borrow'=>'fa-arrow-right-from-bracket','return'=>'fa-rotate-left'];
        $icon  = $icons[$a['action']] ?? 'fa-bolt';
      ?>
      <li class="activity-item">
        <div class="activity-dot <?= $dotClass ?>"><i class="fas <?= $icon ?>"></i></div>
        <div class="activity-content">
          <div class="activity-desc">
            <span class="badge <?= $a['actor_type']==='admin'?'badge-admin':'badge-student' ?>"><?= ucfirst($a['actor_type']) ?></span>
            &nbsp;<?= htmlspecialchars($a['description'] ?: $a['action']) ?>
          </div>
          <div class="activity-time"><?= date('M j, g:i a', strtotime($a['created_at'])) ?></div>
        </div>
      </li>
      <?php endforeach; ?>
      <?php if (empty($recent)): ?>
        <li class="empty-state"><i class="fas fa-clock"></i><p>No activity yet</p></li>
      <?php endif; ?>
    </ul>
  </div>

</div>

<!-- Overdue books -->
<?php if (!empty($overdues)): ?>
<div class="table-card">
  <div class="table-header">
    <div class="table-title"><i class="fas fa-triangle-exclamation" style="color:var(--red);margin-right:.4rem;"></i>Overdue Books <span class="badge badge-overdue"><?= count($overdues) ?></span></div>
    <a href="borrows.php?filter=overdue" class="btn btn-danger btn-sm">See All Overdue</a>
  </div>
  <div class="table-scroll">
    <table>
      <thead><tr>
        <th>Student</th><th>ID</th><th>Book Title</th><th>Due Date</th><th>Days Overdue</th><th>Fine</th><th>Action</th>
      </tr></thead>
      <tbody>
        <?php foreach ($overdues as $o):
          $days = abs(days_until_due($o['due_date']));
          $fine = $days * 1.00;
        ?>
        <tr>
          <td><?= htmlspecialchars($o['full_name']) ?></td>
          <td><code style="font-size:.78rem;color:var(--teal-500);"><?= htmlspecialchars($o['s_id']) ?></code></td>
          <td><?= htmlspecialchars($o['title']) ?></td>
          <td><span class="overdue-indicator"><i class="fas fa-triangle-exclamation"></i><?= format_date($o['due_date']) ?></span></td>
          <td><span class="badge badge-overdue"><?= $days ?> day<?= $days!=1?'s':'' ?></span></td>
          <td style="color:var(--amber);font-weight:600;">$<?= number_format($fine,2) ?></td>
          <td>
            <form method="POST" action="borrows.php" style="display:inline;">
              <input type="hidden" name="action" value="return"/>
              <input type="hidden" name="borrow_id" value="<?= $o['id'] ?>"/>
              <button class="btn btn-success btn-sm" data-confirm="Mark this book as returned?">
                <i class="fas fa-rotate-left"></i> Return
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

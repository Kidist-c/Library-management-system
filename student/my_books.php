<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_student();
sync_overdue();

$uid     = (int)current_user()['id'];
$borrows = get_student_borrows($uid);

$page_title   = 'My Books';
$active_nav   = 'my_books';
$topbar_title = 'My Borrow History';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> My Books</div>
    <h1>My Books</h1>
    <p><?= count($borrows) ?> total borrow record<?= count($borrows) != 1 ? 's' : '' ?></p>
  </div>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">Borrow History</div>
    <div class="table-actions">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search book title…" data-search-table="myBooksTable"/>
      </div>
      <div data-filter-group style="display:flex;gap:.4rem;">
        <button class="btn btn-secondary btn-sm active" data-filter-table="myBooksTable" data-filter="all">All</button>
        <button class="btn btn-secondary btn-sm" data-filter-table="myBooksTable" data-filter="borrowed">Active</button>
        <button class="btn btn-secondary btn-sm" data-filter-table="myBooksTable" data-filter="overdue">Overdue</button>
        <button class="btn btn-secondary btn-sm" data-filter-table="myBooksTable" data-filter="returned">Returned</button>
      </div>
    </div>
  </div>

  <div class="table-scroll">
    <table id="myBooksTable">
      <thead><tr>
        <th>#</th><th>Book</th><th>Borrow Date</th><th>Due Date</th><th>Return Date</th><th>Fine</th><th>Status</th>
      </tr></thead>
      <tbody>
        <?php if (empty($borrows)): ?>
        <tr><td colspan="7">
          <div class="empty-state">
            <i class="fas fa-bookmark"></i>
            <h3>No borrow history</h3>
            <p>You haven't borrowed any books yet.</p>
            <a href="books.php" class="btn btn-primary btn-sm" style="margin-top:1rem;">Browse Books</a>
          </div>
        </td></tr>
        <?php endif; ?>

        <?php foreach ($borrows as $i => $r):
          $statusBadge = ['borrowed'=>'badge-borrowed','returned'=>'badge-returned','overdue'=>'badge-overdue'][$r['status']] ?? '';
          $days_left   = $r['status'] !== 'returned' ? days_until_due($r['due_date']) : null;
        ?>
        <tr data-status="<?= htmlspecialchars($r['status']) ?>">
          <td style="color:var(--text-muted);font-size:.8rem;"><?= $i + 1 ?></td>
          <td>
            <div style="font-weight:600;"><?= htmlspecialchars($r['title']) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($r['author']) ?></div>
          </td>
          <td style="color:var(--text-secondary);font-size:.875rem;"><?= format_date($r['borrow_date']) ?></td>
          <td>
            <?php if ($r['status'] === 'overdue'): ?>
              <span class="overdue-indicator"><i class="fas fa-triangle-exclamation"></i><?= format_date($r['due_date']) ?></span>
            <?php elseif ($r['status'] === 'borrowed' && $days_left !== null && $days_left <= 3): ?>
              <span style="color:var(--amber);font-weight:600;"><?= format_date($r['due_date']) ?></span>
              <div style="font-size:.72rem;color:var(--amber);">
                <?= $days_left > 0 ? "{$days_left} day(s) left" : 'Due today!' ?>
              </div>
            <?php else: ?>
              <span style="color:var(--text-secondary);"><?= format_date($r['due_date']) ?></span>
            <?php endif; ?>
          </td>
          <td style="color:var(--text-secondary);">
            <?= $r['return_date'] ? format_date($r['return_date']) : '<span class="text-muted">—</span>' ?>
          </td>
          <td>
            <?php if ($r['fine_amount'] > 0): ?>
              <span style="color:var(--amber);font-weight:600;">$<?= number_format($r['fine_amount'], 2) ?></span>
              <?php if ($r['fine_paid']): ?>
                <span class="badge badge-available" style="font-size:.65rem;">Paid</span>
              <?php endif; ?>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= $statusBadge ?>"><?= ucfirst($r['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Fine notice -->
<?php
$total_fine = array_sum(array_column(array_filter($borrows, fn($b) => !$b['fine_paid']), 'fine_amount'));
if ($total_fine > 0):
?>
<div class="alert alert-warning" style="margin-top:1.25rem;">
  <i class="fas fa-triangle-exclamation"></i>
  <div>
    <strong>Outstanding Fine: $<?= number_format($total_fine, 2) ?></strong><br/>
    <span style="font-size:.85rem;">Please visit the library desk to settle overdue fines.</span>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

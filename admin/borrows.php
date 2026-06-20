<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
sync_overdue();

// Handle return action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return') {
    $borrow_id = (int)($_POST['borrow_id'] ?? 0);
    $result    = return_book($borrow_id, current_user()['id']);
    if ($result['success']) {
        $fine_msg = $result['fine'] > 0 ? " Fine applied: $" . number_format($result['fine'], 2) : '';
        set_flash('success', 'Book returned successfully.' . $fine_msg);
    } else {
        set_flash('error', $result['message']);
    }
    header('Location: borrows.php'); exit;
}

$borrows    = get_all_borrows();
$filter_tab = sanitize_input($_GET['filter'] ?? 'all');

$page_title   = 'Borrow Records';
$active_nav   = 'borrows';
$topbar_title = 'Borrow & Return';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span> Borrows</div>
    <h1>Borrow Records</h1>
    <p><?= count($borrows) ?> total records</p>
  </div>
  <a href="issue_book.php" class="btn btn-primary">
    <i class="fas fa-plus"></i> Issue Book
  </a>
</div>

<!-- Quick stats bar -->
<?php
$total    = count($borrows);
$active   = count(array_filter($borrows, fn($r) => $r['status'] === 'borrowed'));
$overdue  = count(array_filter($borrows, fn($r) => $r['status'] === 'overdue'));
$returned = count(array_filter($borrows, fn($r) => $r['status'] === 'returned'));
?>
<div class="stats-grid stagger" style="margin-bottom:1.5rem;">
  <div class="stat-card teal slide-up">
    <div class="stat-icon"><i class="fas fa-list"></i></div>
    <div class="stat-value"><?= $total ?></div>
    <div class="stat-label">Total Records</div>
  </div>
  <div class="stat-card amber slide-up">
    <div class="stat-icon"><i class="fas fa-arrow-right-from-bracket"></i></div>
    <div class="stat-value"><?= $active ?></div>
    <div class="stat-label">Currently Borrowed</div>
  </div>
  <div class="stat-card red slide-up">
    <div class="stat-icon"><i class="fas fa-clock-rotate-left"></i></div>
    <div class="stat-value"><?= $overdue ?></div>
    <div class="stat-label">Overdue</div>
  </div>
  <div class="stat-card green slide-up">
    <div class="stat-icon"><i class="fas fa-rotate-left"></i></div>
    <div class="stat-value"><?= $returned ?></div>
    <div class="stat-label">Returned</div>
  </div>
</div>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">All Borrow Records</div>
    <div class="table-actions">
      <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Search student, book…" data-search-table="borrowsTable"/>
      </div>
      <div data-filter-group style="display:flex;gap:.4rem;flex-wrap:wrap;">
        <button class="btn btn-secondary btn-sm <?= $filter_tab==='all'?'active':'' ?>" data-filter-table="borrowsTable" data-filter="all">All</button>
        <button class="btn btn-secondary btn-sm <?= $filter_tab==='borrowed'?'active':'' ?>" data-filter-table="borrowsTable" data-filter="borrowed">Borrowed</button>
        <button class="btn btn-secondary btn-sm <?= $filter_tab==='overdue'?'active':'' ?>" data-filter-table="borrowsTable" data-filter="overdue">Overdue</button>
        <button class="btn btn-secondary btn-sm <?= $filter_tab==='returned'?'active':'' ?>" data-filter-table="borrowsTable" data-filter="returned">Returned</button>
      </div>
      <button class="btn btn-secondary btn-sm" onclick="exportTableCSV('borrowsTable','borrows.csv')">
        <i class="fas fa-download"></i> Export
      </button>
    </div>
  </div>

  <div class="table-scroll">
    <table id="borrowsTable">
      <thead><tr>
        <th>#</th>
        <th>Student</th>
        <th>Book</th>
        <th>Borrow Date</th>
        <th>Due Date</th>
        <th>Return Date</th>
        <th>Fine</th>
        <th>Status</th>
        <th>Action</th>
      </tr></thead>
      <tbody>
        <?php if (empty($borrows)): ?>
        <tr><td colspan="9">
          <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>No borrow records</h3>
            <p>Issue a book to create the first record.</p>
          </div>
        </td></tr>
        <?php endif; ?>

        <?php foreach ($borrows as $i => $r):
          // Auto-detect overdue
          if ($r['status'] === 'borrowed' && is_overdue($r['due_date'])) $r['status'] = 'overdue';
          $statusBadge = ['borrowed'=>'badge-borrowed','returned'=>'badge-returned','overdue'=>'badge-overdue'][$r['status']] ?? '';
        ?>
        <tr data-status="<?= htmlspecialchars($r['status']) ?>">
          <td style="color:var(--text-muted);font-size:.8rem;"><?= $i+1 ?></td>
          <td>
            <div style="font-weight:600;"><?= htmlspecialchars($r['student_name']) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($r['student_code']) ?></div>
          </td>
          <td>
            <div style="font-weight:500;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
              <?= htmlspecialchars($r['title']) ?>
            </div>
            <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($r['author']) ?></div>
          </td>
          <td><?= format_date($r['borrow_date']) ?></td>
          <td>
            <?php if ($r['status'] === 'overdue'): ?>
              <span class="overdue-indicator"><i class="fas fa-triangle-exclamation"></i><?= format_date($r['due_date']) ?></span>
            <?php else: ?>
              <?= format_date($r['due_date']) ?>
            <?php endif; ?>
          </td>
          <td>
            <?= $r['return_date'] ? format_date($r['return_date']) : '<span class="text-muted">—</span>' ?>
          </td>
          <td>
            <?php if ($r['fine_amount'] > 0): ?>
              <span style="color:var(--amber);font-weight:600;">$<?= number_format($r['fine_amount'],2) ?></span>
            <?php else: ?>
              <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= $statusBadge ?>"><?= ucfirst($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] !== 'returned'): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="return"/>
                <input type="hidden" name="borrow_id" value="<?= $r['id'] ?>"/>
                <button class="btn btn-success btn-sm"
                        data-confirm="Mark book '<?= htmlspecialchars($r['title']) ?>' as returned?">
                  <i class="fas fa-rotate-left"></i> Return
                </button>
              </form>
            <?php else: ?>
              <span class="text-muted" style="font-size:.8rem;"><i class="fas fa-circle-check" style="color:var(--green);"></i> Done</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// Auto-activate filter tab from URL
if ($filter_tab !== 'all'):
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const btn = document.querySelector('[data-filter="<?= htmlspecialchars($filter_tab) ?>"]');
  if (btn) btn.click();
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

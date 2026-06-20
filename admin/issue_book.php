<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id    = (int)($_POST['user_id'] ?? 0);
    $book_id    = (int)($_POST['book_id'] ?? 0);
    $loan_days  = max(1, min(90, (int)($_POST['loan_days'] ?? 14)));

    if (!$user_id || !$book_id) {
        set_flash('error', 'Please select both a student and a book.');
    } else {
        $result = borrow_book($user_id, $book_id, current_user()['id'], $loan_days);
        if ($result['success']) {
            set_flash('success', 'Book issued! Due date: ' . format_date($result['due_date']));
            header('Location: borrows.php'); exit;
        } else {
            set_flash('error', $result['message']);
        }
    }
}

$books    = get_all_books('', 'available');
$students = get_all_students();

$page_title   = 'Issue Book';
$active_nav   = 'issue';
$topbar_title = 'Issue a Book';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-left">
    <div class="breadcrumb">
      <a href="dashboard.php">Dashboard</a><span class="breadcrumb-sep">/</span>
      <a href="borrows.php">Borrows</a><span class="breadcrumb-sep">/</span>
      Issue Book
    </div>
    <h1>Issue a Book</h1>
    <p>Assign a book to a registered student</p>
  </div>
</div>

<div class="grid-2">

  <div class="card">
    <div class="card-title"><i class="fas fa-hand-holding-heart"></i> Issue Form</div>

    <form method="POST" action="issue_book.php">

      <div class="form-group">
        <label class="form-label">Student *</label>
        <select class="form-control" name="user_id" required>
          <option value="">— Select a student —</option>
          <?php foreach ($students as $s): ?>
            <option value="<?= $s['id'] ?>">
              <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['student_id']) ?>)
              — <?= $s['active_borrows'] ?> active
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Book *</label>
        <select class="form-control" name="book_id" required>
          <option value="">— Select a book —</option>
          <?php foreach ($books as $b): ?>
            <option value="<?= $b['id'] ?>">
              <?= htmlspecialchars($b['title']) ?> — <?= htmlspecialchars($b['author']) ?>
              (<?= $b['available_copies'] ?> available)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Loan Period (days)</label>
        <select class="form-control" name="loan_days" id="loan_days">
          <option value="7">7 days</option>
          <option value="14" selected>14 days (default)</option>
          <option value="21">21 days</option>
          <option value="30">30 days</option>
        </select>
        <p style="font-size:.8rem;color:var(--text-secondary);margin-top:.4rem;">
          Due date: <strong id="due_date_preview" style="color:var(--teal-500);"></strong>
        </p>
      </div>

      <button class="btn btn-primary btn-block" type="submit">
        <i class="fas fa-paper-plane"></i> Issue Book
      </button>
    </form>
  </div>

  <!-- Quick info card -->
  <div class="card">
    <div class="card-title"><i class="fas fa-circle-info"></i> Issue Guidelines</div>
    <ul class="activity-list">
      <li class="activity-item">
        <div class="activity-dot login"><i class="fas fa-circle-check"></i></div>
        <div class="activity-content">
          <div class="activity-desc">Only available books can be issued</div>
        </div>
      </li>
      <li class="activity-item">
        <div class="activity-dot borrow"><i class="fas fa-user"></i></div>
        <div class="activity-content">
          <div class="activity-desc">A student can hold the same book only once at a time</div>
        </div>
      </li>
      <li class="activity-item">
        <div class="activity-dot return"><i class="fas fa-calendar"></i></div>
        <div class="activity-content">
          <div class="activity-desc">Default loan period is 14 days from today</div>
        </div>
      </li>
      <li class="activity-item">
        <div class="activity-dot default"><i class="fas fa-dollar-sign"></i></div>
        <div class="activity-content">
          <div class="activity-desc">Overdue fine: $1.00 per day after due date</div>
        </div>
      </li>
    </ul>

    <div class="divider"></div>
    <div style="font-size:.85rem;color:var(--text-secondary);">
      <strong style="color:var(--text-primary);">Available books:</strong>
      <span class="badge badge-available" style="margin-left:.4rem;"><?= count($books) ?></span>
    </div>
  </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

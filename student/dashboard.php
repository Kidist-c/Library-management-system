<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_student();
sync_overdue();

$uid    = (int)current_user()['id'];
$stats  = get_student_stats($uid);
$borrows = get_db()->prepare(
    "SELECT bb.*, b.title, b.author FROM borrowed_books bb
     JOIN books b ON bb.book_id = b.id
     WHERE bb.user_id = ? AND bb.status IN ('borrowed','overdue')
     ORDER BY bb.due_date ASC LIMIT 6"
);
$borrows->execute([$uid]);
$active_borrows = $borrows->fetchAll();

$page_title   = 'My Dashboard';
$active_nav   = 'dashboard';
$topbar_title = 'My Dashboard';
$rel          = '../';
require __DIR__ . '/../includes/header.php';
?>

<!-- Greeting -->
<div style="margin-bottom:1.5rem;">
  <h2 style="font-family:'Syne',sans-serif;font-size:1.4rem;font-weight:800;color:var(--text-primary);">
    Hello, <?= htmlspecialchars(explode(' ', current_user()['name'])[0]) ?> 👋
  </h2>
  <p style="color:var(--text-secondary);font-size:.9rem;">Here's your library overview for today — <?= date('l, F j, Y') ?></p>
</div>

<!-- Stats -->
<div class="stats-grid stagger" style="margin-bottom:1.75rem;">
  <div class="stat-card teal slide-up">
    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
    <div class="stat-value"><?= $stats['active'] ?></div>
    <div class="stat-label">Currently Borrowed</div>
  </div>
  <div class="stat-card red slide-up">
    <div class="stat-icon"><i class="fas fa-clock-rotate-left"></i></div>
    <div class="stat-value"><?= $stats['overdue'] ?></div>
    <div class="stat-label">Overdue</div>
  </div>
  <div class="stat-card green slide-up">
    <div class="stat-icon"><i class="fas fa-rotate-left"></i></div>
    <div class="stat-value"><?= $stats['returned'] ?></div>
    <div class="stat-label">Returned</div>
  </div>
</div>

<div class="grid-2">

  <!-- Active Borrows -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title"><i class="fas fa-bookmark text-teal" style="margin-right:.4rem;"></i>My Active Books</div>
      <a href="my_books.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if (empty($active_borrows)): ?>
      <div class="empty-state">
        <i class="fas fa-books"></i>
        <h3>No active borrows</h3>
        <p>Browse the catalogue to borrow a book.</p>
        <a href="books.php" class="btn btn-primary btn-sm" style="margin-top:1rem;">Browse Books</a>
      </div>
    <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Book</th><th>Due Date</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($active_borrows as $b): ?>
          <tr>
            <td>
              <div style="font-weight:600;font-size:.875rem;"><?= htmlspecialchars($b['title']) ?></div>
              <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['author']) ?></div>
            </td>
            <td>
              <?php
                $days_left = days_until_due($b['due_date']);
                if ($b['status'] === 'overdue'):
              ?>
                <span class="overdue-indicator"><i class="fas fa-triangle-exclamation"></i><?= format_date($b['due_date']) ?></span>
                <div style="font-size:.72rem;color:var(--red);"><?= abs($days_left) ?> day<?= abs($days_left)!=1?'s':'' ?> overdue</div>
              <?php elseif ($days_left <= 3): ?>
                <span style="color:var(--amber);font-weight:600;"><?= format_date($b['due_date']) ?></span>
                <div style="font-size:.72rem;color:var(--amber);">Due soon!</div>
              <?php else: ?>
                <span><?= format_date($b['due_date']) ?></span>
                <div style="font-size:.72rem;color:var(--text-muted);"><?= $days_left ?> days left</div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $b['status']==='overdue'?'badge-overdue':'badge-borrowed' ?>">
                <?= ucfirst($b['status']) ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Quick Browse -->
  <div class="card">
    <div class="card-title"><i class="fas fa-compass"></i> Quick Actions</div>

    <a href="books.php" style="display:flex;align-items:center;gap:1rem;padding:1rem;background:var(--bg-700);border-radius:10px;text-decoration:none;margin-bottom:.75rem;border:1px solid var(--border);transition:var(--transition);"
       onmouseover="this.style.borderColor='var(--border-hover)'" onmouseout="this.style.borderColor='var(--border)'">
      <div style="width:42px;height:42px;background:rgba(0,212,200,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--teal-500);font-size:1.1rem;flex-shrink:0;">
        <i class="fas fa-magnifying-glass"></i>
      </div>
      <div>
        <div style="font-weight:600;color:var(--text-primary);">Browse Books</div>
        <div style="font-size:.8rem;color:var(--text-secondary);">Search the full catalogue</div>
      </div>
      <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
    </a>

    <a href="my_books.php" style="display:flex;align-items:center;gap:1rem;padding:1rem;background:var(--bg-700);border-radius:10px;text-decoration:none;margin-bottom:.75rem;border:1px solid var(--border);transition:var(--transition);"
       onmouseover="this.style.borderColor='var(--border-hover)'" onmouseout="this.style.borderColor='var(--border)'">
      <div style="width:42px;height:42px;background:rgba(167,139,250,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--purple);font-size:1.1rem;flex-shrink:0;">
        <i class="fas fa-bookmark"></i>
      </div>
      <div>
        <div style="font-weight:600;color:var(--text-primary);">My Borrow History</div>
        <div style="font-size:.8rem;color:var(--text-secondary);">View all past & current borrows</div>
      </div>
      <i class="fas fa-chevron-right" style="margin-left:auto;color:var(--text-muted);"></i>
    </a>

    <?php if ($stats['overdue'] > 0): ?>
    <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:10px;padding:1rem;margin-top:.5rem;">
      <div style="display:flex;align-items:center;gap:.6rem;color:var(--red);font-weight:600;margin-bottom:.3rem;">
        <i class="fas fa-triangle-exclamation"></i> Overdue Notice
      </div>
      <p style="font-size:.85rem;color:var(--text-secondary);">
        You have <strong style="color:var(--red);"><?= $stats['overdue'] ?> overdue book<?= $stats['overdue']!=1?'s':'' ?></strong>.
        Please return them to the library to avoid additional fines.
      </p>
    </div>
    <?php endif; ?>
  </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

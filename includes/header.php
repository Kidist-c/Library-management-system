<?php
/**
 * header.php — Shared HTML head + sidebar + topbar
 *
 * Required vars (set before include):
 * $page_title  string  — browser tab title
 * $active_nav  string  — slug of active nav item
 * $topbar_title string — h1 shown in topbar
 */

if (session_status() === PHP_SESSION_NONE) session_start();
$user = function_exists('current_user') ? current_user() : [];
$user_type = $user['type'] ?? ($_SESSION['user_type'] ?? '');
$user_name = $user['name'] ?? ($_SESSION['user_name'] ?? 'User');

$is_admin   = ($user_type === 'admin');
$is_student = ($user_type === 'student');

$page_title   = $page_title   ?? 'Library';
$active_nav   = $active_nav   ?? '';
$topbar_title = $topbar_title ?? $page_title;

// Determine base path for assets
$base = rtrim(dirname($_SERVER['PHP_SELF']), '/');
// Simple relative path resolution
$depth = substr_count(trim($_SERVER['PHP_SELF'], '/'), '/') - 1;
$rel   = $depth > 0 ? str_repeat('../', $depth) : './';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($page_title) ?> — Bibliothèque LMS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link rel="stylesheet" href="<?= $rel ?>assets/css/style.css"/>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="app-layout">

<!-- ====================================================
     SIDEBAR
     ==================================================== -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon"><i class="fas fa-book-open"></i></div>
    <div class="sidebar-logo-text">
      Bibliothèque
      <small>Library Management</small>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php if ($is_admin): ?>
      <div class="nav-section-label">Overview</div>
      <a href="<?= $rel ?>admin/dashboard.php" class="nav-item <?= $active_nav==='dashboard'?'active':'' ?>">
        <i class="fas fa-gauge-high"></i> Dashboard
      </a>

      <div class="nav-section-label">Catalogue</div>
      <a href="<?= $rel ?>admin/books.php" class="nav-item <?= $active_nav==='books'?'active':'' ?>">
        <i class="fas fa-books"></i> Books
      </a>
      <a href="<?= $rel ?>admin/categories.php" class="nav-item <?= $active_nav==='categories'?'active':'' ?>">
        <i class="fas fa-tags"></i> Categories
      </a>

      <div class="nav-section-label">Circulation</div>
      <a href="<?= $rel ?>admin/borrows.php" class="nav-item <?= $active_nav==='borrows'?'active':'' ?>">
        <i class="fas fa-arrow-right-from-bracket"></i> Borrow Records
        <?php
          // Overdue badge
          if (function_exists('get_db')) {
            try {
              $ov = get_db()->query("SELECT COUNT(*) FROM borrowed_books WHERE status='overdue'")->fetchColumn();
              if ($ov > 0) echo '<span class="nav-badge">'.$ov.'</span>';
            } catch(Throwable $e) {}
          }
        ?>
      </a>
      <a href="<?= $rel ?>admin/issue_book.php" class="nav-item <?= $active_nav==='issue'?'active':'' ?>">
        <i class="fas fa-hand-holding-heart"></i> Issue Book
      </a>

      <div class="nav-section-label">Users</div>
      <a href="<?= $rel ?>admin/students.php" class="nav-item <?= $active_nav==='students'?'active':'' ?>">
        <i class="fas fa-users"></i> Students
      </a>

    <?php elseif ($is_student): ?>
      <div class="nav-section-label">My Library</div>
      <a href="<?= $rel ?>student/dashboard.php" class="nav-item <?= $active_nav==='dashboard'?'active':'' ?>">
        <i class="fas fa-gauge-high"></i> Dashboard
      </a>
      <a href="<?= $rel ?>student/books.php" class="nav-item <?= $active_nav==='books'?'active':'' ?>">
        <i class="fas fa-magnifying-glass"></i> Browse Books
      </a>
      <a href="<?= $rel ?>student/my_books.php" class="nav-item <?= $active_nav==='my_books'?'active':'' ?>">
        <i class="fas fa-bookmark"></i> My Books
      </a>
    <?php endif; ?>

    <div class="nav-section-label">Account</div>
    <a href="<?= $rel ?>logout.php" class="nav-item">
      <i class="fas fa-right-from-bracket"></i> Sign Out
    </a>
  </nav>

  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($user_name) ?></div>
      <div class="user-role"><?= $is_admin ? ($user['role'] ?? 'Admin') : 'Student' ?></div>
    </div>
  </div>
</aside>

<!-- ====================================================
     MAIN WRAPPER
     ==================================================== -->
<div class="main-wrapper">

  <!-- Topbar -->
  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
      <i class="fas fa-bars"></i>
    </button>

    <div class="topbar-title"><?= htmlspecialchars($topbar_title) ?></div>

    <div class="topbar-search">
      <i class="fas fa-search"></i>
      <input type="text" id="globalSearch" placeholder="Quick search…" autocomplete="off"/>
    </div>

    <div class="topbar-actions">
      <?php if ($is_admin): ?>
      <a href="<?= $rel ?>admin/borrows.php" class="topbar-btn" title="Borrow Records">
        <i class="fas fa-bell"></i>
        <?php
          if (function_exists('get_db')) {
            try {
              $ov2 = get_db()->query("SELECT COUNT(*) FROM borrowed_books WHERE status='overdue'")->fetchColumn();
              if ($ov2 > 0) echo '<span class="notif-dot"></span>';
            } catch(Throwable $e) {}
          }
        ?>
      </a>
      <?php endif; ?>
      <a href="<?= $rel ?>logout.php" class="topbar-btn" title="Sign out">
        <i class="fas fa-right-from-bracket"></i>
      </a>
    </div>
  </header>

  <!-- Page Content Start -->
  <main class="main-content">
<?php
// Show flash message if any
if (function_exists('get_flash')) {
  $flash = get_flash();
  if ($flash):
    $icon = ['success'=>'circle-check','error'=>'circle-xmark','warning'=>'triangle-exclamation','info'=>'circle-info'][$flash['type']] ?? 'circle-info';
?>
<div class="alert alert-<?= $flash['type'] ?>" data-auto-dismiss="5000">
  <i class="fas fa-<?= $icon ?>"></i>
  <span><?= htmlspecialchars($flash['message']) ?></span>
</div>
<?php endif; } ?>

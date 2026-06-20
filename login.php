<?php
/**
 * login.php — Unified login page (admin & student)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    $type = $_SESSION['user_type'] ?? '';
    header('Location: ' . ($type === 'admin' ? '/admin/dashboard.php' : '/student/dashboard.php'));
    exit;
}

$error = '';
$tab   = $_GET['tab'] ?? 'student'; // default tab

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type     = sanitize_input($_POST['login_type'] ?? 'student');
    $email    = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $result = ($type === 'admin') ? login_admin($email, $password) : login_student($email, $password);
        if ($result['success']) {
            $dest = ($type === 'admin') ? 'admin/dashboard.php' : 'student/dashboard.php';
            header("Location: {$dest}");
            exit;
        } else {
            $error = $result['message'];
            $tab   = $type;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sign In — Bibliothèque LMS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body>

<div class="auth-wrapper">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="auth-logo-icon"><i class="fas fa-book-open"></i></div>
      <div class="auth-logo-text">Biblio<span>thèque</span></div>
    </div>

    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-subtitle">Sign in to access the library system</p>

    <!-- Tab selector -->
    <div class="auth-tabs">
      <button class="auth-tab <?= $tab === 'student' ? 'active' : '' ?>" onclick="setTab('student')">
        <i class="fas fa-user-graduate"></i> Student
      </button>
      <button class="auth-tab <?= $tab === 'admin' ? 'active' : '' ?>" onclick="setTab('admin')">
        <i class="fas fa-shield-halved"></i> Admin
      </button>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error" data-auto-dismiss="5000">
        <i class="fas fa-circle-xmark"></i>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <?php
    $flash = get_flash();
    if ($flash):
      $icon = ['success'=>'circle-check','error'=>'circle-xmark','warning'=>'triangle-exclamation','info'=>'circle-info'][$flash['type']] ?? 'circle-info';
    ?>
    <div class="alert alert-<?= $flash['type'] ?>" data-auto-dismiss="5000">
      <i class="fas fa-<?= $icon ?>"></i>
      <span><?= htmlspecialchars($flash['message']) ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <input type="hidden" name="login_type" id="login_type" value="<?= htmlspecialchars($tab) ?>"/>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <input class="form-control" type="email" name="email" placeholder="you@example.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus/>
          <i class="fas fa-envelope input-icon"></i>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div class="input-group">
          <input class="form-control" type="password" name="password" id="loginPw" placeholder="Enter your password" required/>
          <i class="fas fa-lock input-icon"></i>
        </div>
        <div style="text-align:right;margin-top:0.4rem;">
          <button type="button" onclick="togglePw()" style="background:none;border:none;color:var(--text-muted);font-size:0.78rem;cursor:pointer;">
            <i class="fas fa-eye" id="eyeIcon"></i> Show
          </button>
        </div>
      </div>

      <button class="btn btn-primary btn-block btn-lg" type="submit">
        <i class="fas fa-arrow-right-to-bracket"></i> Sign In
      </button>
    </form>

    <div class="divider"></div>

    <p style="text-align:center;font-size:0.875rem;color:var(--text-secondary);">
      Don't have an account?
      <a href="register.php" style="color:var(--teal-500);font-weight:600;text-decoration:none;">Register here</a>
    </p>

    <p style="text-align:center;font-size:0.75rem;color:var(--text-muted);margin-top:0.75rem;">
      <strong>Demo:</strong> admin@library.com / Admin@123
    </p>

  </div><!-- /.auth-card -->
</div>

<script src="assets/js/main.js"></script>
<script>
function setTab(type) {
  document.getElementById('login_type').value = type;
  document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
  event.currentTarget.classList.add('active');
}

function togglePw() {
  const pw = document.getElementById('loginPw');
  const icon = document.getElementById('eyeIcon');
  if (pw.type === 'password') {
    pw.type = 'text'; icon.className = 'fas fa-eye-slash';
  } else {
    pw.type = 'password'; icon.className = 'fas fa-eye';
  }
}
</script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    header('Location: ' . ($_SESSION['user_type'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
    exit;
}

$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'full_name'  => sanitize_input($_POST['full_name'] ?? ''),
        'email'      => sanitize_input($_POST['email'] ?? ''),
        'student_id' => sanitize_input($_POST['student_id'] ?? ''),
        'phone'      => sanitize_input($_POST['phone'] ?? ''),
        'password'   => $_POST['password'] ?? '',
        'confirm_pw' => $_POST['confirm_password'] ?? '',
    ];

    if (empty($values['full_name']))   $errors[] = 'Full name is required.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (empty($values['student_id']))  $errors[] = 'Student ID is required.';
    if (strlen($values['password']) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($values['password'] !== $values['confirm_pw']) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $result = register_student($values);
        if ($result['success']) {
            set_flash('success', $result['message']);
            header('Location: login.php');
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register — Bibliothèque LMS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link rel="stylesheet" href="assets/css/style.css"/>
</head>
<body>

<div class="auth-wrapper">
  <div class="auth-card" style="max-width:520px;">

    <div class="auth-logo">
      <div class="auth-logo-icon"><i class="fas fa-book-open"></i></div>
      <div class="auth-logo-text">Biblio<span>thèque</span></div>
    </div>

    <h1 class="auth-title">Create your account</h1>
    <p class="auth-subtitle">Student registration</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <i class="fas fa-circle-xmark"></i>
        <ul style="margin:0;padding-left:1.1rem;">
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="input-group">
            <input class="form-control" type="text" name="full_name" placeholder="Jane Doe"
                   value="<?= htmlspecialchars($values['full_name'] ?? '') ?>" required/>
            <i class="fas fa-user input-icon"></i>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Student ID</label>
          <div class="input-group">
            <input class="form-control" type="text" name="student_id" placeholder="STU-2024-001"
                   value="<?= htmlspecialchars($values['student_id'] ?? '') ?>" required/>
            <i class="fas fa-id-card input-icon"></i>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <div class="input-group">
          <input class="form-control" type="email" name="email" placeholder="you@university.edu"
                 value="<?= htmlspecialchars($values['email'] ?? '') ?>" required/>
          <i class="fas fa-envelope input-icon"></i>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Phone Number (optional)</label>
        <div class="input-group">
          <input class="form-control" type="tel" name="phone" placeholder="+1 555 000 0000"
                 value="<?= htmlspecialchars($values['phone'] ?? '') ?>"/>
          <i class="fas fa-phone input-icon"></i>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input class="form-control" type="password" name="password" id="password" placeholder="Min 8 characters" required/>
            <i class="fas fa-lock input-icon"></i>
          </div>
          <!-- strength bar -->
          <div style="margin-top:0.4rem;">
            <div style="height:4px;background:var(--bg-600);border-radius:4px;overflow:hidden;">
              <div id="pwStrengthBar" style="height:100%;width:0;border-radius:4px;transition:width 0.3s,background 0.3s;"></div>
            </div>
            <span id="pwStrengthLabel" style="font-size:0.72rem;color:var(--text-muted);"></span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <div class="input-group">
            <input class="form-control" type="password" name="confirm_password" id="confirm_password" placeholder="Repeat password" required/>
            <i class="fas fa-lock input-icon"></i>
          </div>
          <span id="pwMatchMsg" style="font-size:0.72rem;"></span>
        </div>
      </div>

      <button class="btn btn-primary btn-block btn-lg" type="submit">
        <i class="fas fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="divider"></div>
    <p style="text-align:center;font-size:0.875rem;color:var(--text-secondary);">
      Already have an account?
      <a href="login.php" style="color:var(--teal-500);font-weight:600;text-decoration:none;">Sign in</a>
    </p>

  </div>
</div>

<script src="assets/js/main.js"></script>
</body>
</html>

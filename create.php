<?php
session_start();
require 'db.php';
require 'auth.php';
requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_number = strtoupper(trim($_POST['student_number']));
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $course = trim($_POST['course']);
    $year_level = trim($_POST['year_level'] ?? '');

    if (empty($student_number) || empty($fname) || empty($lname) || empty($email) || empty($course)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $check = $pdo->prepare("SELECT id FROM students WHERE student_number = ? OR email = ?");
        $check->execute([$student_number, $email]);
        if ($check->fetch()) {
            $error = 'Student number or email already exists.';
        } else {
            $pdo->prepare("INSERT INTO students (student_number, fname, lname, email, course, year_level) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$student_number, $fname, $lname, $email, $course, $year_level]);
            $success = 'Student added successfully!';
            $_POST = [];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Student — School Portal</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --ink:#1a1a2e; --ink-soft:#4a4a6a; --gold:#c9a84c; --gold-light:#f0d58c;
    --cream:#faf8f2; --white:#fff; --border:#e5e0d0;
    --error:#c0392b; --success:#1a6644;
  }

  body {
    font-family:'DM Sans',sans-serif; background:linear-gradient(135deg, var(--cream), #f5f0e5);
    min-height:100vh; color:var(--ink);
  }

  nav {
    background:linear-gradient(135deg, var(--ink), #2d2d52);
    padding:0 32px; display:flex; align-items:center; justify-content:space-between;
    height:70px; box-shadow:0 4px 24px rgba(26,26,46,.22);
    border-bottom:2px solid rgba(201,168,76,.15);
  }

  .nav-brand {
    font-family:'DM Serif Display',serif; color:#fff; font-size:22px;
    text-decoration:none; font-weight:600;
  }

  .btn-back {
    color:rgba(255,255,255,.65); text-decoration:none; font-size:13px;
    padding:8px 16px; border:1.5px solid rgba(255,255,255,.15);
    border-radius:10px; transition:all .25s ease; font-weight:500;
  }

  .btn-back:hover {
    color:#fff; border-color:rgba(255,255,255,.3); background:rgba(255,255,255,.08);
  }

  main {
    max-width:680px; margin:48px auto; padding:0 20px;
  }

  .form-card {
    background:var(--white); border-radius:20px;
    box-shadow:0 8px 40px rgba(26,26,46,.09);
    padding:48px; border:1px solid var(--border);
    animation:slideUp .5s ease both;
  }

  @keyframes slideUp {
    from { opacity:0; transform:translateY(30px); }
    to { opacity:1; transform:translateY(0); }
  }

  .form-header {
    margin-bottom:32px;
  }

  .form-header h1 {
    font-family:'DM Serif Display',serif; font-size:30px;
    color:var(--ink); margin-bottom:8px; font-weight:600;
  }

  .form-header p {
    color:var(--ink-soft); font-size:14px; font-weight:300;
  }

  .alert {
    padding:14px 18px; border-radius:12px; font-size:13.5px;
    margin-bottom:24px; display:flex; align-items:center; gap:10px;
    animation:slideDown .4s ease both;
  }

  @keyframes slideDown {
    from { opacity:0; transform:translateY(-12px); }
    to { opacity:1; transform:translateY(0); }
  }

  .alert-error {
    background:#fdf0ee; border:1.5px solid #f5c6c0; color:var(--error);
  }

  .alert-success {
    background:#edfaf3; border:1.5px solid #a8dfc3; color:var(--success);
  }

  .section-label {
    font-size:11px; font-weight:700; letter-spacing:.1em; text-transform:uppercase;
    color:#ccc; margin:26px 0 16px; padding-bottom:10px; border-bottom:1.5px solid var(--border);
  }

  .form-group {
    margin-bottom:20px;
  }

  .row {
    display:flex; gap:16px; margin-bottom:20px;
  }

  .row .form-group {
    flex:1; min-width:0; margin-bottom:0;
  }

  .form-group label {
    display:block; font-size:12px; font-weight:600; letter-spacing:.06em;
    text-transform:uppercase; color:var(--ink-soft); margin-bottom:8px;
  }

  .form-group input,
  .form-group select {
    width:100%; padding:12px 14px;
    border:1.5px solid var(--border); border-radius:12px;
    font-family:'DM Sans',sans-serif; font-size:15px;
    color:var(--ink); background:var(--cream);
    outline:none; transition:all .25s ease;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color:var(--gold); background:var(--white);
    box-shadow:0 0 0 4px rgba(201,168,76,.12);
  }

  .form-group input::placeholder {
    color:#999;
  }

  .hint {
    font-size:11px; color:#999; margin-top:6px; font-weight:300;
  }

  .form-actions {
    display:flex; gap:12px; margin-top:32px; padding-top:20px;
    border-top:1.5px solid var(--border);
  }

  .btn {
    padding:13px 24px; border-radius:12px; font-family:'DM Sans',sans-serif;
    font-size:14.5px; font-weight:600; cursor:pointer; text-decoration:none;
    border:none; transition:all .25s ease; display:inline-flex;
    align-items:center; justify-content:center;
  }

  .btn-primary {
    background:linear-gradient(135deg, var(--ink), #2d2d52);
    color:#fff; flex:1;
  }

  .btn-primary:hover {
    transform:translateY(-2px); box-shadow:0 6px 20px rgba(26,26,46,.18);
  }

  .btn-primary:active {
    transform:translateY(0);
  }

  .btn-secondary {
    background:transparent; color:var(--ink-soft);
    border:1.5px solid var(--border); flex-basis:150px;
  }

  .btn-secondary:hover {
    border-color:var(--ink-soft); color:var(--ink);
    background:rgba(0,0,0,.02);
  }

  @media(max-width:700px) {
    nav { padding:0 16px; }
    main { padding:0 16px; margin-top:32px; }
    .form-card { padding:28px; }
    .form-header h1 { font-size:24px; }
    .row { flex-direction:column; gap:0; }
    .form-actions { flex-direction:column; }
    .btn-secondary { flex-basis:auto; }
  }
</style>
</head>
<body>

<nav>
  <a href="index.php" class="nav-brand">🎓 School Portal</a>
  <a href="index.php" class="btn-back">← Back to List</a>
</nav>

<main>
  <div class="form-card">
    <div class="form-header">
      <h1>➕ Add New Student</h1>
      <p>Register a new student in the system</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success">✓ <?= htmlspecialchars($success) ?> <a href="index.php" style="color:var(--success); font-weight:600; text-decoration:none;">View all students →</a></div>
    <?php endif; ?>

    <form method="POST">
      <div class="section-label">Student Identity</div>

      <div class="form-group">
        <label for="student_number">Student Number *</label>
        <input type="text" id="student_number" name="student_number"
               placeholder="e.g. 2024-001"
               value="<?= htmlspecialchars($_POST['student_number'] ?? '') ?>"
               required autofocus>
        <div class="hint">Must be unique. Will be auto-uppercased.</div>
      </div>

      <div class="section-label">Personal Information</div>

      <div class="row">
        <div class="form-group">
          <label for="fname">First Name *</label>
          <input type="text" id="fname" name="fname"
                 placeholder="Juan"
                 value="<?= htmlspecialchars($_POST['fname'] ?? '') ?>"
                 required>
        </div>
        <div class="form-group">
          <label for="lname">Last Name *</label>
          <input type="text" id="lname" name="lname"
                 placeholder="Dela Cruz"
                 value="<?= htmlspecialchars($_POST['lname'] ?? '') ?>"
                 required>
        </div>
      </div>

      <div class="form-group">
        <label for="email">Email Address *</label>
        <input type="email" id="email" name="email"
               placeholder="student@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required>
      </div>

      <div class="section-label">Academic Information</div>

      <div class="form-group">
        <label for="course">Course / Program *</label>
        <select id="course" name="course" required>
          <option value="">-- Select Course --</option>
          <option value="BSIT" <?= ($_POST['course'] ?? '') === 'BSIT' ? 'selected' : '' ?>>🖥️ BSIT (Bachelor of Science in Information Technology)</option>
          <option value="BSMB" <?= ($_POST['course'] ?? '') === 'BSMB' ? 'selected' : '' ?>>💼 BSMB (Bachelor of Science in Management Business)</option>
          <option value="BSTLE" <?= ($_POST['course'] ?? '') === 'BSTLE' ? 'selected' : '' ?>>📚 BSTLE (Bachelor of Science in Teacher Education)</option>
          <option value="BSHE" <?= ($_POST['course'] ?? '') === 'BSHE' ? 'selected' : '' ?>>⚕️ BSHE (Bachelor of Science in Health Education)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="year_level">Year Level</label>
        <select id="year_level" name="year_level">
          <option value="">-- Select Year Level --</option>
          <option value="1st Year" <?= ($_POST['year_level'] ?? '') === '1st Year' ? 'selected' : '' ?>>1st Year</option>
          <option value="2nd Year" <?= ($_POST['year_level'] ?? '') === '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
          <option value="3rd Year" <?= ($_POST['year_level'] ?? '') === '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
          <option value="4th Year" <?= ($_POST['year_level'] ?? '') === '4th Year' ? 'selected' : '' ?>>4th Year</option>
        </select>
      </div>

      <div class="form-actions">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">✓ Add Student</button>
      </div>
    </form>
  </div>
</main>

</body>
</html>

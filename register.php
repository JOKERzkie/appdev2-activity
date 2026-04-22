<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_number = strtoupper(trim($_POST['student_number']));
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $course = trim($_POST['course'] ?? '');
    $year_level = trim($_POST['year_level'] ?? '');
    $section = trim($_POST['section'] ?? '');

    if (empty($student_number) || empty($fname) || empty($lname)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_number = ? OR email = ?");
        $stmt->execute([$student_number, $email]);

        if ($stmt->fetch()) {
            $error = 'Student number or email is already registered.';
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO students (student_number, fname, lname, email, course, year_level, section)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $student_number,
                $fname,
                $lname,
                $email,
                $course,
                $year_level,
                $section
            ]);

            $success = 'Account created successfully! You can now sign in with your student number.';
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
<title>Register — School Portal</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --ink:#1a1a2e; --ink-soft:#4a4a6a; --gold:#c9a84c; --gold-light:#f0d58c;
    --cream:#faf8f2; --white:#fff; --border:#e5e0d0;
    --error:#c0392b; --success:#1a6644; --shadow:0 8px 40px rgba(26,26,46,.13);
  }

  body {
    font-family:'DM Sans',sans-serif; background:linear-gradient(135deg, var(--cream), #f5f0e5);
    min-height:100vh; display:flex; align-items:center; justify-content:center;
    position:relative; overflow:hidden;
  }

  body::before {
    content:''; position:fixed; top:-120px; right:-120px; width:500px; height:500px;
    background:radial-gradient(circle, rgba(201,168,76,.12) 0%, transparent 70%);
    pointer-events:none;
  }

  body::after {
    content:''; position:fixed; bottom:-100px; left:-100px; width:400px; height:400px;
    background:radial-gradient(circle, rgba(26,26,46,.04) 0%, transparent 70%);
    pointer-events:none;
  }

  .card {
    display:flex; width:920px; max-width:96vw;
    background:var(--white); border-radius:24px;
    box-shadow:var(--shadow); overflow:hidden;
    animation:fadeUp .55s ease both;
  }

  @keyframes fadeUp {
    from { opacity:0; transform:translateY(26px); }
    to { opacity:1; transform:translateY(0); }
  }

  .panel-left {
    width:320px; flex-shrink:0; background:linear-gradient(135deg, var(--ink), #2d2d52);
    padding:52px 40px; display:flex; flex-direction:column;
    justify-content:space-between; position:relative; overflow:hidden;
    border-right:2px solid rgba(201,168,76,.15);
  }

  .panel-left::before {
    content:''; position:absolute; top:-60px; right:-60px; width:240px;
    height:240px; border:1px solid rgba(201,168,76,.2); border-radius:50%;
  }

  .panel-left::after {
    content:''; position:absolute; bottom:30px; left:-70px; width:180px;
    height:180px; border:1px solid rgba(201,168,76,.1); border-radius:50%;
  }

  .brand {
    position:relative; z-index:1;
  }

  .brand-badge {
    display:inline-block; background:rgba(201,168,76,.15);
    border:1.5px solid rgba(201,168,76,.3); color:var(--gold-light);
    font-size:11px; font-weight:700; letter-spacing:.15em;
    text-transform:uppercase; padding:7px 16px; border-radius:12px;
    margin-bottom:24px;
  }

  .brand h1 {
    font-family:'DM Serif Display',serif; color:var(--white);
    font-size:28px; line-height:1.3; margin-bottom:12px; font-weight:600;
  }

  .brand h1 em {
    color:var(--gold-light); font-style:italic;
  }

  .brand p {
    color:rgba(255,255,255,.45); font-size:13px; line-height:1.7;
    font-weight:300;
  }

  .steps {
    margin-top:28px; display:flex; flex-direction:column; gap:14px;
  }

  .step {
    display:flex; align-items:flex-start; gap:12px;
  }

  .step-num {
    width:28px; height:28px; border-radius:50%;
    background:rgba(201,168,76,.15); border:1.5px solid rgba(201,168,76,.35);
    color:var(--gold); font-size:12px; font-weight:700;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; margin-top:1px;
  }

  .step-text {
    font-size:12.5px; color:rgba(255,255,255,.48); line-height:1.5;
  }

  .panel-left-footer {
    position:relative; z-index:1;
  }

  .panel-left-footer p {
    color:rgba(255,255,255,.35); font-size:12px;
  }

  .panel-left-footer a {
    color:var(--gold-light); text-decoration:none; font-weight:600;
  }

  .panel-left-footer a:hover {
    text-decoration:underline;
  }

  .panel-right {
    flex:1; padding:48px 44px;
    display:flex; flex-direction:column; justify-content:center;
  }

  .form-header {
    margin-bottom:28px;
  }

  .form-header h2 {
    font-family:'DM Serif Display',serif; font-size:28px;
    color:var(--ink); margin-bottom:6px; font-weight:600;
  }

  .form-header p {
    color:var(--ink-soft); font-size:14px; font-weight:300;
  }

  .alert {
    padding:12px 16px; border-radius:12px; font-size:13.5px;
    margin-bottom:20px; display:flex; align-items:center; gap:8px;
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
    color:#ccc; margin:20px 0 14px; padding-bottom:8px; border-bottom:1px solid var(--border);
  }

  .row {
    display:flex; gap:14px;
  }

  .row .form-group {
    flex:1; min-width:0;
  }

  .form-group {
    margin-bottom:16px;
  }

  .form-group label {
    display:block; font-size:11.5px; font-weight:600; letter-spacing:.06em;
    text-transform:uppercase; color:var(--ink-soft); margin-bottom:7px;
  }

  .form-group input,
  .form-group select {
    width:100%; padding:11px 14px;
    border:1.5px solid var(--border); border-radius:10px;
    font-family:'DM Sans',sans-serif; font-size:14.5px;
    color:var(--ink); background:var(--cream); outline:none;
    transition:all .2s ease;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color:var(--gold); background:var(--white);
    box-shadow:0 0 0 3px rgba(201,168,76,.1);
  }

  .form-group input::placeholder {
    color:#bbb;
  }

  .hint {
    font-size:11px; color:#aaa; margin-top:4px;
  }

  .btn-submit {
    width:100%; padding:13px;
    background:linear-gradient(135deg, var(--ink), #2d2d52);
    color:var(--white); border:none; border-radius:10px;
    font-family:'DM Sans',sans-serif; font-size:15px; font-weight:600;
    cursor:pointer; letter-spacing:.02em;
    transition:all .2s ease; margin-top:8px;
    position:relative; overflow:hidden;
  }

  .btn-submit::after {
    content:''; position:absolute; inset:0;
    background:linear-gradient(135deg, rgba(201,168,76,.15), transparent);
    opacity:0; transition:opacity .2s;
  }

  .btn-submit:hover {
    transform:translateY(-2px); box-shadow:0 6px 20px rgba(26,26,46,.18);
  }

  .btn-submit:hover::after {
    opacity:1;
  }

  .btn-submit:active {
    transform:translateY(0);
  }

  .form-footer {
    text-align:center; margin-top:18px; font-size:13.5px;
    color:var(--ink-soft);
  }

  .form-footer a {
    color:var(--gold); font-weight:600; text-decoration:none;
  }

  .form-footer a:hover {
    text-decoration:underline;
  }

  @media(max-width:700px) {
    .panel-left { display:none; }
    .panel-right { padding:32px 22px; }
    .card { border-radius:16px; }
    .form-header h2 { font-size:24px; }
    .row { flex-direction:column; gap:0; }
  }
</style>
</head>
<body>

<div class="card">
  <div class="panel-left">
    <div class="brand">
      <div class="brand-badge">📚 Student Portal</div>
      <h1>Create your <em>student</em> account.</h1>
      <p>Register to access the school&apos;s student management portal and view your academic records.</p>
      <div class="steps">
        <div class="step">
          <div class="step-num">1</div>
          <div class="step-text">Enter your student number assigned by the school</div>
        </div>
        <div class="step">
          <div class="step-num">2</div>
          <div class="step-text">Fill in your personal details</div>
        </div>
        <div class="step">
          <div class="step-num">3</div>
          <div class="step-text">Complete your registration</div>
        </div>
      </div>
    </div>
    <div class="panel-left-footer">
      <p>Already registered? <a href="login.php">Sign in →</a></p>
    </div>
  </div>

  <div class="panel-right">
    <div class="form-header">
      <h2>Create Account</h2>
      <p>Fill in your student information</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success">
        ✓ <?= htmlspecialchars($success) ?> <a href="login.php" style="color:var(--success); font-weight:600;">Sign in now →</a>
      </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">
      <div class="section-label">Student Info</div>

      <div class="form-group">
        <label for="student_number">Student Number *</label>
        <input type="text" id="student_number" name="student_number"
               placeholder="e.g. 2024-001"
               value="<?= htmlspecialchars($_POST['student_number'] ?? '') ?>"
               required autofocus>
        <div class="hint">Use the student number issued by your school</div>
      </div>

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
               placeholder="you@example.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required>
      </div>

      <div class="section-label">Academic Information</div>

      <div class="row">
        <div class="form-group">
          <label for="course">Course / Program</label>
          <select id="course" name="course">
            <option value="">-- Select Course --</option>
            <option value="BSIT" <?= ($_POST['course'] ?? '') === 'BSIT' ? 'selected' : '' ?>>🖥️ BSIT</option>
            <option value="BSMB" <?= ($_POST['course'] ?? '') === 'BSMB' ? 'selected' : '' ?>>💼 BSMB</option>
            <option value="BSTLE" <?= ($_POST['course'] ?? '') === 'BSTLE' ? 'selected' : '' ?>>📚 BSTLE</option>
            <option value="BSHE" <?= ($_POST['course'] ?? '') === 'BSHE' ? 'selected' : '' ?>>⚕️ BSHE</option>
          </select>
        </div>
        <div class="form-group">
          <label for="year_level">Year Level</label>
          <select id="year_level" name="year_level">
            <option value="">-- Select Year --</option>
            <option value="1st Year" <?= ($_POST['year_level'] ?? '') === '1st Year' ? 'selected' : '' ?>>1st Year</option>
            <option value="2nd Year" <?= ($_POST['year_level'] ?? '') === '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
            <option value="3rd Year" <?= ($_POST['year_level'] ?? '') === '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
            <option value="4th Year" <?= ($_POST['year_level'] ?? '') === '4th Year' ? 'selected' : '' ?>>4th Year</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="section">Section</label>
        <input type="text" id="section" name="section"
               placeholder="e.g. A, B, C or Section 1"
               value="<?= htmlspecialchars($_POST['section'] ?? '') ?>">
        <div class="hint">Your class section or group</div>
      </div>

      <button type="submit" class="btn-submit">Create Account →</button>
    </form>
    <?php endif; ?>

    <div class="form-footer">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>
</div>

</body>
</html>

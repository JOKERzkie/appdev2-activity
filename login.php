<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_number = trim($_POST['student_number']);

    if (empty($student_number)) {
        $error = 'Please enter your student number.';
    } else {

        // FIX: use students table (NOT users)
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_number = ?");
        $stmt->execute([$student_number]);
        $student = $stmt->fetch();

        if ($student) {

            // create session
            $_SESSION['user_id']        = $student['id'];
            $_SESSION['student_number'] = $student['student_number'];
            $_SESSION['Fname']          = $student['fname'];
            $_SESSION['Lname']          = $student['lname'];

            header("Location: index.php");
            exit;

        } else {
            $error = 'Student number not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — School Portal</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --ink:#1a1a2e; --ink-soft:#4a4a6a; --gold:#c9a84c; --gold-light:#f0d58c;
    --cream:#faf8f2; --white:#fff; --border:#e5e0d0;
    --error:#c0392b; --shadow:0 8px 40px rgba(26,26,46,.13);
  }
  body {
    font-family:'DM Sans',sans-serif; background:var(--cream);
    min-height:100vh; display:flex; align-items:center; justify-content:center;
    position:relative; overflow:hidden;
  }
  body::before {
    content:''; position:fixed; top:-120px; right:-120px; width:500px; height:500px;
    background:radial-gradient(circle,rgba(201,168,76,.15) 0%,transparent 70%); pointer-events:none;
  }
  body::after {
    content:''; position:fixed; bottom:-100px; left:-100px; width:400px; height:400px;
    background:radial-gradient(circle,rgba(26,26,46,.06) 0%,transparent 70%); pointer-events:none;
  }
  .card {
    display:flex; width:880px; max-width:96vw; min-height:540px;
    background:var(--white); border-radius:24px; box-shadow:var(--shadow); overflow:hidden;
    animation:fadeUp .55s ease both;
  }
  @keyframes fadeUp { from{opacity:0;transform:translateY(26px)} to{opacity:1;transform:translateY(0)} }

  /* Left panel */
  .panel-left {
    flex:1; background:var(--ink); padding:52px 44px;
    display:flex; flex-direction:column; justify-content:space-between;
    position:relative; overflow:hidden;
  }
  .panel-left::before {
    content:''; position:absolute; top:-60px; right:-60px; width:260px; height:260px;
    border:1px solid rgba(201,168,76,.2); border-radius:50%;
  }
  .panel-left::after {
    content:''; position:absolute; bottom:40px; left:-80px; width:200px; height:200px;
    border:1px solid rgba(201,168,76,.1); border-radius:50%;
  }
  .brand { position:relative; z-index:1; }
  .brand-badge {
    display:inline-block; background:rgba(201,168,76,.12); border:1px solid rgba(201,168,76,.28);
    color:var(--gold-light); font-size:11px; font-weight:600; letter-spacing:.15em;
    text-transform:uppercase; padding:6px 14px; border-radius:20px; margin-bottom:26px;
  }
  .brand h1 {
    font-family:'DM Serif Display',serif; color:var(--white);
    font-size:34px; line-height:1.25; margin-bottom:14px;
  }
  .brand h1 em { color:var(--gold); font-style:italic; }
  .brand p { color:rgba(255,255,255,.45); font-size:13.5px; line-height:1.75; font-weight:300; }

  .info-cards { margin-top:28px; display:flex; flex-direction:column; gap:10px; }
  .info-card {
    background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.08);
    border-radius:10px; padding:12px 16px;
    display:flex; align-items:center; gap:12px;
  }
  .info-card-icon { font-size:18px; }
  .info-card-text { font-size:12.5px; color:rgba(255,255,255,.5); line-height:1.5; }
  .info-card-text strong { color:rgba(255,255,255,.8); display:block; font-size:13px; }

  .panel-left-footer { position:relative; z-index:1; }
  .panel-left-footer p { color:rgba(255,255,255,.35); font-size:12.5px; }
  .panel-left-footer a { color:var(--gold); text-decoration:none; font-weight:500; }
  .panel-left-footer a:hover { text-decoration:underline; }

  /* Right panel */
  .panel-right {
    flex:1; padding:52px 44px;
    display:flex; flex-direction:column; justify-content:center;
  }
  .form-header { margin-bottom:32px; }
  .form-header h2 { font-family:'DM Serif Display',serif; font-size:27px; color:var(--ink); margin-bottom:6px; }
  .form-header p { color:var(--ink-soft); font-size:13.5px; font-weight:300; }

  .error-box {
    background:#fdf0ee; border:1px solid #f5c6c0; color:var(--error);
    padding:11px 15px; border-radius:10px; font-size:13.5px;
    margin-bottom:22px; display:flex; align-items:center; gap:8px;
  }
  .form-group { margin-bottom:18px; }
  .form-group label {
    display:block; font-size:12px; font-weight:600; letter-spacing:.06em;
    text-transform:uppercase; color:var(--ink-soft); margin-bottom:7px;
  }
  .input-wrap { position:relative; }
  .input-wrap .icon {
    position:absolute; left:13px; top:50%; transform:translateY(-50%);
    font-size:15px; pointer-events:none; color:#bbb;
  }
  .input-wrap input {
    width:100%; padding:12px 15px 12px 38px;
    border:1.5px solid var(--border); border-radius:10px;
    font-family:'DM Sans',sans-serif; font-size:15px; font-weight:500;
    color:var(--ink); background:var(--cream); outline:none;
    transition:border-color .2s, box-shadow .2s, background .2s;
    letter-spacing:.04em;
  }
  .input-wrap input:focus {
    border-color:var(--gold); background:var(--white);
    box-shadow:0 0 0 3px rgba(201,168,76,.1);
  }
  .input-wrap input::placeholder { color:#bbb; font-weight:400; letter-spacing:0; }
  .btn-submit {
    width:100%; padding:13px; background:var(--ink); color:var(--white); border:none;
    border-radius:10px; font-family:'DM Sans',sans-serif; font-size:15px; font-weight:600;
    cursor:pointer; letter-spacing:.02em;
    transition:background .2s, transform .15s, box-shadow .2s;
    margin-top:6px; position:relative; overflow:hidden;
  }
  .btn-submit::after {
    content:''; position:absolute; inset:0;
    background:linear-gradient(135deg,rgba(201,168,76,.15),transparent); opacity:0; transition:opacity .2s;
  }
  .btn-submit:hover { background:#2d2d52; box-shadow:0 4px 18px rgba(26,26,46,.18); transform:translateY(-1px); }
  .btn-submit:hover::after { opacity:1; }
  .btn-submit:active { transform:translateY(0); }
  .form-footer { text-align:center; margin-top:22px; font-size:13.5px; color:var(--ink-soft); }
  .form-footer a { color:var(--gold); font-weight:600; text-decoration:none; }
  .form-footer a:hover { text-decoration:underline; }

  @media(max-width:640px) {
    .panel-left { display:none; }
    .panel-right { padding:36px 24px; }
    .card { min-height:auto; border-radius:16px; }
  }
</style>
</head>
<body>
<div class="card">
  <!-- Left -->
  <div class="panel-left">
    <div class="brand">
      <div class="brand-badge">Student Portal</div>
      <h1>Welcome to your <em>student</em> portal.</h1>
      <p>Sign in with your student number to access and manage your academic records.</p>
      <div class="info-cards">
        <div class="info-card">
          <div class="info-card-icon">🎓</div>
          <div class="info-card-text">
            <strong>Students</strong>
            View your profile and course enrollment
          </div>
        </div>
        <div class="info-card">
          <div class="info-card-icon">🛡️</div>
          <div class="info-card-text">
            <strong>Administrators</strong>
            Full CRUD access to student records
          </div>
        </div>
      </div>
    </div>
    <div class="panel-left-footer">
      <p>New student? <a href="register.php">Register your account →</a></p>
    </div>
  </div>

  <!-- Right -->
  <div class="panel-right">
    <div class="form-header">
      <h2>Sign in</h2>
      <p>Use your student number and password</p>
    </div>

    <?php if ($error): ?>
      <div class="error-box">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label for="student_number">Student Number</label>
        <div class="input-wrap">
          <span class="icon">🪪</span>
          <input type="text" id="student_number" name="student_number"
                 placeholder="e.g. 2024-00001"
                 value="<?= htmlspecialchars($_POST['student_number'] ?? '') ?>"
                 required autofocus autocomplete="username">
        </div>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrap">
          <span class="icon">🔒</span>
          <input type="password" id="password" name="password"
                 placeholder="Enter your password"
                 required autocomplete="current-password">
        </div>
      </div>
      <button type="submit" class="btn-submit">Sign In →</button>
    </form>

    <div class="form-footer">
      New student? <a href="register.php">Create an account</a>
      <br><br>
      <small style="color:var(--ink-soft); font-weight:400;">Admin? <a href="admin-login.php">Login here</a></small>
    </div>
  </div>
</div>
</body>
</html>

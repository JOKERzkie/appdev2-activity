<?php
session_start();
require 'db.php';
require 'auth.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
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
    $course = trim($_POST['course']);
    $year_level = trim($_POST['year_level'] ?? '');

    if (empty($student_number) || empty($fname) || empty($lname) || empty($email) || empty($course)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $check = $pdo->prepare("SELECT id FROM students WHERE (student_number = ? OR email = ?) AND id != ?");
        $check->execute([$student_number, $email, $id]);
        if ($check->fetch()) {
            $error = 'Another student already uses that student number or email.';
        } else {
            $pdo->prepare("UPDATE students SET student_number=?, fname=?, lname=?, email=?, course=?, year_level=? WHERE id=?")
                ->execute([$student_number, $fname, $lname, $email, $course, $year_level, $id]);
            $success = 'Student information updated successfully!';
            // Refresh student data
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
            $stmt->execute([$id]);
            $student = $stmt->fetch();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Student — School Portal</title>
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
    margin-bottom:28px; display:flex; align-items:flex-start;
    justify-content:space-between; gap:20px;
  }

  .form-header-left h1 {
    font-family:'DM Serif Display',serif; font-size:30px;
    color:var(--ink); margin-bottom:8px; font-weight:600;
  }

  .form-header-left p {
    color:var(--ink-soft); font-size:14px; font-weight:300;
  }

  .student-badge {
    display:inline-block; background:linear-gradient(135deg, rgba(201,168,76,.2), rgba(201,168,76,.1));
    border:1.5px solid rgba(201,168,76,.3); color:var(--gold);
    font-family:monospace; font-size:13px; font-weight:700;
    padding:8px 16px; border-radius:12px; white-space:nowrap;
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

  .btn-secondary {
    background:transparent; color:var(--ink-soft);
    border:1.5px solid var(--border); flex-basis:150px;
  }

  .btn-secondary:hover {
    border-color:var(--ink-soft); color:var(--ink);
    background:rgba(0,0,0,.02);
  }

  .btn-danger {
    background:rgba(192,57,43,.1); color:#c0392b;
    border:1.5px solid rgba(192,57,43,.2); flex-basis:auto;
  }

  .btn-danger:hover {
    background:rgba(192,57,43,.15); border-color:rgba(192,57,43,.4);
  }

  @media(max-width:700px) {
    nav { padding:0 16px; }
    main { padding:0 16px; margin-top:32px; }
    .form-card { padding:28px; }
    .form-header { flex-direction:column; }
    .form-header-left h1 { font-size:24px; }
    .row { flex-direction:column; gap:0; }
    .form-actions { flex-direction:column; }
    .btn-secondary, .btn-danger { flex-basis:auto; }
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
      <div class="form-header-left">
        <h1>✎ Edit Student</h1>
        <p>Update student information</p>
      </div>
      <div class="student-badge">#<?= (int)$id ?></div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success">✓ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="section-label">Student Identity</div>

      <div class="form-group">
        <label for="student_number">Student Number *</label>
        <input type="text" id="student_number" name="student_number"
               value="<?= htmlspecialchars($student['student_number']) ?>"
               required autofocus>
      </div>

      <div class="section-label">Personal Information</div>

      <div class="row">
        <div class="form-group">
          <label for="fname">First Name *</label>
          <input type="text" id="fname" name="fname"
                 value="<?= htmlspecialchars($student['fname']) ?>"
                 required>
        </div>
        <div class="form-group">
          <label for="lname">Last Name *</label>
          <input type="text" id="lname" name="lname"
                 value="<?= htmlspecialchars($student['lname']) ?>"
                 required>
        </div>
      </div>

      <div class="form-group">
        <label for="email">Email Address *</label>
        <input type="email" id="email" name="email"
               value="<?= htmlspecialchars($student['email']) ?>"
               required>
      </div>

      <div class="section-label">Academic Information</div>

      <div class="form-group">
        <label for="course">Course / Program *</label>
        <select id="course" name="course" required>
          <option value="">-- Select Course --</option>
          <option value="BSIT" <?= $student['course'] === 'BSIT' ? 'selected' : '' ?>>🖥️ BSIT</option>
          <option value="BSMB" <?= $student['course'] === 'BSMB' ? 'selected' : '' ?>>💼 BSMB</option>
          <option value="BSTLE" <?= $student['course'] === 'BSTLE' ? 'selected' : '' ?>>📚 BSTLE</option>
          <option value="BSHE" <?= $student['course'] === 'BSHE' ? 'selected' : '' ?>>⚕️ BSHE</option>
        </select>
      </div>

      <div class="form-group">
        <label for="year_level">Year Level</label>
        <select id="year_level" name="year_level">
          <option value="">-- Select Year Level --</option>
          <option value="1st Year" <?= ($student['year_level'] ?? '') === '1st Year' ? 'selected' : '' ?>>1st Year</option>
          <option value="2nd Year" <?= ($student['year_level'] ?? '') === '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
          <option value="3rd Year" <?= ($student['year_level'] ?? '') === '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
          <option value="4th Year" <?= ($student['year_level'] ?? '') === '4th Year' ? 'selected' : '' ?>>4th Year</option>
        </select>
      </div>

      <div class="form-actions">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <a href="delete.php?id=<?= (int)$id ?>" class="btn btn-danger"
           onclick="return confirm('Delete this student? This cannot be undone.')">🗑 Delete</a>
        <button type="submit" class="btn btn-primary">✓ Save Changes</button>
      </div>
    </form>
  </div>
</main>

</body>
</html>

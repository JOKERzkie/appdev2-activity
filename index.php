<?php
session_start();
require 'db.php';
require 'auth.php';
requireLogin();

$search = trim($_GET['search'] ?? '');
$course_filter = trim($_GET['course'] ?? '');
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Build the query based on filters
$query = "SELECT * FROM students WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (student_number LIKE ? OR fname LIKE ? OR lname LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like, $like]);
}

if ($course_filter) {
    $query .= " AND course = ?";
    $params[] = $course_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Get all courses for filter
$courses_stmt = $pdo->query("SELECT DISTINCT course FROM students ORDER BY course");
$all_courses = $courses_stmt->fetchAll(PDO::FETCH_COLUMN);

$deleted = $_GET['deleted'] ?? '';
$errMsg = $_GET['error'] ?? '';

// Define course colors for UI
$course_colors = [
    'BSIT' => ['bg' => '#f3e8ff', 'text' => '#7c3aed', 'label' => 'IT'],
    'BSMB' => ['bg' => '#e0f2fe', 'text' => '#0284c7', 'label' => 'Business'],
    'BSTLE' => ['bg' => '#f0fdf4', 'text' => '#16a34a', 'label' => 'Education'],
    'BSHE' => ['bg' => '#fef2f2', 'text' => '#dc2626', 'label' => 'Health']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Records <?php echo $is_admin ? '— Admin Dashboard' : ''; ?> — School Portal</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
  :root {
    --ink:#1a1a2e; --ink-soft:#4a4a6a; --gold:#c9a84c; --gold-light:#f0d58c;
    --cream:#faf8f2; --white:#fff; --border:#e5e0d0;
    --error:#c0392b; --success:#1a6644; --shadow:0 4px 24px rgba(26,26,46,.09);
    --purple:#7c3aed; --blue:#0284c7; --green:#16a34a; --red:#dc2626;
  }
  
  body {
    font-family:'DM Sans',sans-serif; background:linear-gradient(135deg, var(--cream) 0%, #f5f0e5 100%);
    min-height:100vh; color:var(--ink);
  }

  /* Navigation */
  nav {
    background:linear-gradient(135deg, var(--ink) 0%, #2d2d52 100%);
    padding:0 32px;
    display:flex; align-items:center; justify-content:space-between;
    height:70px; position:sticky; top:0; z-index:100;
    box-shadow:0 4px 24px rgba(26,26,46,.22);
    border-bottom:2px solid rgba(201,168,76,.15);
  }

  .nav-brand {
    font-family:'DM Serif Display',serif; color:var(--white);
    font-size:22px; text-decoration:none; display:flex; align-items:center; gap:12px;
    font-weight:600;
  }

  .nav-badge {
    font-family:'DM Sans',sans-serif; font-size:10px; font-weight:700;
    letter-spacing:.1em; text-transform:uppercase; padding:5px 12px; border-radius:12px;
    display:inline-block;
  }

  .badge-admin {
    background:linear-gradient(135deg, rgba(201,168,76,.2), rgba(201,168,76,.1));
    border:1.5px solid rgba(201,168,76,.4);
    color:var(--gold-light);
  }

  .badge-user {
    background:rgba(150,150,200,.15);
    border:1.5px solid rgba(150,150,200,.3);
    color:#b0b8d8;
  }

  .nav-right {
    display:flex; align-items:center; gap:20px;
  }

  .nav-user {
    color:rgba(255,255,255,.65); font-size:13px;
    text-align:right;
  }

  .nav-user strong {
    color:var(--gold-light); display:block; font-size:13.5px;
  }

  .nav-snum {
    font-size:11px; color:rgba(255,255,255,.35); font-family:monospace;
  }

  .btn-logout {
    color:rgba(255,255,255,.65); text-decoration:none; font-size:13px;
    padding:8px 16px; border:1.5px solid rgba(255,255,255,.15); border-radius:10px;
    transition:all .25s ease; font-weight:500; cursor:pointer;
  }

  .btn-logout:hover {
    color:var(--white); border-color:rgba(255,255,255,.3);
    background:rgba(255,255,255,.08);
  }

  /* Main Content */
  main {
    max-width:1320px; margin:0 auto; padding:40px 22px;
  }

  .page-header {
    margin-bottom:36px;
    animation:fadeInDown .5s ease both;
  }

  @keyframes fadeInDown {
    from { opacity:0; transform:translateY(-20px); }
    to { opacity:1; transform:translateY(0); }
  }

  .page-header h1 {
    font-family:'DM Serif Display',serif; font-size:36px; color:var(--ink);
    margin-bottom:6px; font-weight:600;
  }

  .page-header p {
    color:var(--ink-soft); font-size:15px; font-weight:300;
  }

  /* Filter & Search Section */
  .controls-section {
    background:var(--white); border-radius:16px; padding:24px;
    margin-bottom:28px; box-shadow:var(--shadow); border:1px solid var(--border);
    animation:fadeInUp .5s ease both;
  }

  @keyframes fadeInUp {
    from { opacity:0; transform:translateY(20px); }
    to { opacity:1; transform:translateY(0); }
  }

  .controls-header {
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:16px; margin-bottom:18px;
  }

  .controls-title {
    font-size:14px; font-weight:600; color:var(--ink-soft);
    text-transform:uppercase; letter-spacing:.06em;
  }

  .controls-row {
    display:flex; gap:12px; flex-wrap:wrap; align-items:center;
  }

  .search-wrap {
    position:relative; flex:1; min-width:280px;
  }

  .search-wrap input {
    width:100%; padding:11px 16px 11px 40px;
    border:1.5px solid var(--border); border-radius:12px;
    font-family:'DM Sans',sans-serif; font-size:14px;
    color:var(--ink); background:var(--cream);
    outline:none; transition:all .25s ease;
  }

  .search-wrap input:focus {
    border-color:var(--gold); background:var(--white);
    box-shadow:0 0 0 4px rgba(201,168,76,.12);
  }

  .search-wrap::before {
    content:'🔍'; position:absolute; left:12px; top:50%;
    transform:translateY(-50%); font-size:14px; pointer-events:none;
  }

  .course-filter {
    display:flex; gap:8px; flex-wrap:wrap; align-items:center;
  }

  .filter-label {
    font-size:12px; font-weight:600; color:var(--ink-soft);
    text-transform:uppercase; letter-spacing:.05em;
  }

  .course-btn {
    padding:8px 16px; border:1.5px solid var(--border);
    border-radius:12px; background:var(--white);
    font-size:12.5px; font-weight:600; color:var(--ink);
    cursor:pointer; transition:all .25s ease;
    text-decoration:none; display:inline-block;
  }

  .course-btn:hover {
    border-color:var(--gold); color:var(--gold);
  }

  .course-btn.active {
    background:var(--gold); color:var(--white); border-color:var(--gold);
  }

  .btn-group {
    display:flex; gap:8px;
  }

  .btn {
    padding:10px 18px; border-radius:12px; font-family:'DM Sans',sans-serif;
    font-size:13.5px; font-weight:600; cursor:pointer;
    text-decoration:none; display:inline-flex; align-items:center;
    gap:6px; border:none; transition:all .25s ease;
  }

  .btn-primary {
    background:linear-gradient(135deg, var(--ink), #2d2d52);
    color:var(--white); border:1px solid rgba(201,168,76,.2);
  }

  .btn-primary:hover {
    transform:translateY(-2px); box-shadow:0 6px 20px rgba(26,26,46,.18);
  }

  .btn-secondary {
    background:var(--white); color:var(--ink-soft);
    border:1.5px solid var(--border);
  }

  .btn-secondary:hover {
    border-color:var(--ink-soft); color:var(--ink);
  }

  .clear-filters {
    font-size:12px; color:var(--gold); text-decoration:none;
    font-weight:600; cursor:pointer;
  }

  .clear-filters:hover {
    text-decoration:underline;
  }

  /* Alert Messages */
  .alert {
    padding:14px 18px; border-radius:12px; font-size:13.5px;
    margin-bottom:20px; display:flex; align-items:center; gap:10px;
    animation:slideDown .4s ease both;
  }

  @keyframes slideDown {
    from { opacity:0; transform:translateY(-12px); }
    to { opacity:1; transform:translateY(0); }
  }

  .alert-success {
    background:#edfaf3; border:1.5px solid #a8dfc3; color:var(--success);
  }

  .alert-error {
    background:#fdf0ee; border:1.5px solid #f5c6c0; color:var(--error);
  }

  /* Statistics */
  .stats-row {
    display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));
    gap:14px; margin-bottom:24px;
  }

  .stat-card {
    background:var(--white); padding:16px; border-radius:12px;
    border:1px solid var(--border); box-shadow:0 2px 8px rgba(0,0,0,.03);
    text-align:center;
  }

  .stat-value {
    font-family:'DM Serif Display',serif; font-size:26px;
    color:var(--gold); font-weight:600; margin-bottom:4px;
  }

  .stat-label {
    font-size:12px; color:var(--ink-soft); text-transform:uppercase;
    letter-spacing:.06em; font-weight:600;
  }

  /* Table */
  .table-wrap {
    background:var(--white); border-radius:16px;
    box-shadow:var(--shadow); overflow:hidden;
    border:1px solid var(--border); animation:fadeInUp .6s ease both;
  }

  table {
    width:100%; border-collapse:collapse;
  }

  thead {
    background:linear-gradient(135deg, #f9f7f3 0%, #f5f2ea 100%);
    border-bottom:2px solid var(--border);
  }

  th {
    padding:16px; text-align:left;
    font-size:11px; font-weight:700; letter-spacing:.08em;
    text-transform:uppercase; color:var(--ink-soft);
  }

  td {
    padding:16px; font-size:13.5px; color:var(--ink);
    border-bottom:1px solid #f0ece2; vertical-align:middle;
  }

  tr:last-child td {
    border-bottom:none;
  }

  tbody tr {
    transition:background .25s ease;
  }

  tbody tr:hover {
    background:#faf7ef;
  }

  .td-snum {
    font-family:monospace; font-size:13px; color:var(--ink-soft);
    font-weight:700;
  }

  .td-name {
    font-weight:600;
  }

  .course-badge {
    display:inline-block; padding:6px 12px; border-radius:10px;
    font-size:11px; font-weight:700; text-transform:uppercase;
    letter-spacing:.05em;
  }

  .course-badge.bsit {
    background:#f3e8ff; color:var(--purple);
  }

  .course-badge.bsmb {
    background:#e0f2fe; color:var(--blue);
  }

  .course-badge.bstle {
    background:#f0fdf4; color:var(--green);
  }

  .course-badge.bshe {
    background:#fef2f2; color:var(--red);
  }

  .td-actions {
    display:flex; gap:8px;
  }

  .btn-edit, .btn-delete {
    padding:7px 14px; font-size:12px; border-radius:8px;
    border:none; cursor:pointer; transition:all .2s ease;
    text-decoration:none; display:inline-flex; align-items:center; gap:4px;
    font-weight:600;
  }

  .btn-edit {
    background:#f0f4ff; color:#3a5dd9; border:1px solid #d4deff;
  }

  .btn-edit:hover {
    background:#dde5ff; transform:translateY(-1px);
  }

  .btn-delete {
    background:#fef0ee; color:var(--error); border:1px solid #fbd0cc;
  }

  .btn-delete:hover {
    background:#fdddd9; transform:translateY(-1px);
  }

  /* Empty State */
  .empty-state {
    text-align:center; padding:64px 20px;
    color:var(--ink-soft);
  }

  .empty-icon {
    font-size:56px; margin-bottom:16px; opacity:.6;
  }

  .empty-state p {
    font-size:16px; margin-bottom:6px;
  }

  .empty-state small {
    font-size:13px; color:#aaa;
  }

  /* Responsive */
  @media(max-width:900px) {
    .nav-right { gap:12px; }
    .nav-user, .nav-snum { display:none; }
    main { padding:24px 14px; }
    .page-header h1 { font-size:28px; }
    .controls-row { flex-direction:column; }
    .search-wrap { min-width:100%; }
    table { font-size:12px; }
    th, td { padding:12px; }
    th:nth-child(3), td:nth-child(3),
    th:nth-child(5), td:nth-child(5) { display:none; }
    .btn-edit { padding:6px 10px; font-size:11px; }
    .btn-delete { padding:6px 10px; font-size:11px; }
  }

  @media(max-width:600px) {
    nav { padding:0 16px; }
    .page-header h1 { font-size:24px; }
    .controls-section { padding:16px; }
    .search-wrap { min-width:100%; }
    .course-filter { display:none; }
  }
</style>
</head>
<body>

<nav>
  <a href="index.php" class="nav-brand">
    🎓 School Portal
    <span class="nav-badge <?= $is_admin ? 'badge-admin' : 'badge-user' ?>">
      <?= $is_admin ? '⚙️ Admin' : '👤 Student' ?>
    </span>
  </a>
  <div class="nav-right">
    <div>
      <div class="nav-user">
        Welcome, <strong><?= htmlspecialchars($_SESSION['Fname']) ?></strong>
      </div>
      <div class="nav-snum"><?= htmlspecialchars($_SESSION['student_number']) ?></div>
    </div>
    <a href="logout.php" class="btn-logout">Sign Out</a>
  </div>
</nav>

<main>
  <div class="page-header">
    <h1>📊 Student Records</h1>
    <p>
      Manage and search student information
      <?= $search ? " • Showing <strong>" . count($students) . "</strong> result" . (count($students) != 1 ? 's' : '') : '' ?>
      <?= $course_filter ? " • Course: <strong>" . htmlspecialchars($course_filter) . "</strong>" : '' ?>
    </p>
  </div>

  <?php if ($deleted): ?>
    <div class="alert alert-success">
      ✓ Student record deleted successfully.
    </div>
  <?php endif; ?>

  <?php if ($errMsg === 'unauthorized'): ?>
    <div class="alert alert-error">
      ⚠ You don&apos;t have permission to perform that action.
    </div>
  <?php endif; ?>

  <div class="controls-section">
    <div class="controls-header">
      <div class="controls-title">🔍 Search & Filter</div>
      <?php if ($search || $course_filter): ?>
        <a href="index.php" class="clear-filters">✕ Clear Filters</a>
      <?php endif; ?>
    </div>

    <form method="GET" style="display:contents;">
      <div class="controls-row">
        <div class="search-wrap">
          <input type="text" name="search" placeholder="Search by name, student number, email..."
                 value="<?= htmlspecialchars($search) ?>" id="searchInput">
        </div>

        <div class="course-filter">
          <span class="filter-label">Course:</span>
          <button type="button" class="course-btn <?= !$course_filter ? 'active' : '' ?>"
                  onclick="setFilter('', '')">All</button>
          <button type="button" class="course-btn <?= $course_filter === 'BSIT' ? 'active' : '' ?>"
                  onclick="setFilter('BSIT', '<?= htmlspecialchars($search) ?>')">🖥️ BSIT</button>
          <button type="button" class="course-btn <?= $course_filter === 'BSMB' ? 'active' : '' ?>"
                  onclick="setFilter('BSMB', '<?= htmlspecialchars($search) ?>')">💼 BSMB</button>
          <button type="button" class="course-btn <?= $course_filter === 'BSTLE' ? 'active' : '' ?>"
                  onclick="setFilter('BSTLE', '<?= htmlspecialchars($search) ?>')">📚 BSTLE</button>
          <button type="button" class="course-btn <?= $course_filter === 'BSHE' ? 'active' : '' ?>"
                  onclick="setFilter('BSHE', '<?= htmlspecialchars($search) ?>')">⚕️ BSHE</button>
        </div>

        <div class="btn-group">
          <button type="submit" class="btn btn-primary">🔎 Search</button>
          <?php if ($is_admin): ?>
            <a href="create.php" class="btn btn-primary">➕ Add Student</a>
          <?php endif; ?>
        </div>
      </div>
      <input type="hidden" name="course" id="courseInput" value="<?= htmlspecialchars($course_filter) ?>">
    </form>
  </div>

  <!-- Statistics -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="stat-value"><?= count($students) ?></div>
      <div class="stat-label">Students <?= $course_filter ? 'in ' . htmlspecialchars($course_filter) : '' ?></div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= count(array_unique(array_column($students, 'course'))) ?></div>
      <div class="stat-label">Courses</div>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student No.</th>
          <th>Name</th>
          <th>Email</th>
          <th>Course</th>
          <th>Enrolled</th>
          <?php if ($is_admin): ?><th>Actions</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="<?= $is_admin ? 6 : 5 ?>">
            <div class="empty-state">
              <div class="empty-icon">📭</div>
              <p>No students found.</p>
              <small>
                <?= $search || $course_filter
                  ? 'Try a different keyword or filter.'
                  : ($is_admin ? 'Click "Add Student" to add the first record.' : 'No records available yet.') ?>
              </small>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($students as $s): 
            $course_key = strtolower($s['course']);
            $badge_class = in_array($course_key, ['bsit', 'bsmb', 'bstle', 'bshe']) ? $course_key : '';
          ?>
          <tr>
            <td class="td-snum"><?= htmlspecialchars($s['student_number']) ?></td>
            <td class="td-name"><?= htmlspecialchars($s['fname'] . ' ' . $s['lname']) ?></td>
            <td><?= htmlspecialchars($s['email']) ?></td>
            <td>
              <span class="course-badge <?= $badge_class ?>">
                <?= htmlspecialchars($s['course']) ?>
              </span>
            </td>
            <td style="color:#aaa; font-size:12px;">
              <?= date('M d, Y', strtotime($s['created_at'])) ?>
            </td>
            <?php if ($is_admin): ?>
            <td>
              <div class="td-actions">
                <a href="edit.php?id=<?= (int)$s['id'] ?>" class="btn-edit">✎ Edit</a>
                <a href="delete.php?id=<?= (int)$s['id'] ?>" class="btn-delete"
                   onclick="return confirm('Delete <?= htmlspecialchars(addslashes($s['fname'].' '.$s['lname'])) ?>? This cannot be undone.');">
                   🗑 Delete
                </a>
              </div>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
function setFilter(course, search) {
  const url = new URL(window.location);
  if (course) {
    url.searchParams.set('course', course);
  } else {
    url.searchParams.delete('course');
  }
  if (search) {
    url.searchParams.set('search', search);
  } else {
    url.searchParams.delete('search');
  }
  window.location.href = url.toString();
}

document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
  if (e.key === 'Enter') {
    document.querySelector('form').submit();
  }
});
</script>

</body>
</html>

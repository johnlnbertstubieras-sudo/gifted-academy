<?php
session_start();
// NOTE: no-database placeholder phase, matching student_login.php /
// student_register.php — this page only reads $_SESSION values (with
// fallback defaults below), so it doesn't need $pdo yet.
// TODO once your database is ready: bring this back and use $pdo for
// the real queries described further down.
// require __DIR__ . '/includes/config.php';

$pageTitle = 'Student Dashboard';

/*
 * ---------------------------------------------------------------------
 * AUTH GUARD
 * ---------------------------------------------------------------------
 * student_login.php sets $_SESSION['student_id'] (and the other
 * placeholder fields below) on successful login, so this guard now
 * actually blocks direct access to the dashboard.
 */
if (empty($_SESSION['student_id'])) {
    header('Location: student_login.php');
    exit;
}

// ---------------------------------------------------------------------
// ACCOUNT STATUS CHECK (inlined here instead of a separate include, so
// a missing/misplaced file can never break this page again)
// ---------------------------------------------------------------------
$enrollmentStatus = $_SESSION['enrollment_status'] ?? 'Enrolled';

if ($enrollmentStatus === 'Inactive') {
    $siteName = defined('SITE_NAME') ? SITE_NAME : 'The Gifted Academy';
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account On Hold · <?php echo htmlspecialchars($siteName); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root{ --brand-blue:#114BB8; --brand-blue-dark:#0B3A91; --brand-yellow:#FFCB2E; }
  *{box-sizing:border-box;}
  body{
    margin:0;font-family:'Inter',sans-serif;background:#F4F6FB;
    min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;
  }
  .hold-card{
    max-width:460px;width:100%;background:#fff;border-radius:22px;
    padding:42px 34px;text-align:center;box-shadow:0 20px 50px -20px rgba(17,75,184,.3);
  }
  .hold-icon{
    width:64px;height:64px;border-radius:50%;background:#FFF6E0;color:#B8860B;
    display:flex;align-items:center;justify-content:center;margin:0 auto 18px;
  }
  .hold-card h1{font-family:'Baloo 2',sans-serif;font-size:1.4rem;margin:0 0 10px;color:#1c2333;}
  .hold-card p{color:#5a6472;font-size:.95rem;line-height:1.6;margin:0 0 26px;}
  .hold-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;}
  .btn-home, .btn-logout{
    padding:11px 22px;border-radius:999px;font-weight:700;font-size:.9rem;
    text-decoration:none;cursor:pointer;border:none;font-family:inherit;
  }
  .btn-home{background:var(--brand-blue-dark);color:#fff;}
  .btn-home:hover{background:var(--brand-blue);}
  .btn-logout{background:#eef1f7;color:#3a4256;}
  .btn-logout:hover{background:#e2e6f0;}
</style>
</head>
<body>
  <div class="hold-card">
    <div class="hold-icon">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
      </svg>
    </div>
    <h1>Your account is waiting for approval</h1>
    <p>
      Your enrollment status was recently updated by our admissions team and is currently on hold.
      Please visit <?php echo htmlspecialchars($siteName); ?> in person so our staff can help resolve this with you.
    </p>
    <div class="hold-actions">
      <a class="btn-home" href="index.php#home">Go to Homepage</a>
      <form action="logout.php" method="post" style="display:inline;">
        <button type="submit" class="btn-logout">Log out</button>
      </form>
    </div>
  </div>
</body>
</html>
<?php
    exit;
}

/*
 * ---------------------------------------------------------------------
 * DATA
 * ---------------------------------------------------------------------
 * TODO: replace this whole block with real queries once your
 * students / enrollments / subjects tables exist, e.g.:
 *
 * $stmt = $pdo->prepare('SELECT * FROM students WHERE id = :id');
 * $stmt->execute(['id' => $_SESSION['student_id']]);
 * $student = $stmt->fetch(PDO::FETCH_ASSOC);
 *
 * $stmt = $pdo->prepare('SELECT * FROM enrollments e
 *                         JOIN subjects s ON s.id = e.subject_id
 *                         WHERE e.student_id = :id');
 * $stmt->execute(['id' => $_SESSION['student_id']]);
 * $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
 */

$student = [
    'student_no'   => $_SESSION['student_no']   ?? '2024-60193',
    'last_name'    => $_SESSION['last_name']    ?? 'Tubieras',
    'first_name'   => $_SESSION['first_name']   ?? 'John Lanbert',
    'middle_name'  => $_SESSION['middle_name']  ?? 'Marcos',
    'grade_level'  => $_SESSION['grade_level']  ?? 'Grade 3',
    'address'      => $_SESSION['address']      ?? 'Blk 28 Lot 13 Ph 5 Parklane Subd., Brgy. San Francisco Gen. Trias, Cavite',
    'contact_no'   => $_SESSION['contact_no']   ?? '09938782715',
    'gender'       => $_SESSION['gender']       ?? 'Male',
    'semester'     => $_SESSION['semester']     ?? '1st Semester',
    'school_year'  => $_SESSION['school_year']  ?? '2026-2027',
];

$subjects = $_SESSION['subjects'] ?? [
    ['code' => 'GE001', 'description' => 'Character Formation', 'units' => 3, 'type' => 'Lec', 'days' => 'M',  'start' => '1:00PM', 'end' => '3:00PM', 'section' => 'Ruby',    'room' => '1101', 'instructor' => 'Klen Morales'],
    ['code' => 'GE002', 'description' => 'Reading Mastery',     'units' => 3, 'type' => 'Lec', 'days' => 'T',  'start' => '9:00AM', 'end' => '11:00AM', 'section' => 'Ruby',   'room' => '1102', 'instructor' => 'Anna Reyes'],
    ['code' => 'GE003', 'description' => 'Basic Numeracy',      'units' => 3, 'type' => 'Lec', 'days' => 'W',  'start' => '1:00PM', 'end' => '3:00PM', 'section' => 'Ruby',    'room' => '1101', 'instructor' => 'Marco Dizon'],
    ['code' => 'GE004', 'description' => 'Creative Arts',       'units' => 2, 'type' => 'Lab', 'days' => 'Th', 'start' => '10:00AM', 'end' => '12:00PM', 'section' => 'Ruby',  'room' => 'Arts Rm', 'instructor' => 'Liza Fernandez'],
    ['code' => 'GE005', 'description' => 'Physical Education',  'units' => 2, 'type' => 'Lab', 'days' => 'F',  'start' => '8:00AM', 'end' => '10:00AM', 'section' => 'Ruby',   'room' => 'Gym',  'instructor' => 'Sara Nabati'],
];

$fullName    = trim($student['first_name'] . ' ' . $student['last_name']);
$avatarLetter = strtoupper(substr($student['first_name'], 0, 1));

/*
 * ---------------------------------------------------------------------
 * REMINDERS (deadlines)
 * ---------------------------------------------------------------------
 * TODO: replace with a real query once you have a deadlines/assignments
 * table, e.g.:
 *
 * $stmt = $pdo->prepare('SELECT d.*, s.description AS subject_description
 *                         FROM deadlines d
 *                         JOIN subjects s ON s.id = d.subject_id
 *                         WHERE d.student_id = :id
 *                         ORDER BY d.due_date ASC');
 * $stmt->execute(['id' => $_SESSION['student_id']]);
 * $deadlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
 */
$deadlines = $_SESSION['deadlines'] ?? [
    ['subject' => 'GE003', 'title' => 'Basic Numeracy Quiz 2',        'due_date' => '2026-07-21', 'type' => 'Quiz'],
    ['subject' => 'GE001', 'title' => 'Character Formation Reflection Paper', 'due_date' => '2026-07-23', 'type' => 'Assignment'],
    ['subject' => 'GE004', 'title' => 'Creative Arts Project Submission', 'due_date' => '2026-07-30', 'type' => 'Project'],
];

// Map the schedule's day codes to PHP's date('D') output so we can tell
// which of the student's subjects meet today.
$dayCodeMap = ['Mon' => 'M', 'Tue' => 'T', 'Wed' => 'W', 'Thu' => 'Th', 'Fri' => 'F', 'Sat' => 'S', 'Sun' => 'Su'];
$todayCode  = $dayCodeMap[date('D')] ?? '';

$todaysClasses = array_filter($subjects, function ($subj) use ($todayCode) {
    // 'days' can hold multiple codes back-to-back (e.g. "TTh"), so check containment.
    return $todayCode !== '' && strpos($subj['days'], $todayCode) !== false;
});

// Deadlines due within the next 7 days (including overdue-but-not-yet-passed today).
$now = new DateTime('today');
$upcomingDeadlines = array_filter($deadlines, function ($d) use ($now) {
    $due = DateTime::createFromFormat('Y-m-d', $d['due_date']);
    if (!$due) return false;
    $diff = (int)$now->diff($due)->format('%r%a');
    return $diff >= 0 && $diff <= 7;
});
usort($upcomingDeadlines, function ($a, $b) {
    return strcmp($a['due_date'], $b['due_date']);
});

$reminderCount = count($todaysClasses) + count($upcomingDeadlines);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($pageTitle); ?> · <?php echo defined('SITE_NAME') ? htmlspecialchars(SITE_NAME) : 'The Gifted Academy'; ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="css/sd.css">

</head>
<body>

<aside class="sidebar">
  <div class="brand-mark">
    <img src="img/the_gifted_academy_color.png" alt="The Gifted Academy">
  </div>
  <ul class="nav-list">
    <li><a href="student_dashboard.php" class="active">Registration</a></li>
    <li><a href="student_calendar.php">Calendar</a></li>
    <li><a href="student_profile.php">Profile</a></li>
  </ul>
  <div class="sidebar-footer">
    <button type="button" class="logout-btn" id="logoutBtn" aria-label="Log out" title="Log out">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
    </button>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <button class="icon-btn" aria-label="Notifications" title="Notifications" onclick="toggleReminders(true)">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
      </svg>
      <?php if ($reminderCount > 0): ?>
        <span class="badge-dot"></span>
      <?php endif; ?>
    </button>
    <!-- Clicking the profile icon takes the student to their profile page -->
    <a class="avatar" href="student_profile.php" title="Go to profile">
      <?php echo htmlspecialchars($avatarLetter); ?>
    </a>
  </div>

  <section class="cert-panel">
    <h1>The Gifted Academy</h1>
    <p class="cert-subtitle">CERTIFICATE OF REGISTRATION</p>

    <table class="info-table">
      <tr>
        <td style="width:20%">
          <span class="label">Student No.</span>
          <span class="value"><?php echo htmlspecialchars($student['student_no']); ?></span>
        </td>
        <td style="width:20%">
          <span class="label">Last Name</span>
          <span class="value"><?php echo htmlspecialchars($student['last_name']); ?></span>
        </td>
        <td style="width:20%">
          <span class="label">First Name</span>
          <span class="value"><?php echo htmlspecialchars($student['first_name']); ?></span>
        </td>
        <td style="width:20%">
          <span class="label">Middle Name</span>
          <span class="value"><?php echo htmlspecialchars($student['middle_name']); ?></span>
        </td>
        <td style="width:20%">
          <span class="label">Grade Level</span>
          <span class="value"><?php echo htmlspecialchars($student['grade_level']); ?></span>
        </td>
      </tr>
      <tr>
        <td colspan="2">
          <span class="label">Address</span>
          <span class="value"><?php echo htmlspecialchars($student['address']); ?></span>
        </td>
        <td>
          <span class="label">Contact No.</span>
          <span class="value"><?php echo htmlspecialchars($student['contact_no']); ?></span>
        </td>
        <td>
          <span class="label">Gender</span>
          <span class="value"><?php echo htmlspecialchars($student['gender']); ?></span>
        </td>
        <td>
          <span class="label">Semester</span>
          <span class="value"><?php echo htmlspecialchars($student['semester']); ?></span>
        </td>
      </tr>
    </table>

    <table class="subjects-table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Description</th>
          <th>Units</th>
          <th>Type</th>
          <th>Days</th>
          <th>Start</th>
          <th>End</th>
          <th>Section</th>
          <th>Room</th>
          <th>Instructor</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($subjects as $subj): ?>
        <tr>
          <td><?php echo htmlspecialchars($subj['code']); ?></td>
          <td class="desc"><?php echo htmlspecialchars($subj['description']); ?></td>
          <td><?php echo htmlspecialchars($subj['units']); ?></td>
          <td><?php echo htmlspecialchars($subj['type']); ?></td>
          <td><?php echo htmlspecialchars($subj['days']); ?></td>
          <td><?php echo htmlspecialchars($subj['start']); ?></td>
          <td><?php echo htmlspecialchars($subj['end']); ?></td>
          <td><?php echo htmlspecialchars($subj['section']); ?></td>
          <td><?php echo htmlspecialchars($subj['room']); ?></td>
          <td><?php echo htmlspecialchars($subj['instructor']); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>

<div class="reminders-overlay" id="remindersOverlay" onclick="if(event.target===this) toggleReminders(false)">
  <div class="reminders-panel">
    <div class="reminders-header">
      <h2>Reminders</h2>
      <button type="button" aria-label="Close" onclick="toggleReminders(false)">&times;</button>
    </div>
    <div class="reminders-body">
      <?php if ($reminderCount === 0): ?>
        <p class="reminders-empty">You're all caught up — no classes today and nothing due soon.</p>
      <?php else: ?>

        <?php if (!empty($todaysClasses)): ?>
          <p class="reminders-section-title">Today's Classes</p>
          <?php foreach ($todaysClasses as $class): ?>
            <div class="reminder-item">
              <span class="reminder-dot"></span>
              <div class="reminder-text">
                <div class="title"><?php echo htmlspecialchars($class['description']); ?></div>
                <div class="meta"><?php echo htmlspecialchars($class['start'] . ' – ' . $class['end']); ?> · Room <?php echo htmlspecialchars($class['room']); ?> · <?php echo htmlspecialchars($class['instructor']); ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($upcomingDeadlines)): ?>
          <p class="reminders-section-title">Upcoming Deadlines</p>
          <?php foreach ($upcomingDeadlines as $d):
            $dueDt   = DateTime::createFromFormat('Y-m-d', $d['due_date']);
            $daysLeft = (int)$now->diff($dueDt)->format('%r%a');
            $urgent  = $daysLeft <= 2;
            $dueLabel = $daysLeft === 0 ? 'Due today' : ($daysLeft === 1 ? 'Due tomorrow' : 'Due ' . $dueDt->format('M j'));
          ?>
            <div class="reminder-item">
              <span class="reminder-dot<?php echo $urgent ? ' urgent' : ''; ?>"></span>
              <div class="reminder-text">
                <div class="title"><?php echo htmlspecialchars($d['title']); ?></div>
                <div class="meta"><?php echo htmlspecialchars($d['subject'] . ' · ' . $d['type'] . ' · ' . $dueLabel); ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  function toggleReminders(open) {
    var overlay = document.getElementById('remindersOverlay');
    overlay.classList.toggle('open', open);
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') toggleReminders(false);
  });

  document.getElementById('logoutBtn').addEventListener('click', function () {
    Swal.fire({
      title: 'Log out?',
      text: "You'll need to sign in again to access your dashboard.",
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, log out',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#114BB8',
      cancelButtonColor: '#9aa5b1',
      reverseButtons: false
    }).then(function (result) {
      if (!result.isConfirmed) return;

      fetch('logout.php', { method: 'POST' })
        .then(function () {
          return Swal.fire({
            title: 'Logged out',
            text: 'See you next time!',
            icon: 'success',
            timer: 1400,
            showConfirmButton: false
          });
        })
        .catch(function () {
          // Even if the request fails, still send the student to the login screen.
        })
        .finally(function () {
          window.location.href = 'index.php';
        });
    });
  });
</script>

</body>
</html>
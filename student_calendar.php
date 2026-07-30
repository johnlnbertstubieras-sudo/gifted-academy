<?php
session_start();
// NOTE: no-database placeholder phase, matching student_login.php /
// student_register.php — this page only reads $_SESSION values (with
// fallback defaults below), so it doesn't need $pdo yet.
// TODO once your database is ready: bring this back and use $pdo for
// the real queries described further down.
// require __DIR__ . '/includes/config.php';

$pageTitle = 'Student Calendar';

/*
 * ---------------------------------------------------------------------
 * AUTH GUARD
 * ---------------------------------------------------------------------
 * student_login.php sets $_SESSION['student_id'] on successful login,
 * so this guard now actually blocks direct access to the calendar.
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
 * students / enrollments / subjects tables exist. Same shape as
 * student_dashboard.php so both pages can share one query, e.g.:
 *
 * $stmt = $pdo->prepare('SELECT * FROM enrollments e
 *                         JOIN subjects s ON s.id = e.subject_id
 *                         WHERE e.student_id = :id');
 * $stmt->execute(['id' => $_SESSION['student_id']]);
 * $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
 */

$student = [
    'first_name' => $_SESSION['first_name'] ?? 'John Lanbert',
    'last_name'  => $_SESSION['last_name']  ?? 'Tubieras',
];

$subjects = $_SESSION['subjects'] ?? [
    ['code' => 'GE001', 'description' => 'Character Formation', 'units' => 3, 'type' => 'Lec', 'days' => 'M',  'start' => '1:00PM',  'end' => '3:00PM',  'section' => 'Ruby', 'room' => '1101',    'instructor' => 'Ryan Caballero'],
    ['code' => 'GE002', 'description' => 'Reading Mastery',     'units' => 3, 'type' => 'Lec', 'days' => 'T',  'start' => '9:00AM',  'end' => '11:00AM', 'section' => 'Ruby', 'room' => '1102',    'instructor' => 'Anna Reyes'],
    ['code' => 'GE003', 'description' => 'Basic Numeracy',      'units' => 3, 'type' => 'Lec', 'days' => 'W',  'start' => '1:00PM',  'end' => '3:00PM',  'section' => 'Ruby', 'room' => '1101',    'instructor' => 'Marco Dizon'],
    ['code' => 'GE004', 'description' => 'Creative Arts',       'units' => 2, 'type' => 'Lab', 'days' => 'Th', 'start' => '10:00AM', 'end' => '12:00PM', 'section' => 'Ruby', 'room' => 'Arts Rm', 'instructor' => 'Liza Fernandez'],
    ['code' => 'GE005', 'description' => 'Physical Education',  'units' => 2, 'type' => 'Lab', 'days' => 'F',  'start' => '8:00AM',  'end' => '10:00AM', 'section' => 'Ruby', 'room' => 'Gym',     'instructor' => 'Ryan Caballero'],
];

$avatarLetter = strtoupper(substr($student['first_name'], 0, 1));

/*
 * ---------------------------------------------------------------------
 * CALENDAR MATH
 * ---------------------------------------------------------------------
 * Builds a Sun–Sat grid for the requested month (?m=&y=), padded with
 * the trailing/leading days of the neighboring months (shown greyed
 * out), and attaches each day's class pills by matching the subject's
 * `days` code (M / T / W / Th / F / S / Su) against that date's weekday.
 */
$viewMonth = isset($_GET['m']) ? max(1, min(12, (int) $_GET['m'])) : (int) date('n');
$viewYear  = isset($_GET['y']) ? (int) $_GET['y'] : (int) date('Y');

$firstOfMonth   = mktime(0, 0, 0, $viewMonth, 1, $viewYear);
$viewMonth      = (int) date('n', $firstOfMonth);
$viewYear       = (int) date('Y', $firstOfMonth);
$daysInMonth    = (int) date('t', $firstOfMonth);
$startWeekday   = (int) date('w', $firstOfMonth); // 0 = Sun
$prevMonthDays  = (int) date('t', mktime(0, 0, 0, $viewMonth - 1, 1, $viewYear));

$prevM = $viewMonth - 1; $prevY = $viewYear;
if ($prevM < 1) { $prevM = 12; $prevY--; }
$nextM = $viewMonth + 1; $nextY = $viewYear;
if ($nextM > 12) { $nextM = 1; $nextY++; }

$todayStr = date('Y-m-d');
$now      = time();

$weekdayToCode = ['Mon' => 'M', 'Tue' => 'T', 'Wed' => 'W', 'Thu' => 'Th', 'Fri' => 'F', 'Sat' => 'S', 'Sun' => 'Su'];

function subject_short_label(string $description): string
{
    $words = preg_split('/\s+/', trim($description));
    if (count($words) < 2) {
        return $words[0] ?? '';
    }
    return $words[0] . ' ' . strtoupper(substr($words[1], 0, 1)) . '.';
}

// Leading cells (end of previous month)
$cells = [];
for ($i = 0; $i < $startWeekday; $i++) {
    $cells[] = ['day' => $prevMonthDays - $startWeekday + 1 + $i, 'inMonth' => false];
}
// Current month
for ($d = 1; $d <= $daysInMonth; $d++) {
    $date = sprintf('%04d-%02d-%02d', $viewYear, $viewMonth, $d);
    $code = $weekdayToCode[date('D', strtotime($date))];

    $pills = [];
    foreach ($subjects as $subj) {
        if ($subj['days'] !== $code) {
            continue;
        }
        $isLive = false;
        if ($date === $todayStr) {
            $start = strtotime($date . ' ' . $subj['start']);
            $end   = strtotime($date . ' ' . $subj['end']);
            $isLive = $now >= $start && $now <= $end;
        }
        $pills[] = ['label' => subject_short_label($subj['description']), 'live' => $isLive];
    }

    $cells[] = ['day' => $d, 'inMonth' => true, 'date' => $date, 'isToday' => $date === $todayStr, 'pills' => $pills];
}
// Trailing cells (start of next month) to complete the last row
$remainder = count($cells) % 7;
if ($remainder !== 0) {
    for ($d = 1; $d <= 7 - $remainder; $d++) {
        $cells[] = ['day' => $d, 'inMonth' => false];
    }
}
$weeks = array_chunk($cells, 7);
$monthLabel = date('F Y', $firstOfMonth);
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
<link rel="stylesheet" href="css/sc.css">
</head>
<body>

<aside class="sidebar">
  <div class="brand-mark">
    <img src="img/the_gifted_academy_color.png" alt="The Gifted Academy">
  </div>
  <ul class="nav-list">
    <li><a href="student_dashboard.php">Registration</a></li>
    <li><a href="student_calendar.php" class="active">Calendar</a></li>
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
    <button class="icon-btn" aria-label="Notifications" title="Notifications">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
      </svg>
    </button>
    <a class="avatar" href="student_profile.php" title="Go to profile">
      <?php echo htmlspecialchars($avatarLetter); ?>
    </a>
  </div>

  <section class="cal-panel">
    <div class="cal-header">
      <h1><?php echo htmlspecialchars($monthLabel); ?></h1>
      <div class="cal-nav">
        <a href="?m=<?php echo $prevM; ?>&y=<?php echo $prevY; ?>" aria-label="Previous month">&#8249;</a>
        <a href="?m=<?php echo $nextM; ?>&y=<?php echo $nextY; ?>" aria-label="Next month">&#8250;</a>
      </div>
    </div>

    <table class="cal-table">
      <thead>
        <tr>
          <th>Sunday</th>
          <th>Monday</th>
          <th>Tuesday</th>
          <th>Wednesday</th>
          <th>Thursday</th>
          <th>Friday</th>
          <th>Saturday</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($weeks as $week): ?>
        <tr>
          <?php foreach ($week as $cell): ?>
            <?php
              $classes = [];
              if (!$cell['inMonth']) { $classes[] = 'out-of-month'; }
              if (!empty($cell['isToday'])) { $classes[] = 'today'; }
            ?>
            <td class="<?php echo implode(' ', $classes); ?>">
              <span class="day-num"><?php echo (int) $cell['day']; ?></span>
              <?php if (!empty($cell['pills'])): ?>
                <?php foreach ($cell['pills'] as $pill): ?>
                  <span class="pill<?php echo $pill['live'] ? ' live' : ''; ?>"><?php echo htmlspecialchars($pill['label']); ?></span>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>

<script>
document.getElementById('logoutBtn').addEventListener('click', function () {
  Swal.fire({
    title: 'Log out?',
    text: "You'll need to sign in again to access your dashboard.",
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, log out',
    cancelButtonText: 'Cancel',
    confirmButtonColor: '#114BB8',
    cancelButtonColor: '#9aa5b1'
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
      .catch(function () {})
      .finally(function () {
        window.location.href = 'index.php';
      });
  });
});
</script>

</body>
</html>
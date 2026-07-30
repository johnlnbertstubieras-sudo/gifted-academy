<?php
/**
 * Blocks a student out of the student area when their enrollment has
 * been set to "Inactive" (i.e. dropped) by an admin in admin.php's
 * "Drop student" action, and shows them a waiting-for-approval message
 * instead, telling them to visit the school to sort it out.
 *
 * Include this AFTER the session auth guard (i.e. after confirming
 * $_SESSION['student_id'] is set) on every student-facing page:
 * student_dashboard.php, student_calendar.php, student_profile.php, etc.
 *
 *   if (empty($_SESSION['student_id'])) {
 *       header('Location: student_login.php');
 *       exit;
 *   }
 *   require __DIR__ . '/includes/student_status_gate.php';
 *
 * ---------------------------------------------------------------------
 * TODO once your database is wired up
 * ---------------------------------------------------------------------
 * Right now this reads $_SESSION['enrollment_status'], which is only a
 * placeholder set at login time (see student_login.php). That means a
 * drop that happens WHILE the student is already logged in won't take
 * effect until they log in again.
 *
 * To make it live, look the status up fresh from the enrollments table
 * on every page load instead, e.g.:
 *
 *   $stmt = $pdo->prepare(
 *       'SELECT status FROM enrollments WHERE student_id = :id ORDER BY id DESC LIMIT 1'
 *   );
 *   $stmt->execute(['id' => $_SESSION['student_id']]);
 *   $enrollmentStatus = $stmt->fetchColumn() ?: 'Enrolled';
 *
 * and delete the line below that reads it from the session instead.
 */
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
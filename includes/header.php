<?php
require_once __DIR__ . '/config.php';

// Same session-based eligibility gate used on index.php, checked here too
// so the Enrollment nav link is disabled on every page that includes this
// header (screening.php, etc.) — not only while already on the homepage.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$navEnrollEligible = !empty($_SESSION['eligible_screening_id']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' · ' . SITE_NAME : SITE_NAME; ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Fjalla+One&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/animate.css">
</head>
<body<?php echo !empty($hideNav) ? ' class="admin-body"' : ''; ?>>

<?php if (empty($hideNav)): ?>
<header class="site-header">
  <nav class="nav-bar">
    <a class="brand" href="index.php#home">
      <img src="img/the_gifted_academy_color.png" alt="" aria-hidden="true">
      <?php echo htmlspecialchars(SITE_NAME); ?>
    </a>
    <button class="nav-toggle" onclick="document.querySelector('.nav-links').classList.toggle('open')" aria-label="Toggle menu">&#9776;</button>
    <div class="nav-links">
      <a href="index.php#home" data-target="home" class="active">Home</a>
      <a href="index.php#aboutus" data-target="aboutus" class="active">About Us</a>
      <a href="index.php#faq" data-target="faq" class="active">FAQ</a>
      <div class="nav-icons">

    <a href="student_login.php" class="nav-student-link" title="Student login" aria-label="Student login">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 10 12 5 2 10l10 5 10-5Z"></path>
            <path d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5"></path>
        </svg>
    </a>

    <a href="admin.php" class="nav-admin-link" title="Staff login" aria-label="Staff login">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="11" width="18" height="10" rx="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
        </svg>
    </a>

</div>
    </div>
  </nav>
</header>

<style>
.nav-student-link{
  display:inline-flex;
  align-items:center;
  margin-left:16px;
  padding-right:8px;
  opacity:.55;
  transition:opacity .2s ease, color .3s ease;
}
.nav-student-link:hover{opacity:1;}
.nav-admin-link{
  display:inline-flex;
  align-items:center;
  margin-left:8px;
  padding-left:20px;
  border-left:1px solid rgba(255,255,255,.3);
  opacity:.55;
  transition:opacity .2s ease, color .3s ease;
}
.nav-admin-link:hover{opacity:1;}
.site-header.scrolled .nav-admin-link{border-left-color:rgba(11,61,145,.25);}
.nav-link-disabled{
  opacity:0.45;
  cursor:not-allowed;
  pointer-events:none;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var navBar = document.querySelector('.nav-bar');
  if (!navBar) return;
  function updateNavState() {
    if (window.scrollY > 40) navBar.classList.add('scrolled');
    else navBar.classList.remove('scrolled');
  }
  updateNavState();
  window.addEventListener('scroll', updateNavState);
});
</script>
<?php endif; ?>
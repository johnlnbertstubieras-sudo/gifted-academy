<?php
session_start();
// NOTE: this is a no-database placeholder version — any email/password
// combo logs in. Swap this back for the DB-backed version (config.php +
// students table lookup) once your database is ready. The placeholder
// student data below matches the sample data used as fallbacks in
// student_dashboard.php / student_calendar.php / student_profile.php, so
// once you're logged in those pages show consistent info instead of
// three different "sample students".

$pageTitle  = 'Student Login';
$loginError = '';
$oldEmail   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);
    $oldEmail = $email;

    if ($email === '' || $password === '') {
        $loginError = 'Please enter both your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Please enter a valid email address.';
    } else {
        // No database check for now — any valid-looking email/password
        // logs in. Session gets placeholder student info so
        // student_dashboard.php / student_calendar.php / student_profile.php
        // have something consistent to display.
        session_regenerate_id(true);

        // TODO once your database is ready: replace this with a real
        // lookup, e.g.
        //   SELECT status FROM enrollments WHERE student_id = :id ORDER BY id DESC LIMIT 1
        // and store THAT in $_SESSION['enrollment_status'] instead of
        // always defaulting to 'Enrolled'. That status is what
        // includes/student_status_gate.php checks on every student page
        // to decide whether to show the "waiting for approval" screen.
        //
        // DEMO HOOK (remove once the database is wired up): logging in
        // with dropped@test.com previews the "waiting for approval"
        // screen without needing a real dropped student in the database.
        $_SESSION['enrollment_status'] = ($email === 'dropped@test.com') ? 'Inactive' : 'Enrolled';

        $_SESSION['student_id']   = 1;
        $_SESSION['student_no']   = '2024-60193';
        $_SESSION['first_name']   = 'John Lanbert';
        $_SESSION['last_name']    = 'Tubieras';
        $_SESSION['middle_name']  = 'Marcos';
        $_SESSION['grade_level']  = 'Grade 3';
        $_SESSION['address']      = 'Blk 28 Lot 13 Ph 5 Parklane Subd., Brgy. San Francisco Gen. Trias, Cavite';
        $_SESSION['contact_no']   = '09938782715';
        $_SESSION['gender']       = 'Male';
        $_SESSION['semester']     = '1st Semester';
        $_SESSION['school_year']  = '2026-2027';
        $_SESSION['dob']          = '2005-10-22';
        $_SESSION['email']        = $email;
        $_SESSION['disabilities'] = 'Autism Spectrum Disorder (ASD), Intellectual Disability';
        $_SESSION['allergies']    = 'Peanuts, Eggs, Milk';
        $_SESSION['nationality']  = 'Filipino';

        if ($remember) {
            // 30-day "remember me" cookie tied to a random token.
            // TODO: once there's a database, store $token (hashed) against
            // the student so it can be validated on return visits.
            $token = bin2hex(random_bytes(32));
            setcookie('student_remember', $token, [
                'expires'  => time() + (30 * 24 * 60 * 60),
                'path'     => '/',
                'httponly' => true,
                'secure'   => !empty($_SERVER['HTTPS']),
                'samesite' => 'Lax',
            ]);
        }

        header('Location: student_dashboard.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($pageTitle); ?> · <?php echo defined('SITE_NAME') ? htmlspecialchars(SITE_NAME) : 'The Gifted Academy'; ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root{
    --brand-blue:#114BB8;
    --brand-blue-dark:#0B3A91;
    --brand-yellow:#FFCB2E;
  }
  *{box-sizing:border-box;}
  body{
    margin:0;
    font-family:'Inter',sans-serif;
    background-image: url("img/hero-painting.png");
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:32px 16px;
  }
  .login-shell{
    width:100%;
    max-width:980px;
    display:grid;
    grid-template-columns:1.1fr 1fr;
    border-radius:24px;
    overflow:hidden;
    box-shadow:0 30px 60px -20px rgba(17,75,184,.35);
    background:#fff;
    min-height:560px;
  }
  .login-visual{
    position:relative;
    padding:32px;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    color:#fff;
    background:
      linear-gradient(180deg, rgba(11,58,145,.55) 0%, rgba(11,58,145,.85) 100%),
      radial-gradient(circle at 20% 20%, var(--brand-yellow) 0%, transparent 45%),
      radial-gradient(circle at 80% 80%, var(--brand-blue) 0%, transparent 55%),
      var(--brand-blue-dark);
  }
  .login-visual .brand-mark{
    display:flex;
    align-items:center;
    gap:10px;
  }
  .login-visual .brand-mark img{
    width:34px;
    height:34px;
    object-fit:contain;
  }
  .login-visual .homepage-link{
    color:#fff;
    text-decoration:none;
    font-size:.85rem;
    display:inline-flex;
    align-items:center;
    gap:6px;
    opacity:.9;
  }
  .login-visual .homepage-link:hover{opacity:1;}
  .visual-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
  }
  .visual-copy h2{
    font-family:'Baloo 2',sans-serif;
    font-size:1.7rem;
    margin:0 0 10px;
    line-height:1.2;
  }
  .visual-copy p{
    margin:0;
    font-size:.95rem;
    line-height:1.5;
    color:rgba(255,255,255,.9);
    max-width:36ch;
  }
  .login-form-panel{
    padding:48px 40px;
    display:flex;
    flex-direction:column;
    justify-content:center;
  }
  .login-form-panel h1{
    font-family:'Baloo 2',sans-serif;
    color:var(--brand-black);
    font-size:1.6rem;
    margin:0 0 6px;
  }
  .login-form-panel .subtitle{
    margin:0 0 26px;
    color:#5a6472;
    font-size:.92rem;
  }
  .field{margin-bottom:18px;}
  .field label{
    display:block;
    font-size:.85rem;
    font-weight:600;
    color:#2a2f3a;
    margin-bottom:6px;
  }
  .field input[type="email"],
  .field input[type="password"],
  .field input[type="text"]{
    width:100%;
    padding:12px 14px;
    border:1px solid #DADFE7;
    border-radius:10px;
    font-size:.95rem;
    font-family:inherit;
    outline:none;
    transition:border-color .15s ease, box-shadow .15s ease;
  }
  .field input:focus{
    border-color:var(--brand-blue);
    box-shadow:0 0 0 3px rgba(17,75,184,.12);
  }
  .password-wrap{position:relative;}
  .password-wrap input{padding-right:42px;}
  .toggle-password{
    position:absolute;
    right:10px;
    top:50%;
    transform:translateY(-50%);
    background:none;
    border:none;
    cursor:pointer;
    color:#9aa3b0;
    display:flex;
    padding:4px;
  }
  .toggle-password:hover{color:#5a6472;}
  .remember-row{
    display:flex;
    align-items:center;
    gap:8px;
    margin-bottom:22px;
    font-size:.88rem;
    color:#5a6472;
  }
  .remember-row input{width:16px;height:16px;}
  .btn-login{
    width:100%;
    padding:13px;
    border:none;
    border-radius:10px;
    background:var(--brand-blue-dark);
    color:#fff;
    font-size:1rem;
    font-weight:700;
    cursor:pointer;
    transition:background .15s ease, transform .15s ease;
  }
  .btn-login:hover{background:var(--brand-blue);}
  .btn-login:active{transform:translateY(1px);}
  .admin-login-link{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:6px;
    margin-top:14px;
    padding:10px;
    border-radius:10px;
    border:1px solid #DADFE7;
    color:#5a6472;
    text-decoration:none;
    font-size:.88rem;
    font-weight:600;
    transition:border-color .15s ease, color .15s ease, background .15s ease;
  }
  .admin-login-link:hover{
    border-color:var(--brand-blue);
    color:var(--brand-blue-dark);
    background:#F5F8FF;
  }
  .divider{
    border:none;
    border-top:1px solid #E5E9F0;
    margin:22px 0 16px;
  }
  .switch-role{
    text-align:center;
    font-size:.88rem;
    color:#5a6472;
    margin:0;
  }
  .switch-role + .switch-role{margin-top:8px;}
  .switch-role a{
    color:var(--brand-blue-dark);
    font-weight:700;
    text-decoration:none;
  }
  .switch-role a:hover{text-decoration:underline;}
  .form-error{
    background:#FDECEC;
    border:1px solid #F4B7B7;
    color:#B42318;
    font-size:.85rem;
    padding:10px 14px;
    border-radius:8px;
    margin-bottom:18px;
  }
  @media (max-width:820px){
    .login-shell{grid-template-columns:1fr; min-height:auto;}
    .login-visual{min-height:220px;}
    .login-form-panel{padding:36px 24px;}
  }
</style>
</head>
<body>

<div class="login-shell">
  <div class="login-visual">
    <div class="visual-top">
      <div class="brand-mark">
        <img src="img/the_gifted_academy_color.png" alt="" aria-hidden="true">
      </div>
      <a class="homepage-link" href="index.php#home">&larr; Homepage</a>
    </div>
    <div class="visual-copy">
      <h2>Enroll Smarter. Learn Faster.<br>Grow Anywhere.</h2>
      <p>From application to assessment, <?php echo defined('SITE_NAME') ? htmlspecialchars(SITE_NAME) : 'The Gifted Academy'; ?> helps every child's unique journey start on the right track.</p>
    </div>
  </div>

  <div class="login-form-panel">
    <h1>Welcome, Student!</h1>
    <p class="subtitle">Login in to continue your Journey!</p>

    <?php if ($loginError !== ''): ?>
      <div class="form-error"><?php echo htmlspecialchars($loginError); ?></div>
    <?php endif; ?>

    <form action="student_login.php" method="post" novalidate>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Enter your email"
               value="<?php echo htmlspecialchars($oldEmail); ?>" required autofocus>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
          <button type="button" class="toggle-password" aria-label="Show password" data-target="password">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>

      <label class="remember-row">
        <input type="checkbox" name="remember" value="1">
        Remember me
      </label>

      <button type="submit" class="btn-login">Login</button>

      <a href="admin.php" class="admin-login-link">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4Z"></path>
        </svg>
        Login as Admin
      </a>
    </form>

  
  </div>
</div>

<script>
document.querySelectorAll('.toggle-password').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var input = document.getElementById(btn.getAttribute('data-target'));
    if (!input) return;
    var isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
  });
});
</script>

</body>
</html>
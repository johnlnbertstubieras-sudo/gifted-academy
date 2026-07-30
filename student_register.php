<?php
session_start();
// NOTE: this is a no-database placeholder version, matching
// student_login.php's current no-database placeholder behavior. It
// validates the form, then logs the new "student" straight in with
// placeholder session data (same shape used across student_dashboard.php /
// student_calendar.php / student_profile.php) so the rest of the student
// area has something consistent to show.
//
// TODO once your database is ready:
//   1. require __DIR__ . '/includes/config.php'; (for $pdo)
//   2. check the email isn't already registered:
//        SELECT id FROM students WHERE email = :email
//   3. insert the new row, hashing the password:
//        INSERT INTO students (first_name, last_name, email, password_hash)
//        VALUES (:first_name, :last_name, :email, :password_hash)
//      where $password_hash = password_hash($password, PASSWORD_DEFAULT);
//   4. set $_SESSION['student_id'] to the real new row's id instead of the
//      placeholder values below.

$pageTitle    = 'Create Student Account';
$formError    = '';
$oldFirstName = '';
$oldLastName  = '';
$oldEmail     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = (string) ($_POST['password'] ?? '');
    $confirm   = (string) ($_POST['confirm_password'] ?? '');

    $oldFirstName = $firstName;
    $oldLastName  = $lastName;
    $oldEmail     = $email;

    if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $confirm === '') {
        $formError = 'Please fill in every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $formError = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $formError = 'Passwords do not match.';
    } elseif (empty($_SESSION['email_verified']) || ($_SESSION['email_otp_email'] ?? '') !== $email) {
        $formError = 'Please verify your email address before creating your account.';
    } else {
        // No database check for now — the account is "created" by logging
        // straight in with placeholder student data, using the name/email
        // just entered.
        session_regenerate_id(true);
        unset($_SESSION['email_verified'], $_SESSION['email_otp_email']);

        // New accounts start out Enrolled. See includes/student_status_gate.php
        // for how a later "Drop student" action in admin.php should flip this.
        $_SESSION['enrollment_status'] = 'Enrolled';

        $_SESSION['student_id']   = 1;
        $_SESSION['student_no']   = '2024-60193';
        $_SESSION['first_name']   = $firstName;
        $_SESSION['last_name']    = $lastName;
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
    padding:44px 40px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    overflow-y:auto;
  }
  .login-form-panel h1{
    font-family:'Baloo 2',sans-serif;
    color:var(--brand-black);
    font-size:1.6rem;
    margin:0 0 6px;
  }
  .login-form-panel .subtitle{
    margin:0 0 22px;
    color:#5a6472;
    font-size:.92rem;
  }
  .name-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
  }
  .field{margin-bottom:16px;}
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
  .field-hint{
    display:block;
    font-size:.78rem;
    color:#8a93a6;
    margin-top:5px;
  }
  .email-verify-row{
    display:flex;
    gap:8px;
  }
  .email-verify-row input{flex:1;}
  .btn-send-code, .btn-verify-code{
    padding:0 14px;
    border:1px solid var(--brand-blue);
    background:#fff;
    color:var(--brand-blue-dark);
    border-radius:10px;
    font-weight:700;
    font-size:.82rem;
    font-family:inherit;
    cursor:pointer;
    white-space:nowrap;
  }
  .btn-send-code:hover, .btn-verify-code:hover{background:#EEF3FF;}
  .btn-send-code:disabled, .btn-verify-code:disabled{
    opacity:.55;
    cursor:not-allowed;
  }
  .otp-row{
    display:flex;
    gap:8px;
    margin-top:10px;
  }
  .otp-row input{
    flex:1;
    padding:12px 14px;
    border:1px solid #DADFE7;
    border-radius:10px;
    font-size:.95rem;
    font-family:inherit;
    outline:none;
  }
  #verifyStatus{
    display:block;
    margin-top:6px;
    font-size:.78rem;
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
    margin-top:6px;
  }
  .btn-login:hover{background:var(--brand-blue);}
  .btn-login:active{transform:translateY(1px);}
  .divider{
    border:none;
    border-top:1px solid #E5E9F0;
    margin:20px 0 16px;
  }
  .switch-role{
    text-align:center;
    font-size:.88rem;
    color:#5a6472;
    margin:0;
  }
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
    .name-row{grid-template-columns:1fr;}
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
    <h1>Create your account</h1>
    <p class="subtitle">Set up your Student login to get started!</p>

    <?php if ($formError !== ''): ?>
      <div class="form-error"><?php echo htmlspecialchars($formError); ?></div>
    <?php endif; ?>

    <form action="student_register.php" method="post" novalidate>
      <div class="name-row">
        <div class="field">
          <label for="first_name">First name</label>
          <input type="text" id="first_name" name="first_name" placeholder="First name"
                 value="<?php echo htmlspecialchars($oldFirstName); ?>" required autofocus>
        </div>
        <div class="field">
          <label for="last_name">Last name</label>
          <input type="text" id="last_name" name="last_name" placeholder="Last name"
                 value="<?php echo htmlspecialchars($oldLastName); ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="email">Email</label>
        <div class="email-verify-row">
          <input type="email" id="email" name="email" placeholder="Enter your email"
                 value="<?php echo htmlspecialchars($oldEmail); ?>" required>
          <button type="button" class="btn-send-code" id="sendCodeBtn">Send Code</button>
        </div>
        <div class="otp-row" id="otpRow" style="display:none;">
          <input type="text" id="otp_code" placeholder="6-digit code" inputmode="numeric" maxlength="6" autocomplete="one-time-code">
          <button type="button" class="btn-verify-code" id="verifyCodeBtn">Verify</button>
        </div>
        <span class="field-hint" id="verifyStatus"></span>
      </div>

      <div class="field">
        <label for="password">Password</label>
        <div class="password-wrap">
          <input type="password" id="password" name="password" placeholder="Create a password" minlength="8" required>
          <button type="button" class="toggle-password" aria-label="Show password" data-target="password">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
        <span class="field-hint">At least 8 characters.</span>
      </div>

      <div class="field">
        <label for="confirm_password">Confirm password</label>
        <div class="password-wrap">
          <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" minlength="8" required>
          <button type="button" class="toggle-password" aria-label="Show password" data-target="confirm_password">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"></path>
              <circle cx="12" cy="12" r="3"></circle>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-login">Create Account</button>
    </form>

    <hr class="divider">
    <p class="switch-role">Already have an account? <a href="student_login.php">Login Here</a></p>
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

(function () {
  var sendBtn    = document.getElementById('sendCodeBtn');
  var verifyBtn  = document.getElementById('verifyCodeBtn');
  var otpRow     = document.getElementById('otpRow');
  var otpInput   = document.getElementById('otp_code');
  var emailInput = document.getElementById('email');
  var statusEl   = document.getElementById('verifyStatus');
  var form       = document.querySelector('.login-form-panel form');
  var verified   = false;
  var cooldownTimer = null;

  function setStatus(message, ok) {
    statusEl.textContent = message;
    statusEl.style.color = ok ? '#1B7A3D' : '#B42318';
  }

  function startCooldown(seconds) {
    var remaining = seconds;
    sendBtn.disabled = true;
    sendBtn.textContent = 'Resend in ' + remaining + 's';
    cooldownTimer = setInterval(function () {
      remaining--;
      if (remaining <= 0) {
        clearInterval(cooldownTimer);
        sendBtn.disabled = false;
        sendBtn.textContent = 'Send Code';
      } else {
        sendBtn.textContent = 'Resend in ' + remaining + 's';
      }
    }, 1000);
  }

  sendBtn.addEventListener('click', function () {
    var email = emailInput.value.trim();
    if (!email) {
      setStatus('Enter your email first.', false);
      return;
    }
    sendBtn.disabled = true;
    fetch('send_verification.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'email=' + encodeURIComponent(email)
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        setStatus(data.message, data.success);
        if (data.success) {
          otpRow.style.display = 'flex';
          startCooldown(30);
        } else {
          sendBtn.disabled = false;
        }
      })
      .catch(function () {
        setStatus('Something went wrong sending the code. Please try again.', false);
        sendBtn.disabled = false;
      });
  });

  verifyBtn.addEventListener('click', function () {
    var code = otpInput.value.trim();
    if (!code) {
      setStatus('Enter the code we sent you.', false);
      return;
    }
    verifyBtn.disabled = true;
    fetch('verify_code.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'code=' + encodeURIComponent(code)
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        setStatus(data.message, data.success);
        verifyBtn.disabled = false;
        if (data.success) {
          verified = true;
          if (cooldownTimer) clearInterval(cooldownTimer);
          emailInput.readOnly = true;
          sendBtn.disabled = true;
          otpInput.disabled = true;
          verifyBtn.disabled = true;
        }
      })
      .catch(function () {
        setStatus('Something went wrong verifying the code. Please try again.', false);
        verifyBtn.disabled = false;
      });
  });

  form.addEventListener('submit', function (e) {
    if (!verified) {
      e.preventDefault();
      setStatus('Please verify your email before creating your account.', false);
    }
  });
})();
</script>

</body>
</html>
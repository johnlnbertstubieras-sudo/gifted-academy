<?php
session_start();

require __DIR__ . '/includes/screening_db.php';
$wizardQuestions = [];
try {
    $wizardConn = get_screening_conn();
    $wizardQuestions = get_screening_questions($wizardConn);
} catch (mysqli_sql_exception $e) {
    // If the screening DB isn't reachable, Step 1 just shows "no questions
    // configured" instead of taking the whole homepage down.
    $wizardQuestions = [];
}

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<?php

$errors = $_SESSION['enrollment_errors'] ?? [];
$old = $_SESSION['enrollment_old'] ?? [];
unset($_SESSION['enrollment_errors'], $_SESSION['enrollment_old']);


$eligibleScreeningId  = $_SESSION['eligible_screening_id'] ?? null;
$eligibleChildName    = $_SESSION['eligible_child_name'] ?? '';
$appointmentReference = $_SESSION['appointment_reference'] ?? '';


$eligibleChildAge     = $_SESSION['eligible_child_age'] ?? '';
$eligibleChildDob     = $_SESSION['eligible_child_dob'] ?? '';
$eligibleDisabilities = $_SESSION['eligible_disabilities'] ?? '';
$eligibleSeverity     = $_SESSION['eligible_severity'] ?? '';
$eligibleParentName   = $_SESSION['eligible_parent_name'] ?? '';
$eligibleParentPhone  = $_SESSION['eligible_parent_phone'] ?? '';


$screeningFirstName = '';
$screeningLastName  = '';
if ($eligibleChildName !== '') {
    $nameParts = preg_split('/\s+/', trim($eligibleChildName), 2);
    $screeningFirstName = $nameParts[0] ?? '';
    $screeningLastName  = $nameParts[1] ?? '';
}

function old($key, $old) {
  return htmlspecialchars($old[$key] ?? '');
}


function lockedValue($key, $old, $fallback) {
  $v = trim($old[$key] ?? '');
  return htmlspecialchars($v !== '' ? $v : $fallback);
}

function normalizePhone($v) {
  $digits = preg_replace('/\D/', '', (string) $v);
  if (strlen($digits) === 10 && $digits[0] === '9') {
    $digits = '0' . $digits;
  }
  return $digits;
}
?>

<style>
  .btn-yellow-account {
    background-color: #FFF3C4;
    border-color: #FFF3C4;
    color: #114BB8;
  }
  .btn-yellow-account:hover,
  .btn-yellow-account:focus {
    background-color: #FFE499;
    border-color: #FFE499;
    color: #114BB8;
  }

  .wizard-step { display: block; margin-bottom: 40px; padding-bottom: 32px; border-bottom: 1px solid #EDEFF6; }
  .wizard-step:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
  .wizard-step .wizard-step { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
  .wizard-step.locked { opacity: .45; pointer-events: none; user-select: none; }

  .wizard-progress {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin: 0 auto 28px;
    max-width: 560px;
    flex-wrap: wrap;
  }
  .wizard-progress-step {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 999px;
    background: #F1F4FC;
    color: #7A8399;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
  }
  .wizard-progress-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #DCE2F2;
    color: #7A8399;
    font-size: 12px;
  }
  .wizard-progress-step.is-current { background: #114BB8; color: #fff; }
  .wizard-progress-step.is-current .wizard-progress-num { background: #FFCB2E; color: #114BB8; }
  .wizard-progress-step.is-done { background: #E7F6EC; color: #1F8A4C; }
  .wizard-progress-step.is-done .wizard-progress-num { background: #1F8A4C; color: #fff; }

  .wizard-step-title { margin: 24px 0 6px; font-size: 20px; color: var(--ink, #1b2436); }
  .wizard-step-title:first-child { margin-top: 0; }

  .alert { padding: 14px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; }
  .alert ul { margin: 6px 0 0; padding-left: 20px; }
  .alert-error { background: #FDECEC; color: #B3261E; border: 1px solid #F3C7C4; }

  .checkbox-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 8px 16px; }
  .checkbox-list label { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; }

  .meter-box { margin: 18px 0; }
  .meter-labels { display: flex; justify-content: space-between; font-size: 12px; color: #7A8399; margin-bottom: 4px; }
  .meter { height: 10px; border-radius: 999px; background: #EDEFF6; overflow: hidden; }
  .meter-fill { height: 100%; width: 0%; background: linear-gradient(90deg, #FFCB2E, #114BB8); transition: width .25s ease; }

  .name-input-group, .phone-input-group { display: flex; gap: 10px; flex-wrap: wrap; }
  .name-input-group input, .phone-input-group input { flex: 1; min-width: 140px; }
  .phone-cc-select { flex: 0 0 auto; }

  .secondary-btn {
    display: inline-block;
    margin-top: 14px;
    background: none;
    border: none;
    color: #114BB8;
    font-weight: 600;
    cursor: pointer;
    text-decoration: underline;
  }

  .btn-stack {
    display: flex;
    flex-direction: column;
  }
  .btn-stack > .btn {
    margin: 0 !important;
    border-radius: 0;
  }
  .btn-stack > .btn + .btn {
    border-top: 1px solid rgba(255, 255, 255, 0.45);
  }
  .btn-stack > .btn:first-child {
    border-top-left-radius: 10px;
    border-top-right-radius: 10px;
  }
  .btn-stack > .btn:last-child {
    border-bottom-left-radius: 10px;
    border-bottom-right-radius: 10px;
  }

  #faq{
      margin-top:0px;
      padding:10px;
  }

  .faq-list{
      max-width:900px;
      margin:40px auto 0;
  }

  .faq-item{
      background:#fff;
      border:1px solid #e5e7eb;
      border-radius:14px;
      margin-bottom:16px;
      overflow:hidden;
      transition:.25s;
  }

  .faq-item:hover{
      box-shadow:0 10px 25px rgba(0,0,0,.06);
  }

  .faq-item summary{
      cursor:pointer;
      list-style:none;
      padding:20px 24px;
      font-weight:700;
      font-size:17px;
      color:#1f3b8f;
      position:relative;
  }

  .faq-item summary::-webkit-details-marker{
      display:none;
  }

  .faq-item summary::after{
      content:"+";
      position:absolute;
      right:24px;
      top:50%;
      transform:translateY(-50%);
      font-size:24px;
      font-weight:700;
      transition:.2s;
  }

  .faq-item[open] summary::after{
      content:"–";
  }

  .faq-item p{
      padding:0 24px 22px;
      margin:0;
      line-height:1.8;
      color:#555;
  }
</style>

<section class="hero" id="home">
  <div class="hero-inner reveal reveal-scale">
    <img class="hero-marks" src="img/the_gifted_academy_color.png" alt="The Gifted Academy logo">
    <div class="hero-card">
      <h1><?php echo htmlspecialchars(SITE_NAME); ?></h1>
      <p><?php echo htmlspecialchars(SITE_TAGLINE); ?></p>
    </div>
  </div>
</section>

<div class="scroll-cta">
  <a href="#screening">
    Proceed to enrollment
    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <path d="M4 8l8 8 8-8" stroke="#FFCB2E" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </a>
</div>

<section class="section" id="how-it-works">
  <div class="section-head reveal">
    <span class="eyebrow">How it works</span>
    <h2>Four steps to enroll your child</h2>
    <p>Our team works with every family individually, so your child's exact needs are understood before their first day with us.</p>
  </div>

  <div class="steps">
    <div class="step reveal" style="--reveal-delay:0ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M35 88 C20 88 12 76 12 60 L12 40 a6 6 0 0 1 12 0 l0 14 a2 2 0 0 0 4 0 L28 24 a6 6 0 0 1 12 0 l0 26 a2 2 0 0 0 4 0 l0-8 a6 6 0 0 1 12 0 l0 8" fill="#FFCB2E"/>
      </svg>
      <h3>1. Screening</h3>
      <p>Share a bit about your child so we can recommend the right support level and classroom fit.</p>
    </div>
    <div class="step reveal" style="--reveal-delay:90ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <circle cx="50" cy="50" r="34" fill="#FFE499"/>
        <path d="M32 50 l12 0 M50 32 l0 36 M50 50 l14 -10" stroke="#114BB8" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <h3>2. Evaluation appointment</h3>
      <p>Book a time for our team to meet your child and confirm the right support plan.</p>
    </div>
    <div class="step reveal" style="--reveal-delay:180ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M65 88 C80 88 88 76 88 60 L88 40 a6 6 0 0 0-12 0 l0 14 a2 2 0 0 1-4 0 L72 24 a6 6 0 0 0-12 0 l0 26 a2 2 0 0 1-4 0 l0-8 a6 6 0 0 0-12 0 l0 8" fill="#114BB8"/>
      </svg>
      <h3>3. Enrollment form</h3>
      <p>Complete our enrollment form with student, parent/guardian, and support-needs details.</p>
    </div>
    <div class="step reveal" style="--reveal-delay:270ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <circle cx="50" cy="50" r="34" fill="#FFE499"/>
        <path d="M35 51l10 10 20-22" stroke="#114BB8" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <h3>4. Confirmation</h3>
      <p>Our admissions team reviews your submission and reaches out within 2 business days.</p>
    </div>
  </div>

  <div style="text-align:center;" class="reveal">
    <a class="btn btn-primary js-enroll-link" href="#enrollment">Enroll Now</a>
  </div>
</section>

<section class="section" id="screening">
  <div class="section-head reveal">
    <span class="eyebrow">Before you enroll</span>
    <h2>What to expect from screening</h2>
    <p>Screening helps us understand your child before their first day, so their classroom, teachers, and support plan are ready for them.</p>
  </div>

  <div class="steps">
    <div class="step reveal" style="--reveal-delay:0ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M35 88 C20 88 12 76 12 60 L12 40 a6 6 0 0 1 12 0 l0 14 a2 2 0 0 0 4 0 L28 24 a6 6 0 0 1 12 0 l0 26 a2 2 0 0 0 4 0 l0-8 a6 6 0 0 1 12 0 l0 8" fill="#FFCB2E"/>
      </svg>
      <h3>Share your child's story</h3>
      <p>Diagnosis, therapies, communication style, sensory needs — the more we know, the better we can support.</p>
    </div>
    <div class="step reveal" style="--reveal-delay:90ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M65 88 C80 88 88 76 88 60 L88 40 a6 6 0 0 0-12 0 l0 14 a2 2 0 0 1-4 0 L72 24 a6 6 0 0 0-12 0 l0 26 a2 2 0 0 1-4 0 l0-8 a6 6 0 0 0-12 0 l0 8" fill="#114BB8"/>
      </svg>
      <h3>Book your appointment</h3>
      <p>Right after screening, you'll pick a date and time for an evaluation with our admissions coordinator.</p>
    </div>
    <div class="step reveal" style="--reveal-delay:180ms;">
      <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <circle cx="50" cy="50" r="34" fill="#FFE499"/>
        <path d="M35 51l10 10 20-22" stroke="#114BB8" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      <h3>Ready to enroll</h3>
      <p>Once screening and your appointment are booked, you'll be able to complete enrollment below.</p>
    </div>
  </div>

</section>

<section class="section" id="enrollment">
  <div class="section-head reveal">
    <span class="eyebrow">Enrollment</span>
    <h2>Enroll your child at <?php echo htmlspecialchars(SITE_NAME); ?></h2>
    <p>Fields marked <strong>*</strong> are required. Some fields below were already collected during screening or your appointment booking and are locked to keep your information consistent.</p>
  </div>

  <div class="wizard-progress reveal" id="wizardProgress">
    <div class="wizard-progress-step" data-step="screening"><span class="wizard-progress-num">1</span> Screening</div>
    <div class="wizard-progress-step" data-step="appointment"><span class="wizard-progress-num">2</span> Appointment</div>
    <div class="wizard-progress-step" data-step="enroll"><span class="wizard-progress-num">3</span> Enrollment</div>
  </div>

  <div class="form-shell reveal">
    <?php if (!empty($errors)): ?>
      <div class="error-box">
        <strong>Please fix the following before submitting:</strong>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?php echo htmlspecialchars($e); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- STEP 1: Screening -->
    <div class="wizard-step" id="step-screening" data-step="screening">
      <div id="screeningAlert" class="alert alert-error" hidden></div>

      <form id="wizardScreeningForm" action="screening.php" method="post" novalidate>
        <h3 class="wizard-step-title">Child Information</h3>
        <div class="field-grid">
          <div class="field">
            <label for="firstName">Child's First Name *</label>
            <input type="text" id="firstName" name="firstName" required>
          </div>
          <div class="field">
            <label for="lastName">Child's Last Name *</label>
            <input type="text" id="lastName" name="lastName" required>
          </div>
          <div class="field">
            <label for="birthdate">Child's Date of Birth *</label>
            <input type="text" id="birthdate" name="birthdate" placeholder="mm/dd/yy" required>
          </div>
        </div>

        <h3 class="wizard-step-title">What kind of disability does your child have?</h3>
        <p class="field-hint">Select all that apply.</p>
        <div class="checkbox-list">
          <label><input type="checkbox" name="disability[]" value="Autism Spectrum Disorder"> Autism Spectrum Disorder</label>
          <label><input type="checkbox" name="disability[]" value="Down Syndrome"> Down Syndrome</label>
          <label><input type="checkbox" name="disability[]" value="Intellectual Disability"> Intellectual Disability</label>
          <label><input type="checkbox" name="disability[]" value="Speech/Language Delay"> Speech/Language Delay</label>
          <label><input type="checkbox" name="disability[]" value="Hearing Impairment"> Hearing Impairment</label>
          <label><input type="checkbox" name="disability[]" value="Visual Impairment"> Visual Impairment</label>
          <label><input type="checkbox" name="disability[]" value="Learning Difficulty"> Learning Difficulty</label>
          <label><input type="checkbox" name="disability[]" value="Behavioral Concern"> Behavioral Concern</label>
          <label><input type="checkbox" name="disability[]" value="Physical Disability"> Physical Disability</label>
          <label><input type="checkbox" name="disability[]" value="Multiple Disabilities"> Multiple Disabilities</label>
          <label><input type="checkbox" id="disabilityOtherCheckbox" name="disability[]" value="Other"> Other</label>
        </div>
        <div class="field" id="otherDisabilityField" style="display:none;margin-top:14px;">
          <label for="disability_other">Please specify</label>
          <input type="text" id="disability_other" name="disability_other" placeholder="Tell us more about the disability">
        </div>

        <h3 class="wizard-step-title">Screening Questions</h3>
        <p class="field-hint">Choose one answer for each item.</p>
        <?php if (empty($wizardQuestions)): ?>
          <p class="field-hint">No screening questions are currently configured. Please contact the school.</p>
        <?php endif; ?>
        <div class="questions">
          <?php foreach ($wizardQuestions as $i => $q): ?>
          <label class="field full"><?php echo ($i + 1) . '. ' . htmlspecialchars($q['label']); ?>
            <select name="q_<?php echo (int) $q['id']; ?>" class="severity-select" required>
              <option value="">Select</option>
              <option value="0">None</option>
              <option value="1">Mild</option>
              <option value="2">Moderate</option>
              <option value="3">Severe</option>
            </select>
          </label>
          <?php endforeach; ?>
        </div>

        <div class="meter-box">
          <div class="meter-labels"><span>Mild</span><span>Moderate</span><span>Severe</span></div>
          <div class="meter"><div id="meterFill" class="meter-fill"></div></div>
          <p class="field-hint">
            Score: <span id="scoreValue">0</span> / <span id="scoreMax"><?php echo count($wizardQuestions) * 3; ?></span>
            &mdash; Level: <span id="severityLevel">Mild</span>
          </p>
        </div>

        <button type="submit" class="btn btn-primary" <?php echo empty($wizardQuestions) ? 'disabled' : ''; ?>>Continue to Appointment Booking</button>
      </form>
    </div>

    <div id="aboutus">
      <div class="section-head reveal">
        <span class="eyebrow">About us</span>
        <h2>Who we are</h2>
        <p>The Gifted Academy has supported learners with diverse needs for over a decade, pairing individualized care with a structured, judgment-free classroom environment.</p>
      </div>

      <div>
        <div class="step reveal" style="--reveal-delay:0ms;">
          <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M35 88 C20 88 12 76 12 60 L12 40 a6 6 0 0 1 12 0 l0 14 a2 2 0 0 0 4 0 L28 24 a6 6 0 0 1 12 0 l0 26 a2 2 0 0 0 4 0 l0-8 a6 6 0 0 1 12 0 l0 8" fill="#FFCB2E"/>
          </svg>
          <h3>Our Mission</h3>
          <p>To give every child, regardless of ability, a classroom where they are understood, supported, and set up to thrive.</p>
        </div>

        <div class="step reveal" style="--reveal-delay:90ms;">
          <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="50" cy="50" r="34" fill="#FFE499"/>
            <path d="M32 50 l12 0 M50 32 l0 36 M50 50 l14 -10" stroke="#114BB8" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <h3>Our Approach</h3>
          <p>Small class sizes, individualized support plans, and a team trained specifically in special education and therapy-informed teaching.</p>
        </div>

        <div class="step reveal" style="--reveal-delay:180ms;">
          <svg class="mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M65 88 C80 88 88 76 88 60 L88 40 a6 6 0 0 0-12 0 l0 14 a2 2 0 0 1-4 0 L72 24 a6 6 0 0 0-12 0 l0 26 a2 2 0 0 1-4 0 l0-8 a6 6 0 0 0-12 0 l0 8" fill="#114BB8"/>
          </svg>
          <h3>Our Team</h3>
          <p>Licensed special education teachers, therapists, and admissions staff who work with your family from screening all the way through enrollment.</p>
        </div>
      </div>
    </div>

    <!-- STEP 2: Appointment -->
    <div class="wizard-step<?php echo !$eligibleScreeningId ? ' locked' : ''; ?>" id="step-appointment" data-step="appointment">
      <div id="appointmentAlert" class="alert alert-error" hidden></div>
      <p id="wizardApptSummary" class="field-hint"></p>

      <form id="wizardAppointmentForm" action="appointment.php" method="post" novalidate>
        <input type="hidden" name="screening_id" id="wizardApptScreeningId" value="">

        <div class="field">
          <label for="appointmentDate">Preferred Date *</label>
          <input type="text" id="appointmentDate" name="appointmentDate" placeholder="mm/dd/yy" required>
          <span class="field-hint">We're closed on Sundays.</span>
        </div>

        <div class="field">
        <label for="appointmentTime">Preferred Time *</label>
        <input type="time" id="appointmentTime" name="appointmentTime" min="07:00" max="17:00" step="1800" required>
        <span class="field-hint" id="appointmentTimeHint">Mon&ndash;Fri: 7:00 AM&ndash;11:00 AM or 1:00 PM&ndash;5:00 PM. Saturday: 7:00 AM&ndash;11:00 AM only. Select a date first.</span>
      </div>

        <div class="field">
          <label>Parent / Guardian Name *</label>
          <div class="name-input-group">
            <input type="text" id="parentFirstName" name="parentFirstName" placeholder="First name" required>
            <input type="text" id="parentLastName" name="parentLastName" placeholder="Last name" required>
          </div>
        </div>

        <div class="field">
          <label for="contactNumber">Contact Number *</label>
          <div class="phone-input-group">
            <select id="contactNumber_cc" name="contactNumber_cc" class="phone-cc-select">
              <option value="63" selected>&#127477;&#127469; +63</option>
              <option value="1">&#127482;&#127480; +1</option>
              <option value="44">&#127468;&#127463; +44</option>
              <option value="61">&#127462;&#127482; +61</option>
              <option value="65">&#127480;&#127468; +65</option>
              <option value="81">&#127471;&#127477; +81</option>
              <option value="82">&#127472;&#127479; +82</option>
              <option value="971">&#127462;&#127466; +971</option>
              <option value="other">Other</option>
            </select>
            <input type="tel" id="contactNumber" name="contactNumber" inputmode="numeric"
                   maxlength="10" pattern="9[0-9]{9}"
                   title="Enter a 10-digit mobile number starting with 9 (e.g. 9171234567)"
                   placeholder="9171234567" value="9" required>
          </div>
          <label class="phone-landline-toggle" id="contactLandlineWrap" style="display:none;align-items:center;flex-direction:row;gap:8px;white-space:nowrap;">
            <input type="checkbox" id="contactNumber_landline" name="contactNumber_landline" value="1"
                   style="width:16px !important;height:16px !important;min-width:16px;flex:0 0 16px;margin:0;">
            <span>This is a landline number</span>
          </label>
          <span class="field-hint" id="contactNumber_hint" style="display:block;margin-top:4px;"></span>
        </div>

        <button type="submit" class="btn btn-primary">Continue to Enrollment</button>
      </form>
      <button type="button" class="secondary-btn" id="backToScreeningBtn">&larr; Back to Screening</button>
    </div>

    <!-- STEP 3: Enrollment -->
    <div class="wizard-step<?php echo !$eligibleScreeningId ? ' locked' : ''; ?>" id="step-enroll" data-step="enroll">
      <div class="enrollment-ready-banner" id="enrollmentReadyBanner">
        <span id="enrollmentReadyBannerText">Screening and evaluation appointment confirmed<?php echo $eligibleChildName !== '' ? ' for <strong>' . htmlspecialchars($eligibleChildName) . '</strong>' : ''; ?><?php echo $appointmentReference !== '' ? ' (Ref ' . htmlspecialchars($appointmentReference) . ')' : ''; ?>. Please complete enrollment below.</span>
      </div>

      <div class="wizard-step" id="step-form">
        <form action="submit.php" method="post">
          <input type="hidden" name="student_type" id="student_type_input" value="new" required>
          <input type="hidden" name="screening_id" id="enrollScreeningIdInput" value="<?php echo htmlspecialchars((string) $eligibleScreeningId); ?>">

          <div id="enrollment-entries">
            <div class="enrollment-entry" data-entry-index="0">
              <div class="entry-header">
                <h3 class="entry-title">Child 1</h3>
              </div>

              <fieldset>
                <legend>Student information</legend>
                <div class="field-grid">
                  <div class="field">
                    <label for="student_first_name_0">First name *</label>
                    <input type="text" id="student_first_name_0" name="entries[0][student_first_name]"
                           value="<?php echo lockedValue('student_first_name', $old, $screeningFirstName); ?>"
                           readonly class="field-locked" required>
                    <span class="field-hint">From your screening submission</span>
                  </div>
                  <div class="field">
                    <label for="student_last_name_0">Last name *</label>
                    <input type="text" id="student_last_name_0" name="entries[0][student_last_name]"
                           value="<?php echo lockedValue('student_last_name', $old, $screeningLastName); ?>"
                           readonly class="field-locked" required>
                    <span class="field-hint">From your screening submission</span>
                  </div>
                  <div class="field">
                    <label for="student_dob_display_0">Date of birth *</label>
                    <input type="text" id="student_dob_display_0"
                          value="<?php echo $eligibleChildDob !== '' ? htmlspecialchars(date('m/d/y', strtotime($eligibleChildDob))) : ''; ?>"
                          readonly class="field-locked">
                    <input type="hidden" id="student_dob_hidden_0" name="entries[0][student_dob]" value="<?php echo htmlspecialchars($eligibleChildDob); ?>" required>
                    <span class="field-hint">From your screening submission</span>
                  </div>
                  <div class="field">
                    <label for="screening_age_0">Age (from screening)</label>
                    <input type="text" id="screening_age_0"
                           value="<?php echo htmlspecialchars((string) $eligibleChildAge); ?>"
                           readonly class="field-locked">
                  </div>
                  <div class="field">
                    <label for="student_type_select_0">Applying as *</label>
                    <select id="student_type_select_0" name="entries[0][student_type_display]" data-role="student_type_select" required>
                      <option value="new" selected>New Student</option>
                      <option value="transferee">Transferee</option>
                    </select>
                    <input type="hidden" name="entries[0][student_type]" value="new" data-role="student_type_input">
                    <span class="field-hint">Select the option that applies, then attach records below if transferring.</span>
                  </div>
                  <div class="field">
                    <label for="student_gender_0">Gender *</label>
                    <select id="student_gender_0" name="entries[0][student_gender]" required>
                      <option value="">Choose gender</option>
                      <option value="Male" <?php echo (($old['student_gender'] ?? '') === 'Male') ? 'selected' : ''; ?>>Male</option>
                      <option value="Female" <?php echo (($old['student_gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
                    </select>
                  </div>
                  <div class="field">
                    <label for="grade_level_0">Grade level applying for *</label>
                    <select id="grade_level_0" name="entries[0][grade_level]" required>
                      <option value="">Select grade</option>
                      <?php foreach (['Pre-K','Kindergarten','Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6'] as $g): ?>
                        <option value="<?php echo $g; ?>" <?php echo (($old['grade_level'] ?? '') === $g) ? 'selected' : ''; ?>><?php echo $g; ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="field">
                    <label for="diagnosis_0">Diagnosis / IEP label *</label>
                    <input type="text" id="diagnosis_0" name="entries[0][diagnosis]"
                           value="<?php echo lockedValue('diagnosis', $old, $eligibleDisabilities); ?>"
                           readonly class="field-locked" required>
                    <span class="field-hint">From your screening submission</span>
                  </div>
                  <div class="field full">
                    <label for="support_needs_0">Support needs / accommodations *</label>
                    <textarea id="support_needs_0" name="entries[0][support_needs]" placeholder="Tell us about learning style, sensory needs, communication supports, therapies, etc." ><?php echo old('support_needs', $old); ?></textarea>
                  </div>
                </div>
              </fieldset>

              <fieldset class="transferee-only" hidden>
                <legend>Previous school records (transferees only)</legend>
                <div class="field-grid">
                  <div class="field full">
                    <label for="rec_transfer_0">Certificate of Transfer *</label>
                    <input type="file" id="rec_transfer_0" name="entries[0][rec_transfer]">
                  </div>
                  <div class="field full">
                    <label for="rec_report_card_0">Report Card (Form 138) *</label>
                    <input type="file" id="rec_report_card_0" name="entries[0][rec_report_card]">
                  </div>
                  <div class="field full">
                    <label for="rec_birth_cert_0">Birth Certificate *</label>
                    <input type="file" id="rec_birth_cert_0" name="entries[0][rec_birth_cert]">
                  </div>
                </div>
              </fieldset>

              <fieldset>
                <legend>Class schedule</legend>
                <div class="field-grid">
                  <div class="field full">
                    <label>Preferred class session *</label>
                    <div class="radio-group">
                      <label class="radio-option">
                        <input type="radio" name="entries[0][class_session]" value="morning"
                               <?php echo (($old['class_session'] ?? '') === 'morning') ? 'checked' : ''; ?> required>
                        Morning &mdash; 7:00 AM to 11:00 AM
                      </label>
                      <label class="radio-option">
                        <input type="radio" name="entries[0][class_session]" value="afternoon"
                               <?php echo (($old['class_session'] ?? '') === 'afternoon') ? 'checked' : ''; ?>>
                        Afternoon &mdash; 1:00 PM to 4:00 PM
                      </label>
                    </div>
                    <span class="field-hint">Specific subjects and time slots within your chosen session will be arranged by our admissions team.</span>
                  </div>
                </div>
              </fieldset>
            </div>
          </div>

          <template id="entry-template">
            <div class="enrollment-entry" data-entry-index="__INDEX__">
              <div class="entry-header">
                <h3 class="entry-title">Child __INDEX__</h3>
                <button type="button" class="btn-remove-entry">Remove this child</button>
              </div>

              <fieldset>
                <legend>Student information</legend>
                <div class="field-grid">
                  <div class="field">
                    <label for="student_first_name___INDEX__">First name *</label>
                    <input type="text" id="student_first_name___INDEX__" name="entries[__INDEX__][student_first_name]" required>
                  </div>
                  <div class="field">
                    <label for="student_last_name___INDEX__">Last name *</label>
                    <input type="text" id="student_last_name___INDEX__" name="entries[__INDEX__][student_last_name]" required>
                  </div>
                  <div class="field">
                    <label for="student_dob___INDEX__">Date of birth *</label>
                    <input type="date" id="student_dob___INDEX__" name="entries[__INDEX__][student_dob]" required>
                  </div>
                  <div class="field">
                    <label for="student_type_select___INDEX__">Applying as *</label>
                    <select id="student_type_select___INDEX__" name="entries[__INDEX__][student_type_display]" data-role="student_type_select" required>
                      <option value="new" selected>New Student</option>
                      <option value="transferee">Transferee</option>
                    </select>
                    <input type="hidden" name="entries[__INDEX__][student_type]" value="new" data-role="student_type_input">
                    <span class="field-hint">Select the option that applies, then attach records below if transferring.</span>
                  </div>
                  <div class="field">
                    <label for="student_gender___INDEX__">Gender *</label>
                    <select id="student_gender___INDEX__" name="entries[__INDEX__][student_gender]" required>
                      <option value="">Choose gender</option>
                      <option value="Male">Male</option>
                      <option value="Female">Female</option>
                    </select>
                  </div>
                  <div class="field">
                    <label for="grade_level___INDEX__">Grade level applying for *</label>
                    <select id="grade_level___INDEX__" name="entries[__INDEX__][grade_level]" required>
                      <option value="">Select grade</option>
                      <option value="Pre-K">Pre-K</option>
                      <option value="Kindergarten">Kindergarten</option>
                      <option value="Grade 1">Grade 1</option>
                      <option value="Grade 2">Grade 2</option>
                      <option value="Grade 3">Grade 3</option>
                      <option value="Grade 4">Grade 4</option>
                      <option value="Grade 5">Grade 5</option>
                      <option value="Grade 6">Grade 6</option>
                    </select>
                  </div>
                  <div class="field">
                    <label for="diagnosis___INDEX__">Diagnosis / IEP label *</label>
                    <input type="text" id="diagnosis___INDEX__" name="entries[__INDEX__][diagnosis]" required>
                  </div>
                  <div class="field full">
                    <label for="support_needs___INDEX__">Support needs / accommodations *</label>
                    <textarea id="support_needs___INDEX__" name="entries[__INDEX__][support_needs]" placeholder="Tell us about learning style, sensory needs, communication supports, therapies, etc."></textarea>
                  </div>
                </div>
                <p class="field-hint entry-unscreened-note">This child hasn't completed screening in this session yet. Our admissions team will confirm eligibility separately after reviewing this submission.</p>
              </fieldset>

              <fieldset class="transferee-only" hidden>
                <legend>Previous school records (transferees only)</legend>
                <div class="field-grid">
                  <div class="field full">
                    <label for="rec_transfer___INDEX__">Certificate of Transfer *</label>
                    <input type="file" id="rec_transfer___INDEX__" name="entries[__INDEX__][rec_transfer]">
                  </div>
                  <div class="field full">
                    <label for="rec_report_card___INDEX__">Report Card (Form 138) *</label>
                    <input type="file" id="rec_report_card___INDEX__" name="entries[__INDEX__][rec_report_card]">
                  </div>
                  <div class="field full">
                    <label for="rec_birth_cert___INDEX__">Birth Certificate *</label>
                    <input type="file" id="rec_birth_cert___INDEX__" name="entries[__INDEX__][rec_birth_cert]">
                  </div>
                </div>
              </fieldset>

              <fieldset>
                <legend>Class schedule</legend>
                <div class="field-grid">
                  <div class="field full">
                    <label>Preferred class session *</label>
                    <div class="radio-group">
                      <label class="radio-option">
                        <input type="radio" name="entries[__INDEX__][class_session]" value="morning" required>
                        Morning &mdash; 7:00 AM to 11:00 AM
                      </label>
                      <label class="radio-option">
                        <input type="radio" name="entries[__INDEX__][class_session]" value="afternoon">
                        Afternoon &mdash; 1:00 PM to 4:00 PM
                      </label>
                    </div>
                    <span class="field-hint">Specific subjects and time slots within your chosen session will be arranged by our admissions team.</span>
                  </div>
                </div>
              </fieldset>
            </div>
          </template>

          <script>
          document.addEventListener('DOMContentLoaded', function () {
            var container = document.getElementById('enrollment-entries');
            var template = document.getElementById('entry-template');
            var addBtn = document.getElementById('btn-add-entry');
            var nextIndex = 1; // index 0 (the screened child) is already in the DOM

            function wireTransferee(entryEl) {
              var typeSelect = entryEl.querySelector('[data-role="student_type_select"]');
              var typeInput = entryEl.querySelector('[data-role="student_type_input"]');
              var transferee = entryEl.querySelector('.transferee-only');
              function sync() {
                if (!typeSelect || !transferee) return;
                var isTransferee = typeSelect.value === 'transferee';
                transferee.hidden = !isTransferee;
                if (typeInput) typeInput.value = typeSelect.value;
                transferee.querySelectorAll('input[type="file"]').forEach(function (input) {
                  if (isTransferee) {
                    input.setAttribute('required', 'required');
                  } else {
                    input.removeAttribute('required');
                    input.value = '';
                  }
                });
              }
              if (typeSelect) {
                typeSelect.addEventListener('change', sync);
                sync();
              }
            }

            function wireRemove(entryEl) {
              var removeBtn = entryEl.querySelector('.btn-remove-entry');
              if (!removeBtn) return;
              removeBtn.addEventListener('click', function () {
                entryEl.remove();
                renumberEntries();
              });
            }

            function renumberEntries() {
              container.querySelectorAll('.enrollment-entry').forEach(function (entryEl, i) {
                var title = entryEl.querySelector('.entry-title');
                if (title) title.textContent = 'Child ' + (i + 1);
              });
            }

            var firstEntry = container.querySelector('.enrollment-entry');
            if (firstEntry) wireTransferee(firstEntry);

            if (addBtn && template && container) {
              addBtn.addEventListener('click', function () {
                var fragment = template.content.cloneNode(true);
                var entryEl = fragment.querySelector('.enrollment-entry');
                var idx = nextIndex++;

                entryEl.setAttribute('data-entry-index', idx);
                entryEl.querySelectorAll('[name]').forEach(function (el) {
                  el.name = el.name.replace(/__INDEX__/g, idx);
                });
                entryEl.querySelectorAll('[id]').forEach(function (el) {
                  el.id = el.id.replace(/__INDEX__/g, idx);
                });
                entryEl.querySelectorAll('label[for]').forEach(function (el) {
                  el.setAttribute('for', el.getAttribute('for').replace(/__INDEX__/g, idx));
                });

                container.appendChild(entryEl);
                wireTransferee(entryEl);
                wireRemove(entryEl);
                renumberEntries();
                entryEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
              });
            }
          });
          </script>

          <style>
          .entry-header{display:flex;align-items:center;justify-content:space-between;margin:28px 0 4px;}
          .entry-title{font-size:17px;color:var(--ink,#1c2333);margin:0;}
          .btn-remove-entry{background:#fdeceb;color:#c0392b;border:1px solid #f3c6c2;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;}
          .btn-remove-entry:hover{background:#fbdedb;}
          .entry-unscreened-note{margin-top:10px;color:#a06a10;background:#fff6e5;border:1px solid #f0dba6;padding:8px 12px;border-radius:8px;}
          .enrollment-entry + .enrollment-entry{border-top:2px dashed #e3e8f4;padding-top:6px;margin-top:12px;}
          .btn-success{background:#1e9e50;color:#fff;border:none;margin-bottom:14px}
          .btn-success:hover{background:#178042}
          </style>

          <fieldset>
            <legend>Parent / guardian information</legend>
            <div class="field-grid">
              <div class="field">
                <label for="parent_name">Full name *</label>
                <input type="text" id="parent_name" name="parent_name"
                       value="<?php echo lockedValue('parent_name', $old, $eligibleParentName); ?>"
                       required>
                <span class="field-hint">Pre-filled from your appointment booking, if available</span>
              </div>
              <div class="field">
                <label for="relationship">Relationship to student *</label>
                <select id="relationship" name="relationship" required>
                  <option value="">Select relationship</option>
                  <?php foreach (['Mother','Father','Guardian','Other'] as $r): ?>
                    <option value="<?php echo $r; ?>" <?php echo (($old['relationship'] ?? '') === $r) ? 'selected' : ''; ?>><?php echo $r; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
             
              <div class="field">
                <label for="phone">Phone number *</label>
                <div class="phone-input-group" id="phoneInputGroup" style="display:flex!important;flex-direction:row!important;flex-wrap:nowrap!important;gap:8px;align-items:stretch;width:100%;">
                  <select id="phone_cc" name="phone_cc" class="phone-cc-select" style="flex:0 0 110px!important;width:110px!important;max-width:110px;box-sizing:border-box;">
                    <option value="63" selected>&#127477;&#127469; +63</option>
                    <option value="1">&#127482;&#127480; +1</option>
                    <option value="44">&#127468;&#127463; +44</option>
                    <option value="61">&#127462;&#127482; +61</option>
                    <option value="65">&#127480;&#127468; +65</option>
                    <option value="81">&#127471;&#127477; +81</option>
                    <option value="82">&#127472;&#127479; +82</option>
                    <option value="971">&#127462;&#127466; +971</option>
                    <option value="other">Other</option>
                  </select>
                  <input type="tel" id="phone" name="phone" inputmode="numeric"
                         maxlength="10" pattern="9[0-9]{9}"
                         title="Enter a 10-digit mobile number starting with 9 (e.g. 9171234567)"
                         placeholder="9171234567" data-phone
                         style="flex:1 1 auto!important;width:auto!important;min-width:0;box-sizing:border-box;"
                         value="<?php
                           $rawParentPhone = normalizePhone(trim($old['phone'] ?? '') !== '' ? $old['phone'] : $eligibleParentPhone);
                           if (strlen($rawParentPhone) === 11 && $rawParentPhone[0] === '0') {
                               $rawParentPhone = substr($rawParentPhone, 1);
                           }
                           echo htmlspecialchars($rawParentPhone);
                         ?>"
                         required>
                </div>
                <label class="phone-landline-toggle" id="phoneLandlineWrap" style="display:none;align-items:center;flex-direction:row;gap:8px;white-space:nowrap;">
                  <input type="checkbox" id="phone_landline" name="phone_landline" value="1"
                         style="width:16px !important;height:16px !important;min-width:16px;flex:0 0 16px;margin:0;">
                  <span>This is a landline number</span>
                </label>
                <span class="field-hint" id="phone_hint" style="display:block;margin-top:4px;"></span>
              </div>

              <div class="field full">
                <label class="address-legend">Home address *</label>
              </div>
              <div class="field">
                <label for="addr_unit_building">Room/Floor/Unit No. &amp; Building Name</label>
                <input type="text" id="addr_unit_building" name="addr_unit_building"
                       placeholder="e.g. Unit 4B, Sunrise Building"
                       value="<?php echo old('addr_unit_building', $old); ?>">
              </div>
              <div class="field">
                <label for="addr_house_lot">House / Lot &amp; Block No. *</label>
                <input type="text" id="addr_house_lot" name="addr_house_lot"
                       placeholder="e.g. Lot 12, Block 3"
                       value="<?php echo old('addr_house_lot', $old); ?>" required>
              </div>
              <div class="field">
                <label for="addr_street">Street *</label>
                <input type="text" id="addr_street" name="addr_street"
                       value="<?php echo old('addr_street', $old); ?>" required>
              </div>
              <div class="field">
                <label for="addr_subdivision">Subdivision</label>
                <input type="text" id="addr_subdivision" name="addr_subdivision"
                       value="<?php echo old('addr_subdivision', $old); ?>">
              </div>
              <div class="field full">
                <label>Region *</label>
                <div class="radio-group address-region-toggle">
                  <label class="radio-option">
                    <input type="radio" id="addr_region_ncr" name="addr_region_type" value="metro_manila"
                           <?php echo (($old['addr_region_type'] ?? 'metro_manila') === 'metro_manila') ? 'checked' : ''; ?>>
                    Metro Manila
                  </label>
                  <label class="radio-option">
                    <input type="radio" id="addr_region_province" name="addr_region_type" value="province"
                           <?php echo (($old['addr_region_type'] ?? '') === 'province') ? 'checked' : ''; ?>>
                    Province
                  </label>
                </div>
              </div>
              <div class="field full" id="addr_province_wrap" hidden>
                <label for="addr_province">Province *</label>
                <select id="addr_province" name="addr_province">
                  <option value="">Select Province</option>
                </select>
              </div>
              <div class="field full">
                <label for="addr_city">City/Municipality *</label>
                <select id="addr_city" name="addr_city" required disabled>
                  <option value="">Loading...</option>
                </select>
              </div>
              <div class="field full">
                <label for="addr_barangay">Barangay *</label>
                <select id="addr_barangay" name="addr_barangay" required disabled>
                  <option value="">Select Barangay</option>
                </select>
              </div>
              <div class="field">
                <label for="addr_postal">Postal Code *</label>
                <input type="text" id="addr_postal" name="addr_postal" inputmode="numeric" maxlength="4"
                       pattern="[0-9]{4}" title="Enter a 4-digit postal code" data-postal
                       value="<?php echo old('addr_postal', $old); ?>" required>
                <span class="field-hint" id="addr_postal_hint">Enter your 4-digit postal code.</span>
              </div>
              <input type="hidden" id="address" name="address" value="<?php echo old('address', $old); ?>">
            </div>
          </fieldset>

          <fieldset>
            <legend>Emergency contact</legend>

            <div class="field-grid">

              <div class="field">
                <label for="emergency_phone">Contact phone *</label>

                <div class="phone-input-group" id="emergencyPhoneGroup">
                  <select id="emergency_phone_cc" name="emergency_phone_cc" class="phone-cc-select">
                    <option value="63" selected>&#127477;&#127469; +63</option>
                    <option value="1">&#127482;&#127480; +1</option>
                    <option value="44">&#127468;&#127463; +44</option>
                    <option value="61">&#127462;&#127482; +61</option>
                    <option value="65">&#127480;&#127468; +65</option>
                    <option value="81">&#127471;&#127477; +81</option>
                    <option value="82">&#127472;&#127479; +82</option>
                    <option value="971">&#127462;&#127466; +971</option>
                    <option value="other">Other</option>
                  </select>

                  <input
                    type="tel"
                    id="emergency_phone"
                    name="emergency_phone"
                    inputmode="numeric"
                    maxlength="10"
                    pattern="9[0-9]{9}"
                    title="Enter a 10-digit mobile number starting with 9 (e.g. 9171234567)"
                    placeholder="9171234567"
                    value="<?php echo htmlspecialchars((trim($old['emergency_phone'] ?? '') !== '') ? $old['emergency_phone'] : '9'); ?>"
                    required>
                </div>

                <label class="phone-landline-toggle"
                      id="emergencyLandlineWrap"
                      style="display:none;align-items:center;flex-direction:row;gap:8px;white-space:nowrap;">
                  <input
                    type="checkbox"
                    id="emergency_phone_landline"
                    name="emergency_phone_landline"
                    value="1"
                    style="width:16px!important;height:16px!important;min-width:16px;flex:0 0 16px;margin:0;">
                  <span>This is a landline number</span>
                </label>

                <span class="field-hint" id="emergency_phone_hint"></span>
              </div>

              <div class="field">
                <label for="emergency_name">Contact name *</label>
                <input
                  type="text"
                  id="emergency_name"
                  name="emergency_name"
                  value="<?php echo old('emergency_name', $old); ?>"
                  required>
              </div>

            </div>
          </fieldset>

          <style>
          .phone-input-group{display:flex;gap:8px;width:100%}
          .field .phone-input-group select.phone-cc-select{flex:0 0 110px;width:110px!important;max-width:110px;box-sizing:border-box;background:var(--paper-soft,#f1f3f9);border:1px solid #e3e8f4;border-radius:10px;padding:0 10px;font-size:14px;font-family:'Inter',sans-serif}
          .field .phone-input-group input[type="tel"]{flex:1 1 auto;width:auto!important;min-width:0;box-sizing:border-box}
          .field .phone-landline-toggle{display:none;align-items:center;gap:8px;margin-top:8px;font-size:13px;font-weight:500;color:#7b87a8;cursor:pointer;white-space:nowrap}
          .field .phone-landline-toggle.visible{display:inline-flex}
          .field .phone-landline-toggle input[type="checkbox"]{width:16px!important;height:16px!important;flex:0 0 auto;margin:0}

          #emergencyPhoneGroup{
            display:flex!important;
            flex-direction:row!important;
            flex-wrap:nowrap!important;
            gap:8px!important;
            width:100%!important;
          }
          #emergency_phone_cc{
            flex:0 0 110px!important;
            width:110px!important;
            max-width:110px!important;
          }
          #emergency_phone{
            flex:1 1 auto!important;
            width:auto!important;
            min-width:0!important;
          }
          </style>

          <script>
          (function () {
            const ccSelect = document.getElementById('emergency_phone_cc');
            const phoneInput = document.getElementById('emergency_phone');
            const landlineWrap = document.getElementById('emergencyLandlineWrap');
            const landlineCheck = document.getElementById('emergency_phone_landline');
            const phoneHint = document.getElementById('emergency_phone_hint');

            function isMobileMode() {
              return ccSelect.value === '63' && !landlineCheck.checked;
            }

            // FIXED: no longer force-injects a leading "9" on every keystroke.
            // Previously this made it impossible to clear the field or type
            // a number that didn't already start with 9 (e.g. pasting a full
            // 11-digit number like 09171234567). Now it just strips non-digits
            // and caps the length — the "starts with 9" rule is still enforced
            // by the pattern attribute at submit time.
            function normalizeMobileValue() {
              if (!isMobileMode()) return;
              var digits = phoneInput.value.replace(/\D/g, '');
              phoneInput.value = digits.slice(0, 10);
            }

            function applyRules(isInitial) {
              const isPH = ccSelect.value === '63';
              const isLandline = isPH && landlineCheck.checked;

              landlineWrap.classList.toggle('visible', isPH);
              landlineWrap.style.display = isPH ? 'inline-flex' : 'none';
              if (!isPH) landlineCheck.checked = false;

              if (isPH && !isLandline) {
                // PH mobile: 10 digits, must start with 9 (e.g. 9171234567)
                phoneInput.setAttribute('pattern', '9[0-9]{9}');
                phoneInput.setAttribute('maxlength', '10');
                phoneInput.setAttribute('placeholder', '9171234567');
                phoneInput.setAttribute('title', 'Enter a 10-digit mobile number starting with 9 (e.g. 9171234567)');
                if (phoneHint) phoneHint.textContent = 'Mobile format: 10 digits starting with 9 (e.g. 9171234567).';
              } else if (isPH && isLandline) {
                // PH landline: area code + local number, 7-9 digits total, no leading 0/9 requirement
                phoneInput.setAttribute('pattern', '[1-8][0-9]{6,8}');
                phoneInput.setAttribute('maxlength', '9');
                phoneInput.setAttribute('placeholder', '8XXXXXXX (area code + number)');
                phoneInput.setAttribute('title', 'Enter a 7-9 digit landline number, including area code, without the leading 0');
                if (phoneHint) phoneHint.textContent = 'Landline format: area code + number, 7-9 digits total, no leading 0 (e.g. 88123456 for Manila).';
              } else {
                // Any other country: loose digits-only validation
                phoneInput.setAttribute('pattern', '[0-9]{4,14}');
                phoneInput.setAttribute('maxlength', '14');
                phoneInput.setAttribute('placeholder', 'Number without country code');
                phoneInput.setAttribute('title', 'Enter a valid phone number (digits only, no country code)');
                if (phoneHint) phoneHint.textContent = 'Enter the number only, without the country code, digits only.';
              }

              // FIXED: no longer force-fills "9" or wipes user input when
              // switching country/landline mode unnecessarily — only reformat
              // (strip disallowed chars / trim length) on non-initial changes,
              // instead of clearing the whole field.
              if (isInitial) {
                normalizeMobileValue();
              } else {
                var digits = phoneInput.value.replace(/\D/g, '');
                var max = parseInt(phoneInput.getAttribute('maxlength'), 10) || 14;
                phoneInput.value = digits.slice(0, max);
              }
            }

            phoneInput.addEventListener('input', normalizeMobileValue);
            ccSelect.addEventListener('change', function () { applyRules(false); });
            landlineCheck.addEventListener('change', function () { applyRules(false); });
            applyRules(true);
          })();
          </script>

          <fieldset>
            <legend>Parental consent</legend>
            <label class="consent-check">
              <input type="checkbox" id="consent_check_1" name="consent_data" value="1" required>
              I consent to the collection and processing of my child's personal and health-related information for enrollment purposes.
            </label>
            <label class="consent-check">
              <input type="checkbox" id="consent_check_2" name="consent_screening" value="1" required>
              I confirm the information provided during screening and this enrollment form is accurate to the best of my knowledge.
            </label>
          </fieldset>

          <fieldset>
            <legend>Anything else?</legend>
            <div class="field full">
              <textarea name="additional_notes" placeholder="Notes for our admissions team"><?php echo old('additional_notes', $old); ?></textarea>
            </div>
          </fieldset>

          <div class="btn-stack">
            <button type="button" id="btn-add-entry" class="btn btn-primary btn-block btn-success">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px;margin-right:6px;">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
              Add another enrollment
            </button>

            <button type="button" id="btn-toggle-account" class="btn btn-primary btn-block btn-yellow-account">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px;margin-right:6px;">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              Create student account
            </button>

            <div id="student-account-panel" class="account-panel" hidden>
              <h3 class="account-panel-title">Create Student Account</h3>
              <p class="field-hint">This creates a login the student can use to access their portal later. It's separate from the enrollment submission above.</p>
              <div class="field-grid">
                <div class="field">
                  <label for="acct_first_name">First Name *</label>
                  <input type="text" id="acct_first_name" name="acct_first_name" placeholder="Ale">
                </div>
                <div class="field">
                  <label for="acct_last_name">Last Name *</label>
                  <input type="text" id="acct_last_name" name="acct_last_name" placeholder="Rivera">
                </div>
                <div class="field">
                  <label for="acct_student_id">Student ID</label>
                  <input type="text" id="acct_student_id" name="acct_student_id" readonly class="field-locked" value="Generated on submit">
                  <span class="field-hint">Automatically generated — you don't need to fill this in.</span>
                </div>
                <div class="field">
                  <label for="acct_school_email">School Email *</label>
                  <input type="email" id="acct_school_email" name="acct_school_email" placeholder="a.rivera@oakridge.edu">
                </div>
                <div class="field">
                  <label for="acct_password">Password *</label>
                  <input type="password" id="acct_password" name="acct_password" minlength="8" placeholder="At least 8 characters">
                </div>
              </div>
              <div id="account-create-status" class="account-status" role="status"></div>
              <button type="button" id="btn-create-account-submit" class="btn btn-primary">Create Account</button>
            </div>

            <button type="submit" id="btn-submit-enrollment" class="btn btn-primary btn-block">Submit enrollment</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- FAQ SECTION -->
<section id="faq" class="section">
    <div class="section-head reveal">
        <span class="eyebrow">Frequently Asked Questions</span>
        <h2>Have questions?</h2>
        <p>Here are answers to the questions we receive most often from parents and guardians.</p>
    </div>

    <div class="faq-list">

        <details class="faq-item" open>
            <summary>Who can enroll at The Gifted Academy?</summary>
            <p>
                We welcome children with diverse learning needs, including those with developmental,
                behavioral, communication, and learning differences. Every applicant first undergoes
                our screening and evaluation process to determine the most appropriate educational support.
            </p>
        </details>

        <details class="faq-item">
            <summary>Why is screening required before enrollment?</summary>
            <p>
                Screening helps our specialists understand your child's strengths, learning profile,
                and support needs. This allows us to recommend the most suitable placement and services.
            </p>
        </details>

        <details class="faq-item">
            <summary>Can I enroll more than one child?</summary>
            <p>
                Yes. Use the <strong>Add another enrollment</strong> button to include additional children
                in the same submission.
            </p>
        </details>

        <details class="faq-item">
            <summary>Do transferees need additional documents?</summary>
            <p>
                Yes. Transferee students are required to submit their Certificate of Transfer,
                Report Card (Form 138), and Birth Certificate during enrollment.
            </p>
        </details>

        <details class="faq-item">
            <summary>Can I change my preferred class schedule later?</summary>
            <p>
                Yes. Session preferences help us with planning, but final schedules are confirmed
                by the admissions team after enrollment.
            </p>
        </details>

        <details class="faq-item">
            <summary>Will my personal information remain confidential?</summary>
            <p>
                Yes. All information collected during screening, appointments, and enrollment is
                handled securely and used only for admissions, educational planning, and student support.
            </p>
        </details>

        <details class="faq-item">
            <summary>What happens after I submit my enrollment?</summary>
            <p>
                Our admissions team will review your submission and contact you regarding document
                verification, payment instructions (if applicable), and your child's official class schedule.
            </p>
        </details>

    </div>
</section>

<style>
.field-invalid{border-color:#e02424!important;box-shadow:0 0 0 1px #e02424}
.enrollment-gate{text-align:center;padding:40px 20px}
.enrollment-gate h3{font-size:22px;color:var(--ink);margin-bottom:10px}
.enrollment-gate p{color:#5b6478;margin:0 auto 20px;max-width:480px}
.enrollment-ready-banner{background:#eaf6ec;border:1px solid #79b98a;color:#1e5631;padding:14px 18px;border-radius:10px;margin-bottom:24px;font-size:15px}
.field-locked{background:#f3f4f6;color:#444;cursor:not-allowed}
.field-hint{display:block;font-size:12px;color:#8a93a6;margin-top:4px}
.address-legend{font-weight:600;color:var(--ink,#1c2333);margin-bottom:-4px}
.address-region-toggle{flex-direction:row!important;gap:24px!important}
.address-region-toggle .radio-option{background:none;padding:0}
.radio-group{display:flex;flex-direction:column;gap:10px;margin-top:6px}
.radio-option{display:flex;align-items:center;gap:10px;background:var(--paper-soft,#f3f4f6);border-radius:12px;padding:12px 16px;font-size:14px;font-weight:500;cursor:pointer}
.radio-option input[type="radio"]{width:16px;height:16px;flex-shrink:0}
select:disabled{background:#f3f4f6;color:#8a93a6;cursor:not-allowed}
.btn-secondary{background:#e8ecf5;color:#114BB8;border:1px solid #cdd6ea;padding:0 16px;border-radius:8px;font-weight:600;white-space:nowrap}
.btn-secondary:disabled,.btn-block:disabled{opacity:.5;cursor:not-allowed}
.btn-danger{background:#e02424;color:#fff;border:none;margin-bottom:14px}
.btn-danger:hover{background:#c01e1e}
.account-panel{background:#f6f8fd;border:1px solid #e3e8f4;border-radius:12px;padding:20px;margin:0 0 14px;}
.account-panel-title{font-size:16px;color:var(--ink,#1c2333);margin:0 0 4px;}
.account-panel .btn-primary{width:auto;padding:0 22px;margin-top:10px;}
.account-status{font-size:13px;margin:10px 0 0;min-height:18px;}
.account-status.success{color:#1e5631;}
.account-status.error{color:#c0392b;}

.reveal{opacity:5;transform:translateY(32px);transition:opacity .7s cubic-bezier(.22,.9,.34,1),transform .7s cubic-bezier(.22,.9,.34,1);transition-delay:var(--reveal-delay,0ms);will-change:transform,opacity}
.reveal.reveal-visible{opacity:1;transform:translateY(0)}
.reveal-scale{transform:scale(.92) translateY(20px)}
.reveal-scale.reveal-visible{transform:scale(1) translateY(0)}
.hero-inner.reveal{transition-delay:100ms}
.step{transition:transform .25s ease,box-shadow .25s ease}
.step:hover{transform:translateY(-6px);box-shadow:0 16px 32px rgba(17,75,184,.12)}
.btn{position:relative;overflow:hidden;transition:transform .25s ease,box-shadow .25s ease,background .25s ease}
.btn:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(17,75,184,.25)}
.btn:active{transform:translateY(-1px) scale(.98)}
.btn::after{content:'';position:absolute;top:0;left:-60%;width:40%;height:100%;background:linear-gradient(120deg,transparent,rgba(255,255,255,.35),transparent);transform:skewX(-20deg);transition:left .6s ease;pointer-events:none}
.btn:hover::after{left:130%}
.scroll-cta a svg{animation:bob 1.8s ease-in-out infinite}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(5px)}}

@media (prefers-reduced-motion:reduce){
  .reveal,.step,.btn,.btn::after,.scroll-cta a svg{transition:none!important;animation:none!important}
  .reveal{opacity:1;transform:none}
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var revealEls = document.querySelectorAll('.reveal');

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('reveal-visible');
        observer.unobserve(entry.target);
      }
    });
  }, {
    threshold: 0.15,
    rootMargin: '0px 0px -60px 0px'
  });

  revealEls.forEach(function (el) { observer.observe(el); });

  var heroInner = document.querySelector('.hero-inner.reveal');
  if (heroInner) {
    requestAnimationFrame(function () {
      heroInner.classList.add('reveal-visible');
    });
    observer.unobserve(heroInner);
  }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // "Enroll Now" / nav "Enrollment" links just scroll to the wizard now —
  // the wizard itself (see the enrollment-wizard script below) decides
  // which of the 3 steps to show based on progress made this session.
  document.querySelectorAll('.js-enroll-link').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      document.getElementById('enrollment').scrollIntoView({ behavior: 'smooth' });
    });
  });

  document.querySelectorAll('input[data-phone]').forEach(function (input) {
    input.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
  });

  document.querySelectorAll('input[data-postal]').forEach(function (input) {
    input.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 4);
    });
  });

  var enrollmentForm = document.querySelector('#step-form form');
  if (enrollmentForm) {
    enrollmentForm.addEventListener('submit', function (e) {
      var fields = enrollmentForm.querySelectorAll('[required]');
      var valid = true;
      var firstInvalid = null;
      var checkedRadioGroups = {};

      fields.forEach(function (field) {
        if (field.disabled) return;
        var fieldValid;
        if (field.type === 'file') {
          fieldValid = field.files && field.files.length > 0;
        } else if (field.type === 'checkbox') {
          fieldValid = field.checked;
        } else if (field.type === 'radio') {
          if (checkedRadioGroups[field.name] === undefined) {
            var group = enrollmentForm.querySelectorAll('input[name="' + field.name + '"]');
            checkedRadioGroups[field.name] = Array.prototype.some.call(group, function (r) { return r.checked; });
          }
          fieldValid = checkedRadioGroups[field.name];
        } else if (field.hasAttribute('data-phone') || field.hasAttribute('data-postal')) {
          var expectedLen = field.hasAttribute('data-postal') ? 4 : 11;
          fieldValid = new RegExp('^\\d{' + expectedLen + '}$').test(field.value.trim());
        } else {
          fieldValid = field.value.trim() !== '';
        }

        if (!fieldValid) {
          valid = false;
          field.classList.add('field-invalid');
          if (!firstInvalid) firstInvalid = field;
        } else {
          field.classList.remove('field-invalid');
        }
      });

      if (!valid) {
        e.preventDefault();
        if (firstInvalid) {
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
          firstInvalid.focus({ preventScroll: true });
        }
      }
    });
  }
});
</script>

<script>
/*
 * Cascading Philippine address selectors (Metro Manila / Province -> City/Municipality -> Barangay).
 *
 * Every level (regions, provinces, Metro Manila cities/municipalities, province
 * cities/municipalities, barangays) is looked up live from the public PSGC API
 * (https://psgc.gitlab.io/api) — nothing is hardcoded, so the dropdowns always
 * reflect the current published PSGC data. If that API is ever unreachable, the
 * affected dropdown automatically falls back to a plain text input so the form
 * always stays usable.
 *
 * Postal code: left as a plain manual text field (4 digits), filled in by the applicant.
 */
document.addEventListener('DOMContentLoaded', function () {
  var PSGC_BASE = 'https://psgc.gitlab.io/api';

  // Resolved lazily from /regions/ (there's no fixed "NCR code" we can rely on staying
  // correct forever), then cached so we only look it up once per page load.
  var ncrRegionCodePromise = null;

  function findNCRRegionCode() {
    if (ncrRegionCodePromise) return ncrRegionCodePromise;
    ncrRegionCodePromise = fetchJSON(PSGC_BASE + '/regions/').then(function (regions) {
      var match = (regions || []).find(function (r) {
        // The live API splits this across two fields rather than one combined string,
        // e.g. { name: "NCR", regionName: "National Capital Region" } — check both.
        var shortName = itemName(r).toUpperCase();
        var longName = String(pick(r, ['regionName'])).toUpperCase();
        return shortName === 'NCR' || longName === 'NCR' ||
          shortName.indexOf('NATIONAL CAPITAL REGION') !== -1 ||
          longName.indexOf('NATIONAL CAPITAL REGION') !== -1 ||
          shortName.indexOf('(NCR)') !== -1 || longName.indexOf('(NCR)') !== -1;
      });
      if (!match) throw new Error('NCR region not found in /regions/ response');
      return itemCode(match);
    });
    return ncrRegionCodePromise;
  }

  var ncrRadio       = document.getElementById('addr_region_ncr');
  var provinceRadio  = document.getElementById('addr_region_province');
  var provinceWrap   = document.getElementById('addr_province_wrap');
  var provinceSelect = document.getElementById('addr_province');
  var citySelect      = document.getElementById('addr_city');
  var barangaySelect  = document.getElementById('addr_barangay');

  if (!ncrRadio || !provinceRadio || !provinceSelect || !citySelect || !barangaySelect) return;

  function pick(obj, keys) {
    for (var i = 0; i < keys.length; i++) {
      if (obj && obj[keys[i]] !== undefined && obj[keys[i]] !== null && obj[keys[i]] !== '') {
        return obj[keys[i]];
      }
    }
    return '';
  }
  function itemName(item) {
    return String(pick(item, ['name', 'regDesc', 'provDesc', 'distDesc', 'citymunDesc', 'brgyDesc', 'description', 'label']));
  }
  function itemCode(item) {
    return String(pick(item, ['code', 'regCode', 'provCode', 'distCode', 'citymunCode', 'brgyCode', 'psgc10DigitCode', 'id']));
  }
  function fillSelectFromApi(select, items, placeholder) {
    select.innerHTML = '';
    var opt0 = document.createElement('option');
    opt0.value = '';
    opt0.textContent = placeholder;
    select.appendChild(opt0);
    items
      .slice()
      .sort(function (a, b) { return itemName(a).localeCompare(itemName(b)); })
      .forEach(function (item) {
        var opt = document.createElement('option');
        opt.value = itemCode(item);
        opt.textContent = itemName(item);
        select.appendChild(opt);
      });
  }

  function fetchJSON(url) {
    return fetch(url).then(function (res) {
      if (!res.ok) throw new Error('PSGC request failed (' + res.status + '): ' + url);
      return res.json();
    });
  }

  function replaceWithTextInput(select, placeholder) {
    var input = document.createElement('input');
    input.type = 'text';
    input.id = select.id;
    input.name = select.name;
    if (select.hasAttribute('required')) input.setAttribute('required', 'required');
    input.placeholder = placeholder;
    select.parentNode.replaceChild(input, select);
    return input;
  }

  // If a field was previously downgraded to a plain text input (because a live
  // lookup failed), rebuild it back into a real <select> before we try to fill
  // it again. This keeps switching between Metro Manila and Province working
  // even if an earlier lookup for the other path had failed and degraded the field.
  function ensureSelect(current, onChange) {
    if (current.tagName === 'SELECT') return current;
    var sel = document.createElement('select');
    sel.id = current.id;
    sel.name = current.name;
    sel.required = true;
    current.parentNode.replaceChild(sel, current);
    if (onChange) sel.addEventListener('change', onChange);
    return sel;
  }

  function onCityChange() {
    if (this.value) loadBarangaysForCity(this.value, this.options[this.selectedIndex] ? this.options[this.selectedIndex].text : '');
  }

  function loadCitiesForNCR() {
    citySelect = ensureSelect(citySelect, onCityChange);
    citySelect.innerHTML = '<option value="">Loading...</option>';
    citySelect.disabled = true;
    findNCRRegionCode()
      .then(function (regionCode) {
        // Metro Manila's cities/municipalities aren't listed directly under the NCR
        // region — they're nested one level down, under NCR's 4 districts (1st-4th
        // District). Try the districts route first, and only fall back to asking the
        // region endpoint directly if this deployment has no district level.
        return fetchJSON(PSGC_BASE + '/regions/' + regionCode + '/districts/')
          .catch(function () { return []; })
          .then(function (districts) {
            districts = districts || [];
            if (districts.length === 0) {
              return fetchJSON(PSGC_BASE + '/regions/' + regionCode + '/cities-municipalities/');
            }
            return Promise.all(
              districts.map(function (d) {
                return fetchJSON(PSGC_BASE + '/districts/' + itemCode(d) + '/cities-municipalities/')
                  .catch(function () { return []; });
              })
            ).then(function (lists) {
              return [].concat.apply([], lists);
            });
          });
      })
      .then(function (cities) {
        if (!cities || cities.length === 0) throw new Error('No cities/municipalities found for NCR');
        fillSelectFromApi(citySelect, cities, 'Select City/Municipality');
        citySelect.disabled = false;
      })
      .catch(function (err) {
        console.warn('[address] Metro Manila city lookup failed (' + err.message + ') — switching City/Municipality to free-text entry.');
        citySelect = replaceWithTextInput(citySelect, 'City/Municipality');
      });
  }

  function loadProvinces() {
    provinceSelect.innerHTML = '<option value="">Loading...</option>';
    fetchJSON(PSGC_BASE + '/provinces/')
      .then(function (provinces) {
        fillSelectFromApi(provinceSelect, provinces, 'Select Province');
      })
      .catch(function (err) {
        console.warn('[address] Province lookup failed (' + err.message + ') — switching Province to free-text entry.');
        provinceSelect = replaceWithTextInput(provinceSelect, 'Province');
      });
  }

  function loadCitiesForProvince(provinceCode) {
    citySelect = ensureSelect(citySelect, onCityChange);
    citySelect.innerHTML = '<option value="">Loading...</option>';
    citySelect.disabled = true;
    fetchJSON(PSGC_BASE + '/provinces/' + provinceCode + '/cities-municipalities/')
      .then(function (cities) {
        fillSelectFromApi(citySelect, cities, 'Select City/Municipality');
        citySelect.disabled = false;
      })
      .catch(function (err) {
        console.warn('[address] City lookup failed for selected province (' + err.message + ') — switching City/Municipality to free-text entry.');
        citySelect = replaceWithTextInput(citySelect, 'City/Municipality');
      });
  }

  function loadBarangaysForCity(cityCode, cityName) {
    // Re-bind on every load since barangaySelect may be swapped out below (ensureSelect /
    // replaceWithTextInput both replace the element, dropping any previously attached listeners).
    barangaySelect = ensureSelect(barangaySelect, null);
    barangaySelect.innerHTML = '<option value="">Loading...</option>';
    barangaySelect.disabled = true;
    fetchJSON(PSGC_BASE + '/cities-municipalities/' + cityCode + '/barangays/')
      .then(function (barangays) {
        fillSelectFromApi(barangaySelect, barangays, 'Select Barangay');
        barangaySelect.disabled = false;
      })
      .catch(function (err) {
        console.warn('[address] Barangay lookup failed (' + err.message + ') — switching Barangay to free-text entry.');
        barangaySelect = replaceWithTextInput(barangaySelect, 'Barangay');
      });
  }

  function resetBarangay() {
    barangaySelect = ensureSelect(barangaySelect, null);
    barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
    barangaySelect.disabled = true;
  }

  function syncRegionType() {
    var isProvince = provinceRadio.checked;
    if (provinceWrap) {
      provinceWrap.hidden = !isProvince;
      provinceWrap.style.display = isProvince ? '' : 'none';
    }
    if (provinceSelect.tagName === 'SELECT') provinceSelect.required = isProvince;
    resetBarangay();

    if (isProvince) {
      citySelect = ensureSelect(citySelect, onCityChange);
      citySelect.innerHTML = '<option value="">Select a province first</option>';
      citySelect.disabled = true;
      loadProvinces();
    } else {
      loadCitiesForNCR();
    }
  }

  ncrRadio.addEventListener('change', syncRegionType);
  provinceRadio.addEventListener('change', syncRegionType);

  if (provinceSelect.tagName === 'SELECT') {
    provinceSelect.addEventListener('change', function () {
      resetBarangay();
      if (this.value) loadCitiesForProvince(this.value);
    });
  }

  citySelect.addEventListener('change', onCityChange);

  syncRegionType();

  // Combine the structured address fields into the single hidden "address" field
  // so the existing submit.php backend keeps working without any changes.
  var enrollmentFormEl = document.querySelector('#step-form form');
  var hiddenAddress = document.getElementById('address');
  if (enrollmentFormEl && hiddenAddress) {
    enrollmentFormEl.addEventListener('submit', function () {
      function textOf(el) {
        if (!el) return '';
        if (el.tagName === 'SELECT') {
          return el.options[el.selectedIndex] ? el.options[el.selectedIndex].textContent.trim() : '';
        }
        return el.value.trim();
      }
      var regionLabel = provinceRadio.checked ? textOf(provinceSelect) : 'Metro Manila';
      var parts = [
        textOf(document.getElementById('addr_unit_building')),
        textOf(document.getElementById('addr_house_lot')),
        textOf(document.getElementById('addr_street')),
        textOf(document.getElementById('addr_subdivision')),
        textOf(barangaySelect),
        textOf(citySelect),
        regionLabel,
        textOf(document.getElementById('addr_postal'))
      ].filter(function (p) { return p !== ''; });
      hiddenAddress.value = parts.join(', ');
    });
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var toggleBtn   = document.getElementById('btn-toggle-account');
  var panel       = document.getElementById('student-account-panel');
  var createBtn   = document.getElementById('btn-create-account-submit');
  var statusEl    = document.getElementById('account-create-status');
  var firstName   = document.getElementById('acct_first_name');
  var lastName    = document.getElementById('acct_last_name');
  var studentId   = document.getElementById('acct_student_id');
  var schoolEmail = document.getElementById('acct_school_email');
  var password    = document.getElementById('acct_password');

  if (!toggleBtn || !panel) return;

  toggleBtn.addEventListener('click', function () {
    panel.hidden = !panel.hidden;
    if (!panel.hidden) {
      panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });

  if (createBtn) {
    createBtn.addEventListener('click', function () {
      statusEl.textContent = '';
      statusEl.className = 'account-status';

      var errors = [];
      if (!firstName.value.trim()) errors.push('First name is required.');
      if (!lastName.value.trim()) errors.push('Last name is required.');
      if (!schoolEmail.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(schoolEmail.value.trim())) {
        errors.push('A valid school email is required.');
      }
      if (!password.value || password.value.length < 8) {
        errors.push('Password must be at least 8 characters.');
      }

      if (errors.length > 0) {
        statusEl.textContent = errors.join(' ');
        statusEl.className = 'account-status error';
        return;
      }

      createBtn.disabled = true;
      createBtn.textContent = 'Creating...';

      fetch('create_student_account.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          first_name: firstName.value.trim(),
          last_name: lastName.value.trim(),
          school_email: schoolEmail.value.trim(),
          password: password.value
        })
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          createBtn.disabled = false;
          createBtn.textContent = 'Create Account';

          if (data.success) {
            studentId.value = data.student_id;
            statusEl.textContent = 'Account created — Student ID: ' + data.student_id;
            statusEl.className = 'account-status success';
            if (window.Swal) {
              Swal.fire({
                icon: 'success',
                title: 'Student account created',
                html: 'Student ID: <strong>' + data.student_id + '</strong><br>School email: ' + schoolEmail.value.trim(),
                confirmButtonColor: '#114BB8'
              });
            }
          } else {
            statusEl.textContent = (data.errors || ['Something went wrong. Please try again.']).join(' ');
            statusEl.className = 'account-status error';
          }
        })
        .catch(function () {
          createBtn.disabled = false;
          createBtn.textContent = 'Create Account';
          statusEl.textContent = 'Something went wrong. Please try again.';
          statusEl.className = 'account-status error';
        });
    });
  }
});
</script>
<script>
(function () {
  var params = new URLSearchParams(window.location.search);
  if (params.get('logged_out') === '1') {
    Swal.fire({
      icon: 'success',
      title: 'Logged out',
      text: 'You have been logged out of the admin panel.',
      confirmButtonColor: '#114BB8'
    });
    params.delete('logged_out');
    var cleanUrl = window.location.pathname +
      (params.toString() ? '?' + params.toString() : '') +
      window.location.hash;
    window.history.replaceState({}, '', cleanUrl);
  }
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
(function () {
  var STEPS = ['screening', 'appointment', 'enroll'];

  var unlocked = {
    screening: true,
    appointment: <?php echo $eligibleScreeningId ? 'true' : 'false'; ?>,
    enroll: <?php echo $eligibleScreeningId ? 'true' : 'false'; ?>
  };
  var wizardScreeningId = <?php echo $eligibleScreeningId ? (int) $eligibleScreeningId : 'null'; ?>;

  var progressEls = {};
  document.querySelectorAll('.wizard-progress-step').forEach(function (el) {
    progressEls[el.dataset.step] = el;
    el.addEventListener('click', function () {
      showStep(el.dataset.step);
    });
  });
  var stepEls = {
    screening: document.getElementById('step-screening'),
    appointment: document.getElementById('step-appointment'),
    enroll: document.getElementById('step-enroll')
  };

  function furthestUnlockedBefore(step) {
    // If someone tries to jump to a locked step, send them to the latest
    // step they've actually unlocked instead.
    for (var i = STEPS.length - 1; i >= 0; i--) {
      if (unlocked[STEPS[i]]) return STEPS[i];
    }
    return 'screening';
  }

  function refreshLockState() {
    STEPS.forEach(function (s) {
      if (stepEls[s]) stepEls[s].classList.toggle('locked', !unlocked[s]);
    });
  }

  function showStep(step, opts) {
    if (!unlocked[step]) step = furthestUnlockedBefore(step);
    opts = opts || {};

    refreshLockState();

    STEPS.forEach(function (s) {
      var p = progressEls[s];
      if (!p) return;
      p.classList.remove('is-current', 'is-done');
      if (s === step) p.classList.add('is-current');
      else if (unlocked[s] && STEPS.indexOf(s) < STEPS.indexOf(step)) p.classList.add('is-done');
    });

    if (opts.scroll !== false && stepEls[step]) {
      stepEls[step].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (window.location.hash !== '#' + step && window.location.hash !== '#enrollment') {
      history.replaceState(null, '', '#' + step);
    }
  }

  function currentHashStep() {
    var h = (window.location.hash || '').replace('#', '');
    return STEPS.indexOf(h) !== -1 ? h : null;
  }

  window.addEventListener('hashchange', function () {
    var s = currentHashStep();
    if (s) showStep(s);
  });

  function showAlert(el, errors) {
    if (!el) return;
    el.innerHTML = '<strong>Please fix the following:</strong><ul>' +
      errors.map(function (e) { return '<li>' + escapeHtml(e) + '</li>'; }).join('') +
      '</ul>';
    el.hidden = false;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function hideAlert(el) {
    if (el) el.hidden = true;
  }

  function escapeHtml(s) {
    var div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  function submitViaAjax(form, onSuccess, alertEl) {
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) { submitBtn.disabled = true; }
    hideAlert(alertEl);

    fetch(form.getAttribute('action'), {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: new FormData(form)
    })
      .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        if (submitBtn) { submitBtn.disabled = false; }
        if (result.data && result.data.success) {
          onSuccess(result.data);
        } else {
          showAlert(alertEl, (result.data && result.data.errors) || ['Something went wrong. Please try again.']);
        }
      })
      .catch(function () {
        if (submitBtn) { submitBtn.disabled = false; }
        showAlert(alertEl, ['Something went wrong contacting the server. Please try again.']);
      });
  }

  function attachWizardSubmit(form, confirmTitle, onSuccess, alertEl) {
    if (!form) return;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }
      if (window.Swal) {
        Swal.fire({
          icon: 'question', title: confirmTitle,
          text: 'Please confirm the details you entered are correct before continuing.',
          showCancelButton: true, confirmButtonText: 'Yes, continue', cancelButtonText: 'Cancel',
          confirmButtonColor: '#114BB8'
        }).then(function (result) {
          if (result.isConfirmed) submitViaAjax(form, onSuccess, alertEl);
        });
      } else {
        submitViaAjax(form, onSuccess, alertEl);
      }
    });
  }

  var screeningForm = document.getElementById('wizardScreeningForm');
  if (screeningForm) {
    attachWizardSubmit(screeningForm, 'Submit screening?', function (data) {
        wizardScreeningId = data.screening_id;
        unlocked.appointment = true;

        document.getElementById('wizardApptScreeningId').value = data.screening_id;
        var summary = document.getElementById('wizardApptSummary');
        if (summary) {
          summary.innerHTML = 'Student: <strong>' + escapeHtml(data.child_name) + '</strong>' +
            ' &mdash; Age: <strong>' + escapeHtml(String(data.child_age)) + '</strong>' +
            ' &mdash; Support Level: <strong>' + escapeHtml(data.severity_level) + '</strong>';
        }

        setField('student_first_name_0', data.child_first);
        setField('student_last_name_0', data.child_last);
        setField('student_dob_hidden_0', data.child_dob);
        setField('diagnosis_0', data.disabilities);
        if (data.child_dob) {
          var d = new Date(data.child_dob + 'T00:00:00');
          if (!isNaN(d)) {
            var disp = document.getElementById('student_dob_display_0');
            if (disp) disp.value = (d.getMonth() + 1) + '/' + d.getDate() + '/' + String(d.getFullYear()).slice(-2);
          }
        }
        setField('screening_age_0', data.child_age);

        showStep('appointment');
      }, document.getElementById('screeningAlert'));
  }

  function setField(id, value) {
    var el = document.getElementById(id);
    if (el) el.value = value == null ? '' : value;
  }

  var appointmentForm = document.getElementById('wizardAppointmentForm');
  if (appointmentForm) {
    attachWizardSubmit(appointmentForm, 'Confirm appointment booking?', function (data) {
      unlocked.enroll = true;

      setField('enrollScreeningIdInput', data.screening_id);
      var bannerText = document.getElementById('enrollmentReadyBannerText');
      if (bannerText) {
        bannerText.innerHTML = 'Screening and evaluation appointment confirmed for <strong>' +
          escapeHtml(data.child_name) + '</strong> (Ref ' + escapeHtml(data.appointment_reference) + '). Please complete enrollment below.';
      }

      showStep('enroll');
    }, document.getElementById('appointmentAlert'));
  }

  var backToScreeningBtn = document.getElementById('backToScreeningBtn');
  if (backToScreeningBtn) {
    backToScreeningBtn.addEventListener('click', function () {
      showStep('screening');
    });
  }

  (function () {
    var otherCheckbox = document.getElementById('disabilityOtherCheckbox');
    var otherField = document.getElementById('otherDisabilityField');
    var otherInput = document.getElementById('disability_other');
    if (!otherCheckbox || !otherField) return;
    function sync() {
      if (otherCheckbox.checked) {
        otherField.style.display = '';
        otherInput.setAttribute('required', 'required');
      } else {
        otherField.style.display = 'none';
        otherInput.removeAttribute('required');
        otherInput.value = '';
      }
    }
    otherCheckbox.addEventListener('change', sync);
    sync();
  })();

  (function () {
    var selects = Array.prototype.slice.call(document.querySelectorAll('.severity-select'));
    var meterFill = document.getElementById('meterFill');
    var scoreValueEl = document.getElementById('scoreValue');
    var severityLevelEl = document.getElementById('severityLevel');
    if (!selects.length || !meterFill) return;
    function update() {
      var total = 0;
      selects.forEach(function (sel) { if (sel.value !== '') total += parseInt(sel.value, 10) || 0; });
      var max = selects.length * 3;
      scoreValueEl.textContent = total;
      meterFill.style.width = (max > 0 ? (total / max) * 100 : 0) + '%';
      var level = 'Mild';
      if (max > 0) {
        if (total <= max / 3) level = 'Mild';
        else if (total <= (max * 2) / 3) level = 'Moderate';
        else level = 'Severe';
      }
      severityLevelEl.textContent = level;
    }
    selects.forEach(function (sel) { sel.addEventListener('change', update); });
    update();
  })();

  // --- Auto-capitalize name fields (Steps 1 & 2) ---
  ['firstName', 'lastName', 'parentFirstName', 'parentLastName'].forEach(function (id) {
    var input = document.getElementById(id);
    if (!input) return;
    input.addEventListener('input', function () {
      if (this.value.length > 0) this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
    });
  });

  // --- Date pickers (Steps 1 & 2) ---
  if (window.flatpickr) {
    flatpickr('#birthdate', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'm/d/y', maxDate: 'today' });
    flatpickr('#appointmentDate', {
      dateFormat: 'Y-m-d', altInput: true, altFormat: 'm/d/y', minDate: 'today',
      disable: [function (date) { return date.getDay() === 0; }]
    });
  }
  
  (function () {
    var dateInput = document.getElementById('appointmentDate');
    var timeInput = document.getElementById('appointmentTime');
    var timeHint = document.getElementById('appointmentTimeHint');
    if (!dateInput || !timeInput) return;

    function windowsForDay(day) {
      if (day === 0) return [];
      if (day === 6) return [[420, 660]];
      return [[420, 660], [780, 1020]];
    }

    function describeDay(day) {
      if (day === 0) return 'We\u2019re closed on Sundays. Please choose another date.';
      if (day === 6) return 'Saturday hours: 7:00 AM \u2013 11:00 AM only.';
      return 'Mon\u2013Fri hours: 7:00 AM\u201311:00 AM or 1:00 PM\u20135:00 PM.';
    }

    function toMinutes(hhmm) {
      var p = hhmm.split(':');
      return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
    }

    function selectedDate() {
      if (!dateInput.value) return null;
      var d = new Date(dateInput.value + 'T00:00:00');
      return isNaN(d) ? null : d;
    }

    function updateHint() {
      if (!timeHint) return;
      var d = selectedDate();
      timeHint.textContent = d
        ? describeDay(d.getDay())
        : 'Mon\u2013Fri: 7:00 AM\u201311:00 AM or 1:00 PM\u20135:00 PM. Saturday: 7:00 AM\u201311:00 AM only. Select a date first.';
    }

    function validateTime() {
      var d = selectedDate();
      if (!d || !timeInput.value) {
        timeInput.setCustomValidity('');
        return;
      }
      var wins = windowsForDay(d.getDay());
      if (wins.length === 0) {
        timeInput.setCustomValidity('We\u2019re closed on the selected date. Please choose another date.');
        return;
      }
      var mins = toMinutes(timeInput.value);
      var ok = wins.some(function (w) { return mins >= w[0] && mins <= w[1]; });
      timeInput.setCustomValidity(ok ? '' : 'Please pick a time within business hours for the selected date.');
    }

    timeInput.addEventListener('input', validateTime);
    timeInput.addEventListener('change', validateTime);
    dateInput.addEventListener('change', function () {
      updateHint();
      validateTime();
    });

    updateHint();
    validateTime();
  })();

  (function () {
    var ccSelect = document.getElementById('contactNumber_cc');
    var phoneInput = document.getElementById('contactNumber');
    var landlineWrap = document.getElementById('contactLandlineWrap');
    var landlineCheck = document.getElementById('contactNumber_landline');
    var phoneHint = document.getElementById('contactNumber_hint');
    if (!ccSelect || !phoneInput || !landlineWrap || !landlineCheck) return;

    function isMobileMode() { return ccSelect.value === '63' && !landlineCheck.checked; }
    function normalizeMobileValue() {
      if (!isMobileMode()) return;
      var digits = phoneInput.value.replace(/\D/g, '');
      phoneInput.value = digits.slice(0, 10);
    }
    function applyRules(isInitial) {
      var isPH = ccSelect.value === '63';
      var isLandline = isPH && landlineCheck.checked;
      landlineWrap.style.display = isPH ? 'inline-flex' : 'none';
      if (!isPH) landlineCheck.checked = false;

      if (isPH && !isLandline) {
        phoneInput.setAttribute('pattern', '9[0-9]{9}');
        phoneInput.setAttribute('maxlength', '10');
        phoneInput.setAttribute('placeholder', '9171234567');
        if (phoneHint) phoneHint.textContent = 'Mobile format: 10 digits starting with 9 (e.g. 9171234567).';
      } else if (isPH && isLandline) {
        phoneInput.setAttribute('pattern', '[1-8][0-9]{6,8}');
        phoneInput.setAttribute('maxlength', '9');
        phoneInput.setAttribute('placeholder', '8XXXXXXX (area code + number)');
        if (phoneHint) phoneHint.textContent = 'Landline format: area code + number, 7-9 digits total, no leading 0.';
      } else {
        phoneInput.setAttribute('pattern', '[0-9]{4,14}');
        phoneInput.setAttribute('maxlength', '14');
        phoneInput.setAttribute('placeholder', 'Number without country code');
        if (phoneHint) phoneHint.textContent = 'Enter the number only, without the country code, digits only.';
      }

      if (isInitial) normalizeMobileValue();
      else {
        var digits = phoneInput.value.replace(/\D/g, '');
        var max = parseInt(phoneInput.getAttribute('maxlength'), 10) || 14;
        phoneInput.value = digits.slice(0, max);
      }
    }
    phoneInput.addEventListener('input', normalizeMobileValue);
    ccSelect.addEventListener('change', function () { applyRules(false); });
    landlineCheck.addEventListener('change', function () { applyRules(false); });
    applyRules(true);
  })();

  (function () {
    var ccSelect = document.getElementById('phone_cc');
    var phoneInput = document.getElementById('phone');
    var landlineWrap = document.getElementById('phoneLandlineWrap');
    var landlineCheck = document.getElementById('phone_landline');
    var phoneHint = document.getElementById('phone_hint');
    if (!ccSelect || !phoneInput || !landlineWrap || !landlineCheck) return;

    function isMobileMode() { return ccSelect.value === '63' && !landlineCheck.checked; }
    function normalizeMobileValue() {
      if (!isMobileMode()) return;
      var digits = phoneInput.value.replace(/\D/g, '');
      phoneInput.value = digits.slice(0, 10);
    }
    function applyRules(isInitial) {
      var isPH = ccSelect.value === '63';
      var isLandline = isPH && landlineCheck.checked;
      landlineWrap.style.display = isPH ? 'inline-flex' : 'none';
      if (!isPH) landlineCheck.checked = false;

      if (isPH && !isLandline) {
        phoneInput.setAttribute('pattern', '9[0-9]{9}');
        phoneInput.setAttribute('maxlength', '10');
        phoneInput.setAttribute('placeholder', '9171234567');
        if (phoneHint) phoneHint.textContent = 'Mobile format: 10 digits starting with 9 (e.g. 9171234567).';
      } else if (isPH && isLandline) {
        phoneInput.setAttribute('pattern', '[1-8][0-9]{6,8}');
        phoneInput.setAttribute('maxlength', '9');
        phoneInput.setAttribute('placeholder', '8XXXXXXX (area code + number)');
        if (phoneHint) phoneHint.textContent = 'Landline format: area code + number, 7-9 digits total, no leading 0.';
      } else {
        phoneInput.setAttribute('pattern', '[0-9]{4,14}');
        phoneInput.setAttribute('maxlength', '14');
        phoneInput.setAttribute('placeholder', 'Number without country code');
        if (phoneHint) phoneHint.textContent = 'Enter the number only, without the country code, digits only.';
      }

      if (isInitial) normalizeMobileValue();
      else {
        var digits = phoneInput.value.replace(/\D/g, '');
        var max = parseInt(phoneInput.getAttribute('maxlength'), 10) || 14;
        phoneInput.value = digits.slice(0, max);
      }
    }
    phoneInput.addEventListener('input', normalizeMobileValue);
    ccSelect.addEventListener('change', function () { applyRules(false); });
    landlineCheck.addEventListener('change', function () { applyRules(false); });
    applyRules(true);
  })();

  // --- Initial step on page load ---
  document.addEventListener('DOMContentLoaded', function () {
    var hashStep = currentHashStep();
    var s = hashStep || (unlocked.enroll ? 'enroll' : 'screening');
    showStep(s, { scroll: !!hashStep });
  });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
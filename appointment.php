<?php

session_start();

$db_host = 'localhost';
$db_name = 'gifted_academy';
$db_user = 'root';
$db_pass = '';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Business hours the school is open for evaluation appointments.
define('BUSINESS_HOURS_START', '08:00');
define('BUSINESS_HOURS_END', '17:00');

try {
    $conn = new mysqli($db_host, $db_user, $db_pass);
    $conn->set_charset('utf8mb4');
    $conn->select_db($db_name);

    // Enforce the foreign key relationship
    $conn->query('SET FOREIGN_KEY_CHECKS = 1');


    $conn->query(
        'CREATE TABLE IF NOT EXISTS appointments (
            id                INT PRIMARY KEY,
            appointment_date  DATE NOT NULL,
            appointment_time  TIME NOT NULL,
            parent_name       VARCHAR(255) NOT NULL,
            contact_number    VARCHAR(50) NOT NULL,
            created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id) REFERENCES screenings(id) ON DELETE CASCADE
        )'
    );
} catch (mysqli_sql_exception $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// The index.php wizard submits this form via fetch() with this header set,
// so it gets a small JSON reply instead of a full re-rendered HTML page.
// Direct/no-JS visits to appointment.php (bookmarks, old links, JS
// disabled) never send this header and keep working exactly as before.
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

function appointment_json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

$screeningId = isset($_GET['screening_id'])
    ? (int) $_GET['screening_id']
    : (isset($_POST['screening_id']) ? (int) $_POST['screening_id'] : null);


$childName     = '';
$childAge      = null;
$disabilities  = '';
$totalScore    = null;
$severityLevel = '';

if ($screeningId) {
    try {
        $check = $conn->prepare('SELECT child_name, birthdate, age, disabilities, total_score, severity_level FROM screenings WHERE id = ? LIMIT 1');
        $check->bind_param('i', $screeningId);
        $check->execute();
        $check->bind_result($childName, $childBirthdate, $childAge, $disabilities, $totalScore, $severityLevel);
        $screeningExists = $check->fetch();
        $check->close();
    } catch (mysqli_sql_exception $e) {
        // screenings table doesn't exist yet (e.g. fresh database) —
        // treat as "no screening found" rather than crashing.
        $screeningExists = false;
    }
} else {
    $screeningExists = false;
}

if (!$screeningExists) {
    if ($isAjax) {
        appointment_json_response([
            'success' => false,
            'errors'  => ['That screening record could not be found. Please complete the screening step first.'],
        ], 422);
    }
    header('Location: screening.php');
    exit;
}

$errors = [];

// Sticky form values
$appointmentDate  = '';
$appointmentTime  = '';
$parentFirstName  = '';
$parentLastName   = '';
$contactNumber    = '';
$contactCc       = '63';
$contactLandline = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $screeningId     = isset($_POST['screening_id']) ? (int) $_POST['screening_id'] : 0;
    $appointmentDate = trim($_POST['appointmentDate'] ?? '');
    $appointmentTime = trim($_POST['appointmentTime'] ?? '');
    $parentFirstName = trim($_POST['parentFirstName'] ?? '');
    $parentLastName  = trim($_POST['parentLastName'] ?? '');
    // Combined full name — this is what actually gets stored in the DB
    // and carried into the session, so the rest of the app (enrollment,
    // admin views, etc.) doesn't need to know the name was split into
    // two fields on this form.
    $parentName      = trim($parentFirstName . ' ' . $parentLastName);
    $contactNumber   = trim($_POST['contactNumber'] ?? '');
    $contactCc       = trim($_POST['contactNumber_cc'] ?? '63');
    $contactLandline = isset($_POST['contactNumber_landline']);

    if ($screeningId <= 0) {
        $errors[] = 'Missing screening reference. Please complete the screening form first.';
    } else {
        try {
            $check = $conn->prepare('SELECT id FROM screenings WHERE id = ? LIMIT 1');
            $check->bind_param('i', $screeningId);
            $check->execute();
            $check->store_result();
            if ($check->num_rows === 0) {
                $errors[] = 'That screening record could not be found. Please complete the screening form first.';
            }
            $check->close();
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'That screening record could not be found. Please complete the screening form first.';
        }
    }

    if ($appointmentDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointmentDate)) {
        $errors[] = 'Please choose a valid appointment date.';
    } elseif ($appointmentDate < date('Y-m-d')) {
        $errors[] = 'Appointment date cannot be in the past.';
    } elseif (date('N', strtotime($appointmentDate)) == 7) {
        // ISO-8601 day of week: 1 (Monday) through 7 (Sunday)
        $errors[] = 'We are closed on Sundays. Please choose another date.';
    } else {
        // Cap each date at 50 booked appointments.
        try {
            $capCheck = $conn->prepare('SELECT COUNT(*) FROM appointments WHERE appointment_date = ?');
            $capCheck->bind_param('s', $appointmentDate);
            $capCheck->execute();
            $capCheck->bind_result($bookedCount);
            $capCheck->fetch();
            $capCheck->close();

            if ($bookedCount >= 50) {
                $errors[] = 'That date is fully booked (50/50). Please choose another date.';
            }
        } catch (mysqli_sql_exception $e) {
            $errors[] = 'Could not verify availability for that date. Please try again.';
        }
    }

    if ($appointmentTime === '' || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $appointmentTime)) {
        $errors[] = 'Please choose a valid appointment time.';
    } elseif ($appointmentTime < BUSINESS_HOURS_START || $appointmentTime > BUSINESS_HOURS_END) {
        $errors[] = 'Please choose a time between ' . date('g:i A', strtotime(BUSINESS_HOURS_START))
            . ' and ' . date('g:i A', strtotime(BUSINESS_HOURS_END)) . ' (our business hours).';
    }
    if ($parentFirstName === '') {
        $errors[] = "Parent/Guardian first name is required.";
    } elseif (!preg_match('/^[A-Z]/', $parentFirstName)) {
        $errors[] = "Parent/Guardian first name must start with a capital letter.";
    }
    if ($parentLastName === '') {
        $errors[] = "Parent/Guardian last name is required.";
    } elseif (!preg_match('/^[A-Z]/', $parentLastName)) {
        $errors[] = "Parent/Guardian last name must start with a capital letter.";
    }

    // Contact number: rules depend on the selected country code and whether
    // the "landline" box is checked (mirrors the emergency contact field on
    // the enrollment form).
    if ($contactNumber === '') {
        $errors[] = 'Contact number is required.';
    } elseif ($contactCc === '63' && !$contactLandline) {
        if (!preg_match('/^9\d{9}$/', $contactNumber)) {
            $errors[] = 'Mobile numbers must be 10 digits starting with 9 (e.g. 9171234567).';
        }
    } elseif ($contactCc === '63' && $contactLandline) {
        if (!preg_match('/^[1-8]\d{6,8}$/', $contactNumber)) {
            $errors[] = 'Landline numbers must be 7-9 digits, including the area code, without a leading 0.';
        }
    } else {
        if (!preg_match('/^\d{4,14}$/', $contactNumber)) {
            $errors[] = 'Please enter a valid contact number (digits only, no country code).';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO appointments
                    (id, appointment_date, appointment_time, parent_name, contact_number)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'issss',
                $screeningId,
                $appointmentDate,
                $appointmentTime,
                $parentName,
                $contactNumber
            );
            $stmt->execute();
            $stmt->close();

            // Build a human-friendly reference code for the appointment.
            $reference = 'APT-' . str_pad((string) $screeningId, 6, '0', STR_PAD_LEFT);

            // Instead of stopping at a standalone appointment confirmation,
            // hand the parent straight into enrollment. index.php only
            // unlocks the enrollment form when these session values are
            // present, so this is what actually links screening +
            // appointment -> enrollment. We also carry over everything
            // already collected (child info from screening, parent info
            // from this form) so the enrollment form can pre-fill and
            // lock those fields instead of asking again.
            $_SESSION['eligible_screening_id']  = $screeningId;
            $_SESSION['eligible_child_name']    = $childName;
            $_SESSION['eligible_child_age']     = $childAge;
            $_SESSION['eligible_child_dob']     = $childBirthdate;
            $_SESSION['eligible_disabilities']  = $disabilities;
            $_SESSION['eligible_total_score']   = $totalScore;
            $_SESSION['eligible_severity']      = $severityLevel;
            $_SESSION['appointment_reference']  = $reference;
            $_SESSION['eligible_parent_name']   = $parentName;
            $_SESSION['eligible_parent_phone']  = $contactNumber;

            if ($isAjax) {
                appointment_json_response([
                    'success'              => true,
                    'screening_id'         => $screeningId,
                    'appointment_reference'=> $reference,
                    'child_name'           => $childName,
                    'child_age'            => $childAge,
                    'child_dob'            => $childBirthdate,
                    'disabilities'         => $disabilities,
                    'severity_level'       => $severityLevel,
                    'parent_name'          => $parentName,
                    'appointment_date'     => $appointmentDate,
                    'appointment_time'     => $appointmentTime,
                ]);
            }

            header('Location: index.php?screening_id=' . urlencode((string) $screeningId) . '#enrollment');
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($conn->errno === 1062) {
                // Duplicate primary key = an appointment already exists
                // for this screening_id.
                $errors[] = 'An appointment has already been booked for this screening.';
            } else {
                $errors[] = 'Something went wrong booking your appointment. Please try again.';
            }
            // error_log($e->getMessage());
        }
    }

    // Validation (or DB) failed. The AJAX wizard gets a JSON error list and
    // handles displaying it inline; non-AJAX requests fall through and
    // re-render the full page with $errors populated, same as before.
    if (!empty($errors) && $isAjax) {
        appointment_json_response(['success' => false, 'errors' => $errors], 422);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Schedule Evaluation</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Fjalla+One&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../css/nav.css" />
  <link rel="stylesheet" href="screening.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>

<header class="site-header">
  <nav class="nav-bar">
    <a class="brand" href="index.php">
      <img src="the_gifted_academy_color.png" alt="" aria-hidden="true">
      The Gifted Academy
    </a>
    <button class="nav-toggle" onclick="document.querySelector('.nav-links').classList.toggle('open')" aria-label="Toggle menu">&#9776;</button>
    <div class="nav-links">
      <a href="index.php#home" data-target="home">Home</a>
      <a href="screening.php" data-target="screening">Screening</a>
      <a href="index.php#enrollment" data-target="enrollment" class="js-enroll-link active">Enrollment</a>
    </div>
  </nav>
</header>

  <div class="container">
    <section class="card">
      <h1>Schedule Evaluation</h1>

      <p id="resultText">
        Student: <strong><?= htmlspecialchars($childName) ?></strong>
        &mdash; Age: <strong><?= htmlspecialchars((string) $childAge) ?></strong>
        &mdash; Support Level: <strong><?= htmlspecialchars($severityLevel) ?></strong>
      </p>

      <p class="muted" style="margin-top:-8px;">Once your appointment is booked, you'll be taken straight to the enrollment form.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          Please fix the following:
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="" id="appointmentForm">
        <input type="hidden" name="screening_id" value="<?= htmlspecialchars((string) $screeningId) ?>" />

        <div class="field">
          <label for="appointmentDate">Preferred Date</label>
          <input type="text" id="appointmentDate" name="appointmentDate" value="<?= htmlspecialchars($appointmentDate) ?>" placeholder="mm/dd/yy" required />
          <p class="muted" style="margin-top:4px;">We're closed on Sundays.</p>
        </div>

        <div class="field">
          <label for="appointmentTime">Preferred Time</label>
          <input type="time" id="appointmentTime" name="appointmentTime"
                 value="<?= htmlspecialchars($appointmentTime) ?>"
                 min="<?= BUSINESS_HOURS_START ?>" max="<?= BUSINESS_HOURS_END ?>"
                 step="1800"
                 required />
          <p class="muted" style="margin-top:4px;">
            Business hours: <?= date('g:i A', strtotime(BUSINESS_HOURS_START)) ?> &ndash; <?= date('g:i A', strtotime(BUSINESS_HOURS_END)) ?>.
          </p>
        </div>

        <div class="field">
          <label>Parent / Guardian Name</label>
          <div class="name-input-group">
            <input type="text" id="parentFirstName" name="parentFirstName"
                   value="<?= htmlspecialchars($parentFirstName) ?>"
                   placeholder="First name" required />
            <input type="text" id="parentLastName" name="parentLastName"
                   value="<?= htmlspecialchars($parentLastName) ?>"
                   placeholder="Last name" required />
          </div>
        </div>

        <div class="field">
          <label for="contactNumber">Contact Number</label>
          <div class="phone-input-group">
            <select id="contactNumber_cc" name="contactNumber_cc" class="phone-cc-select">
              <option value="63" <?= $contactCc === '63' ? 'selected' : '' ?>>🇵🇭 +63</option>
              <option value="1" <?= $contactCc === '1' ? 'selected' : '' ?>>🇺🇸 +1</option>
              <option value="44" <?= $contactCc === '44' ? 'selected' : '' ?>>🇬🇧 +44</option>
              <option value="61" <?= $contactCc === '61' ? 'selected' : '' ?>>🇦🇺 +61</option>
              <option value="65" <?= $contactCc === '65' ? 'selected' : '' ?>>🇸🇬 +65</option>
              <option value="81" <?= $contactCc === '81' ? 'selected' : '' ?>>🇯🇵 +81</option>
              <option value="82" <?= $contactCc === '82' ? 'selected' : '' ?>>🇰🇷 +82</option>
              <option value="971" <?= $contactCc === '971' ? 'selected' : '' ?>>🇦🇪 +971</option>
              <option value="other" <?= $contactCc === 'other' ? 'selected' : '' ?>>Other</option>
            </select>
            <input type="tel" id="contactNumber" name="contactNumber" inputmode="numeric"
                   maxlength="10" pattern="9[0-9]{9}"
                   title="Enter a 10-digit mobile number starting with 9 (e.g. 9171234567)"
                   placeholder="9171234567" data-phone
                   value="<?= htmlspecialchars($contactNumber !== '' ? $contactNumber : '9') ?>" required />
          </div>
          <label class="phone-landline-toggle" id="contactLandlineWrap" style="display:none;align-items:center;flex-direction:row;gap:8px;white-space:nowrap;">
            <input type="checkbox" id="contactNumber_landline" name="contactNumber_landline" value="1"
                   style="width:16px !important;height:16px !important;min-width:16px;flex:0 0 16px;margin:0;"
                   <?= $contactLandline ? 'checked' : '' ?>>
            <span style="display:inline;">This is a landline number</span>
          </label>
          <span class="muted" id="contactNumber_hint" style="display:block;margin-top:4px;"></span>
        </div>

        <button type="submit" class="btn" id="bookBtn">Book Appointment</button>
      </form>

      <a href="screening.php" class="secondary-btn">Back to Screening</a>
    </section>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var navBar = document.querySelector('.nav-bar') || document.querySelector('.site-header');
    if (!navBar) return;
    function updateNavState() {
      if (window.scrollY > 40) navBar.classList.add('scrolled');
      else navBar.classList.remove('scrolled');
    }
    updateNavState();
    window.addEventListener('scroll', updateNavState);
  });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    flatpickr("#appointmentDate", {
      dateFormat: "Y-m-d",  
      altInput: true,
      altFormat: "m/d/y",   
      minDate: "today",
      disable: [
        function (date) {
          return date.getDay() === 0; // 0 = Sunday
        }
      ]
    });
  });
  </script>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var ccSelect      = document.getElementById('contactNumber_cc');
    var phoneInput    = document.getElementById('contactNumber');
    var landlineWrap  = document.getElementById('contactLandlineWrap');
    var landlineCheck = document.getElementById('contactNumber_landline');
    var phoneHint     = document.getElementById('contactNumber_hint');

    if (!ccSelect || !phoneInput || !landlineWrap || !landlineCheck) return;

    function isMobileMode() {
      return ccSelect.value === '63' && !landlineCheck.checked;
    }

    // Keeps the field always starting with "9" while in PH-mobile mode:
    // the leading 9 can't be deleted or replaced, the user just fills in the rest.
    function normalizeMobileValue() {
      if (!isMobileMode()) return;
      var digits = phoneInput.value.replace(/\D/g, '');
      if (digits.length === 0) {
        digits = '9';
      } else if (digits[0] !== '9') {
        digits = '9' + digits.replace(/^9+/, '');
      }
      phoneInput.value = digits.slice(0, 10);
    }

    function applyRules(isInitial) {
      var isPH = ccSelect.value === '63';
      var isLandline = isPH && landlineCheck.checked;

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

      if (isInitial) {
        // Keep any pre-filled/old value on first load (e.g. after a validation
        // error redisplay), just normalize it.
        normalizeMobileValue();
      } else if (isPH && !isLandline) {
        phoneInput.value = '9';
      } else {
        phoneInput.value = '';
      }
    }

    phoneInput.addEventListener('input', normalizeMobileValue);
    ccSelect.addEventListener('change', function () { applyRules(false); });
    landlineCheck.addEventListener('change', function () { applyRules(false); });
    applyRules(true);
  });
  </script>

  <!-- Custom validation tooltips: replaces the plain browser "Please fill
       out this field" bubble with a styled one that matches the site. -->
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('appointmentForm');
    if (!form) return;

    var fields = form.querySelectorAll('input, select');

    function anchorFor(field) {
      // Phone group needs the tooltip under the whole select+input row,
      // not squeezed between the select and the tel input.
      return field.closest('.phone-input-group') || field;
    }

    function showTooltip(field, message) {
      hideTooltip(field);
      var anchor = anchorFor(field);
      var wrapper = field.closest('.field');
      if (wrapper) wrapper.style.position = 'relative';

      var tip = document.createElement('div');
      tip.className = 'field-tooltip';
      tip.textContent = message;
      anchor.insertAdjacentElement('afterend', tip);
      requestAnimationFrame(function () { tip.classList.add('visible'); });

      field.classList.add('field-error');
      field._tooltip = tip;
    }

    function hideTooltip(field) {
      if (field._tooltip) {
        field._tooltip.remove();
        field._tooltip = null;
      }
      field.classList.remove('field-error');
    }

    fields.forEach(function (field) {
      field.addEventListener('invalid', function (e) {
        e.preventDefault(); // stop the native browser bubble
        showTooltip(field, field.validationMessage);
      });
      field.addEventListener('input', function () { hideTooltip(field); });
      field.addEventListener('change', function () { hideTooltip(field); });
    });
  });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('appointmentForm');
    var parentFirstNameInput = document.getElementById('parentFirstName');
    var parentLastNameInput  = document.getElementById('parentLastName');
    var timeInput = document.getElementById('appointmentTime');

    if (!form) return;

    // Auto-capitalize the first letter of each name field as typed
    [parentFirstNameInput, parentLastNameInput].forEach(function (input) {
      if (!input) return;
      input.addEventListener('input', function () {
        if (this.value.length > 0) {
          this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
        }
      });
    });

    // Clamp the chosen time to business hours (min/max on <input type="time">
    // block the picker UI in most browsers, but typed-in values can still slip
    // through, so re-check on change/blur too).
    if (timeInput) {
      var minTime = timeInput.getAttribute('min');
      var maxTime = timeInput.getAttribute('max');
      function clampToBusinessHours() {
        if (!this.value) return;
        if (this.value < minTime) this.value = minTime;
        else if (this.value > maxTime) this.value = maxTime;
      }
      timeInput.addEventListener('change', clampToBusinessHours);
      timeInput.addEventListener('blur', clampToBusinessHours);
    }

    form.addEventListener('submit', function (e) {
      // Let the real submit through once the user has confirmed
      if (form.dataset.confirmed === 'true') return;

      e.preventDefault();

      if (!form.checkValidity()) {
        form.checkValidity();
        return;
      }

      Swal.fire({
        icon: 'question',
        title: 'Confirm appointment booking?',
        text: 'Please review your details before submitting.',
        showCancelButton: true,
        confirmButtonText: 'Yes, book it',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#114BB8'
      }).then(function (result) {
        if (result.isConfirmed) {
          form.dataset.confirmed = 'true';
          form.submit();
        }
      });
    });
  });
  </script>
</body>
</html>
<?php
session_start();
require __DIR__ . '/includes/screening_db.php';

try {
    $conn = get_screening_conn();
} catch (mysqli_sql_exception $e) {
    // In production, log this instead of exposing it to visitors.
    die('Database connection failed: ' . $e->getMessage());
}

$questions = get_screening_questions($conn);

$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

function screening_json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

$success     = false;
$resultScore = 0;
$resultLevel = '';
$errors      = [];

$firstName    = '';
$lastName     = '';
$birthdate    = '';
$age          = null;
$disabilities = [];
$otherDisabilityText = '';
$answers      = []; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName    = trim($_POST['firstName'] ?? '');
    $lastName     = trim($_POST['lastName'] ?? '');
    $birthdate    = trim($_POST['birthdate'] ?? '');
    $disabilities = $_POST['disability'] ?? [];
    $otherDisabilityText = trim($_POST['disability_other'] ?? '');

    if (empty($questions)) {
        $errors[] = 'No screening questions are currently configured. Please contact the school.';
    }

    $scoreParts = [];
    foreach ($questions as $q) {
        $fieldName = 'q_' . $q['id'];
        $val = $_POST[$fieldName] ?? '';
        $answers[$q['id']] = $val;
        if ($val === '' || !ctype_digit((string) $val) || (int) $val < 0 || (int) $val > 3) {
            $errors[] = 'Please answer: "' . $q['label'] . '".';
        } else {
            $scoreParts[$q['id']] = (int) $val;
        }
    }

    if (in_array('Other', $disabilities, true) && $otherDisabilityText === '') {
        $errors[] = "Please specify the child's disability in the 'Other' field.";
    }

    if ($firstName === '') {
        $errors[] = "Child's first name is required.";
    } elseif (!preg_match('/^[A-Z]/', $firstName)) {
        $errors[] = "Child's first name must start with a capital letter.";
    }

    if ($lastName === '') {
        $errors[] = "Child's last name is required.";
    } elseif (!preg_match('/^[A-Z]/', $lastName)) {
        $errors[] = "Child's last name must start with a capital letter.";
    }


    if ($birthdate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthdate)) {
        $errors[] = "Please enter the child's date of birth.";
    } else {
        try {
            $dob   = new DateTime($birthdate);
            $today = new DateTime('today');

            if ($dob > $today) {
                $errors[] = 'Date of birth cannot be in the future.';
            } else {
                $age = $today->diff($dob)->y;
                if ($age < 6 || $age > 75) {
                    $errors[] = 'Based on the date of birth entered, the child must be between 6 and 75 years old.';
                }
            }
        } catch (Exception $e) {
            $errors[] = "Please enter a valid date of birth.";
        }
    }

    if (empty($errors)) {
        $totalScore = array_sum($scoreParts);
        $maxScore   = count($questions) * 3;

        if ($maxScore <= 0 || $totalScore <= $maxScore / 3) {
            $severityLevel = 'Mild';
        } elseif ($totalScore <= ($maxScore * 2) / 3) {
            $severityLevel = 'Moderate';
        } else {
            $severityLevel = 'Severe';
        }

        $disabilitiesToSave = array_map(function ($d) use ($otherDisabilityText) {
            $d = trim($d);
            return ($d === 'Other' && $otherDisabilityText !== '')
                ? 'Other: ' . $otherDisabilityText
                : $d;
        }, $disabilities);
        $disabilitiesStr = implode(', ', $disabilitiesToSave);
        $childName = trim($firstName . ' ' . $lastName);
        $answersJson = json_encode($scoreParts);

        try {
            $stmt = $conn->prepare(
                'INSERT INTO screenings
                    (child_name, birthdate, age, disabilities, answers_json, total_score, severity_level)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'ssissis',
                $childName,
                $birthdate,
                $age,
                $disabilitiesStr,
                $answersJson,
                $totalScore,
                $severityLevel
            );
            $stmt->execute();
            $newScreeningId = $conn->insert_id;
            $stmt->close();

            if ($isAjax) {
                screening_json_response([
                    'success'        => true,
                    'screening_id'   => $newScreeningId,
                    'child_name'     => $childName,
                    'child_first'    => $firstName,
                    'child_last'     => $lastName,
                    'child_dob'      => $birthdate,
                    'child_age'      => $age,
                    'disabilities'   => $disabilitiesStr,
                    'total_score'    => $totalScore,
                    'max_score'      => $maxScore,
                    'severity_level' => $severityLevel,
                ]);
            }

          
            header(
                'Location: appointment.php?screening_id=' . urlencode((string) $newScreeningId)
                . '&score=' . urlencode((string) $totalScore)
                . '&level=' . urlencode($severityLevel)
            );
            exit;
        } catch (mysqli_sql_exception $e) {
          
            $errors[] = 'DEBUG: ' . $e->getMessage();
          
        }
    }

    if (!empty($errors) && $isAjax) {
        screening_json_response(['success' => false, 'errors' => $errors], 422);
    }
}

/** Helper to keep a checkbox checked after a failed submission */
function is_disability_checked(array $selected, string $value): string
{
    return in_array($value, $selected, true) ? 'checked' : '';
}

/** Helper to keep a select's option selected after a failed submission */
function is_answer_selected($current, string $optionValue): string
{
    return ((string) $current === $optionValue) ? 'selected' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SPED Enrollment Screening</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Fjalla+One&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="css/nav.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="screening.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>

<header class="site-header">
  <nav class="nav-bar">
    <a class="brand" href="index.php">
      <img class="brand-logo" src="img/the_gifted_academy_color.png" alt="" aria-hidden="true">
      The Gifted Academy
    </a>
    <button class="nav-toggle" onclick="document.querySelector('.nav-links').classList.toggle('open')" aria-label="Toggle menu">&#9776;</button>
    <div class="nav-links">
      <a href="index.php#home" data-target="home">Home</a>
      <a href="screening.php" data-target="screening" class="active">Screening</a>
      <a href="index.php#enrollment" data-target="enrollment" class="js-enroll-link">Enrollment</a>
    </div>
  </nav>
</header>

  <div class="container">
    <header class="hero-card">
      <h1>SPED Enrollment Screening</h1>
      <p>A Special Education School Nurturing Every Child's Potential</p>
      <p class="muted" style="margin-top:10px;">Answer the questions below to determine the recommended placement and next step.</p>
    </header>

    <section class="card">

      <?php if ($success): ?>
        <div id="confirmationBox" class="alert alert-success">
          Screening submitted successfully. Total score:
          <strong><?= htmlspecialchars((string) $resultScore) ?>/<?= count($questions) * 3 ?></strong>
          &mdash; Severity level: <strong><?= htmlspecialchars($resultLevel) ?></strong>
        </div>
      <?php elseif (!empty($errors)): ?>
        <div class="alert alert-error">
          Please fix the following:
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form id="screeningForm" method="post" action="">
        <h2>Child Information</h2>

        <div class="grid">
          <div class="field">
            <label for="firstName">Child's First Name</label>
            <input type="text" id="firstName" name="firstName" value="<?= htmlspecialchars($firstName) ?>" required />
          </div>

          <div class="field">
            <label for="lastName">Child's Last Name</label>
            <input type="text" id="lastName" name="lastName" value="<?= htmlspecialchars($lastName) ?>" required />
          </div>

          <div class="field">
            <label for="birthdate">Child's Date of Birth</label>
            <input type="text" id="birthdate" name="birthdate" value="<?= htmlspecialchars($birthdate) ?>" placeholder="mm/dd/yy" required />
          </div>
        </div>

        <h2>What kind of disability does your child have?</h2>
        <p class="muted">Select all that apply.</p>

        <div class="checkbox-list">
          <label><input type="checkbox" name="disability[]" value="Autism Spectrum Disorder" <?= is_disability_checked($disabilities, 'Autism Spectrum Disorder') ?>> Autism Spectrum Disorder</label>
          <label><input type="checkbox" name="disability[]" value="Down Syndrome" <?= is_disability_checked($disabilities, 'Down Syndrome') ?>> Down Syndrome</label>
          <label><input type="checkbox" name="disability[]" value="Intellectual Disability" <?= is_disability_checked($disabilities, 'Intellectual Disability') ?>> Intellectual Disability</label>
          <label><input type="checkbox" name="disability[]" value="Speech/Language Delay" <?= is_disability_checked($disabilities, 'Speech/Language Delay') ?>> Speech/Language Delay</label>
          <label><input type="checkbox" name="disability[]" value="Hearing Impairment" <?= is_disability_checked($disabilities, 'Hearing Impairment') ?>> Hearing Impairment</label>
          <label><input type="checkbox" name="disability[]" value="Visual Impairment" <?= is_disability_checked($disabilities, 'Visual Impairment') ?>> Visual Impairment</label>
          <label><input type="checkbox" name="disability[]" value="Learning Difficulty" <?= is_disability_checked($disabilities, 'Learning Difficulty') ?>> Learning Difficulty</label>
          <label><input type="checkbox" name="disability[]" value="Behavioral Concern" <?= is_disability_checked($disabilities, 'Behavioral Concern') ?>> Behavioral Concern</label>
          <label><input type="checkbox" name="disability[]" value="Physical Disability" <?= is_disability_checked($disabilities, 'Physical Disability') ?>> Physical Disability</label>
          <label><input type="checkbox" name="disability[]" value="Multiple Disabilities" <?= is_disability_checked($disabilities, 'Multiple Disabilities') ?>> Multiple Disabilities</label>
          <label><input type="checkbox" id="disabilityOtherCheckbox" name="disability[]" value="Other" <?= is_disability_checked($disabilities, 'Other') ?>> Other</label>
        </div>

        <div class="field" id="otherDisabilityField" style="<?= in_array('Other', $disabilities, true) ? '' : 'display:none;' ?> margin-top:14px;">
          <label for="disability_other">Please specify</label>
          <input type="text" id="disability_other" name="disability_other" value="<?= htmlspecialchars($otherDisabilityText) ?>" placeholder="Tell us more about the disability" />
        </div>

        <h2>Screening Questions</h2>
        <p class="muted">Choose one answer for each item.</p>

        <?php if (empty($questions)): ?>
          <p class="muted">No screening questions are currently configured. Please contact the school.</p>
        <?php endif; ?>

        <div class="questions">
          <?php foreach ($questions as $i => $q): ?>
          <label><?= ($i + 1) . '. ' . htmlspecialchars($q['label']) ?>
            <select name="q_<?= (int) $q['id'] ?>" class="severity-select" required>
              <option value="">Select</option>
              <option value="0" <?= is_answer_selected($answers[$q['id']] ?? '', '0') ?>>None</option>
              <option value="1" <?= is_answer_selected($answers[$q['id']] ?? '', '1') ?>>Mild</option>
              <option value="2" <?= is_answer_selected($answers[$q['id']] ?? '', '2') ?>>Moderate</option>
              <option value="3" <?= is_answer_selected($answers[$q['id']] ?? '', '3') ?>>Severe</option>
            </select>
          </label>
          <?php endforeach; ?>
        </div>

        <h2>Severity Meter</h2>
        <div class="meter-box">
          <div class="meter-labels">
            <span>Mild</span>
            <span>Moderate</span>
            <span>Severe</span>
          </div>
          <div class="meter">
            <div id="meterFill" class="meter-fill"></div>
          </div>
          <p class="score-text">
            Score: <span id="scoreValue">0</span> / <span id="scoreMax"><?= count($questions) * 3 ?></span>
            <br />
            Level: <span id="severityLevel">Mild</span>
          </p>
        </div>

        <button type="submit" class="btn" <?= empty($questions) ? 'disabled' : '' ?>>Submit Screening</button>
      </form>
    </section>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var siteHeader = document.querySelector('.site-header');
    if (!siteHeader) return;
    function updateNavState() {
      if (window.scrollY > 40) siteHeader.classList.add('scrolled');
      else siteHeader.classList.remove('scrolled');
    }
    updateNavState();
    window.addEventListener('scroll', updateNavState);
  });
  </script>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var otherCheckbox = document.getElementById('disabilityOtherCheckbox');
    var otherField     = document.getElementById('otherDisabilityField');
    var otherInput     = document.getElementById('disability_other');
    if (!otherCheckbox || !otherField) return;

    function syncOtherField() {
      if (otherCheckbox.checked) {
        otherField.style.display = '';
        otherInput.setAttribute('required', 'required');
      } else {
        otherField.style.display = 'none';
        otherInput.removeAttribute('required');
        otherInput.value = '';
      }
    }

    otherCheckbox.addEventListener('change', syncOtherField);
    syncOtherField(); // respects the sticky checked/hidden state set by PHP on reload
  });
  </script>
  <script src="app.js"></script>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var selects = Array.prototype.slice.call(document.querySelectorAll('.severity-select'));
    var meterFill = document.getElementById('meterFill');
    var scoreValueEl = document.getElementById('scoreValue');
    var scoreMaxEl = document.getElementById('scoreMax');
    var severityLevelEl = document.getElementById('severityLevel');
    if (!selects.length || !meterFill) return;

    function updateMeter() {
      var total = 0;
      var answered = 0;
      selects.forEach(function (sel) {
        if (sel.value !== '') {
          total += parseInt(sel.value, 10) || 0;
          answered++;
        }
      });
      var max = selects.length * 3;
      scoreValueEl.textContent = total;
      if (scoreMaxEl) scoreMaxEl.textContent = max;

      var pct = max > 0 ? (total / max) * 100 : 0;
      meterFill.style.width = pct + '%';

      var level = 'Mild';
      if (max > 0) {
        if (total <= max / 3) level = 'Mild';
        else if (total <= (max * 2) / 3) level = 'Moderate';
        else level = 'Severe';
      }
      severityLevelEl.textContent = level;
    }

    selects.forEach(function (sel) {
      sel.addEventListener('change', updateMeter);
    });
    updateMeter();
  });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    flatpickr("#birthdate", {
      dateFormat: "Y-m-d",  // real value submitted to PHP
      altInput: true,
      altFormat: "m/d/y",   // what the parent sees, e.g. 03/14/18
      maxDate: "today"
    });
  });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('screeningForm');
    var firstNameInput = document.getElementById('firstName');
    var lastNameInput = document.getElementById('lastName');

    if (!form) return;

    // Auto-capitalize the first letter of each name field as it's typed
    [firstNameInput, lastNameInput].forEach(function (input) {
      if (!input) return;
      input.addEventListener('input', function () {
        if (this.value.length > 0) {
          this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
        }
      });
    });

    form.addEventListener('submit', function (e) {
      // Let the real submit through once the user has confirmed
      if (form.dataset.confirmed === 'true') return;

      e.preventDefault();

      // Respect normal HTML5 validation first (required fields, etc.)
      if (!form.checkValidity()) {
        form.reportValidity();
        return;
      }

      Swal.fire({
        icon: 'question',
        title: 'Submit screening?',
        text: 'Please confirm the details you entered are correct before submitting.',
        showCancelButton: true,
        confirmButtonText: 'Yes, submit',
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
<?php
session_start();
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/screening_db.php';
$pageTitle = 'Admin';
$hideNav = true;

if (isset($_POST['password'])) {
    if (password_verify($_POST['password'], ADMIN_PASSWORD_HASH)) {
        $_SESSION['admin_ok'] = true;
    } else {
        $loginError = 'Incorrect password.';
    }
}
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_ok']);
    header('Location: index.php?logged_out=1#home');
    exit;
}

// --- AJAX API for the admin dashboard --------------------------------
// Handles subjects, screening questions, subject-to-student assignment,
// and student active/inactive status. Runs before any HTML is emitted.
if (!empty($_SESSION['admin_ok']) && isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $action = $_GET['ajax'];
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload = [];
    }

    try {
        switch ($action) {
            case 'add_subject': {
                $name = trim((string) ($payload['name'] ?? ''));
                $genre = trim((string) ($payload['genre'] ?? 'Academic'));
                if ($name === '') {
                    echo json_encode(['ok' => false, 'error' => 'Subject name is required.']);
                    break;
                }
                if ($genre === '') $genre = 'Academic';
                $pdo = get_db();
                $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), -1) FROM subjects')->fetchColumn();
                $stmt = $pdo->prepare('INSERT INTO subjects (name, genre, sort_order, active) VALUES (?, ?, ?, 1)');
                $stmt->execute([$name, $genre, $maxOrder + 1]);
                echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'name' => $name, 'genre' => $genre, 'active' => 1]);
                break;
            }

            case 'set_subject_status': {
                // Subjects are deactivated rather than deleted, so any
                // existing student assignments and history stay intact.
                // An inactive subject just stops showing up as an option
                // when assigning new students.
                $id = (int) ($payload['id'] ?? 0);
                $active = !empty($payload['active']) ? 1 : 0;
                if (!$id) {
                    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
                    break;
                }
                $pdo = get_db();
                $stmt = $pdo->prepare('UPDATE subjects SET active = ? WHERE id = ?');
                $stmt->execute([$active, $id]);
                echo json_encode(['ok' => true, 'active' => $active]);
                break;
            }

            case 'add_question': {
                $label = trim((string) ($payload['label'] ?? ''));
                if ($label === '') {
                    echo json_encode(['ok' => false, 'error' => 'Question text is required.']);
                    break;
                }
                $conn = get_screening_conn();
                $res = $conn->query('SELECT COALESCE(MAX(sort_order), -1) AS m FROM screening_questions');
                $maxOrder = (int) $res->fetch_assoc()['m'];
                $newOrder = $maxOrder + 1;
                $stmt = $conn->prepare('INSERT INTO screening_questions (label, sort_order) VALUES (?, ?)');
                $stmt->bind_param('si', $label, $newOrder);
                $stmt->execute();
                echo json_encode(['ok' => true, 'id' => $conn->insert_id, 'label' => $label]);
                break;
            }

            case 'remove_question': {
                $id = (int) ($payload['id'] ?? 0);
                $conn = get_screening_conn();
                $stmt = $conn->prepare('DELETE FROM screening_questions WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                echo json_encode(['ok' => true]);
                break;
            }

            case 'assign_subject': {
                $enrollmentId = (int) ($payload['enrollment_id'] ?? 0);
                $subjectId    = (int) ($payload['subject_id'] ?? 0);
                $session      = (string) ($payload['session'] ?? '');
                $timeStart    = (string) ($payload['time_start'] ?? '');
                $timeEnd      = (string) ($payload['time_end'] ?? '');

                if (!$enrollmentId || !$subjectId || !in_array($session, ['morning', 'afternoon'], true)) {
                    echo json_encode(['ok' => false, 'error' => 'Missing or invalid data.']);
                    break;
                }
                $blockOk = false;
                foreach (class_time_blocks($session) as $b) {
                    if ($b[0] === $timeStart && $b[1] === $timeEnd) { $blockOk = true; break; }
                }
                if (!$blockOk) {
                    echo json_encode(['ok' => false, 'error' => 'That time block is not valid for the chosen session.']);
                    break;
                }

                $pdo = get_db();
                $subjectActive = $pdo->prepare('SELECT active FROM subjects WHERE id = ?');
                $subjectActive->execute([$subjectId]);
                $activeVal = $subjectActive->fetchColumn();
                if ($activeVal === false || !(int) $activeVal) {
                    echo json_encode(['ok' => false, 'error' => 'That subject is inactive and cannot be assigned.']);
                    break;
                }
                // Prevent double-booking this student at the same time.
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM enrollment_subjects WHERE enrollment_id = ? AND time_start = ?');
                $stmt->execute([$enrollmentId, $timeStart]);
                if ((int) $stmt->fetchColumn() > 0) {
                    echo json_encode(['ok' => false, 'error' => 'This student already has a subject scheduled at that time.']);
                    break;
                }

                $stmt = $pdo->prepare('INSERT INTO enrollment_subjects (enrollment_id, subject_id, session, time_start, time_end) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$enrollmentId, $subjectId, $session, $timeStart, $timeEnd]);
                echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
                break;
            }

            case 'remove_assigned_subject': {
                $id = (int) ($payload['id'] ?? 0);
                $pdo = get_db();
                $pdo->prepare('DELETE FROM enrollment_subjects WHERE id = ?')->execute([$id]);
                echo json_encode(['ok' => true]);
                break;
            }

            case 'set_student_status': {
                $ref = trim((string) ($payload['ref'] ?? ''));
                $status = trim((string) ($payload['status'] ?? ''));
                if ($ref === '' || !in_array($status, ['Enrolled', 'Inactive'], true)) {
                    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
                    break;
                }
                $pdo = get_db();
                $stmt = $pdo->prepare('UPDATE enrollments SET status = ? WHERE reference_code = ?');
                $stmt->execute([$status, $ref]);
                echo json_encode(['ok' => true]);
                break;
            }

            case 'restore_application': {
                // Pulls a Rejected application back out of the archive and
                // into Admissions for another look. Clears the old
                // rejection reason since it no longer applies once the
                // decision is undone.
                $ref = trim((string) ($payload['ref'] ?? ''));
                if ($ref === '') {
                    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
                    break;
                }
                $pdo = get_db();
                $stmt = $pdo->prepare("UPDATE enrollments SET status = 'Pending', rejection_reason = NULL WHERE reference_code = ? AND status = 'Rejected'");
                $stmt->execute([$ref]);
                echo json_encode(['ok' => true]);
                break;
            }

            default:
                echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
        }
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => 'Server error. Please try again.']);
    }
    exit;
}

require __DIR__ . '/includes/header.php';

if (empty($_SESSION['admin_ok'])):
?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
  /* Hide the site's footer and any white page container on this screen,
     so it looks like the standalone student_login.php page. */
  footer, .site-footer, #footer{ display:none !important; }
  body{ margin:0 !important; padding:0 !important; background:none !important; }
  </style>

  <div class="login-page-bg">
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
        <h1>Welcome, Admin!</h1>
        <p class="subtitle">Login in to continue to your dashboard!</p>

        <?php if (!empty($loginError)): ?>
          <div class="form-error"><?php echo htmlspecialchars($loginError); ?></div>
        <?php endif; ?>

        <form action="admin.php" method="post" novalidate>
          <div class="field">
            <label for="password">Password</label>
            <div class="password-wrap">
              <input type="password" id="password" name="password" placeholder="Enter your password" required autofocus>
              <button type="button" class="toggle-password" aria-label="Show password" data-target="password">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-login">Login</button>

          <a href="student_login.php" class="student-login-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 10 12 5 2 10l10 5 10-5Z"></path>
              <path d="M6 12v5c0 1.5 2.7 3 6 3s6-1.5 6-3v-5"></path>
            </svg>
            Login as Student
          </a>
        </form>
      </div>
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

  <style>
  :root{
    --brand-blue:#114BB8;
    --brand-blue-dark:#0B3A91;
    --brand-yellow:#FFCB2E;
  }
  .login-page-bg{
    margin:0;
    font-family:'Inter',sans-serif;
    background-image: url("img/hero-painting.png");
    background-size:cover;
    background-position:center;
    min-height:100vh;
    width:100vw;
    position:relative;
    left:50%;
    right:50%;
    margin-left:-50vw;
    margin-right:-50vw;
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
    color:#1a1f2b;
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
  .student-login-link{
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
  .student-login-link:hover{
    border-color:var(--brand-blue);
    color:var(--brand-blue-dark);
    background:#F5F8FF;
  }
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
<?php
else:
    $pdo = get_db();

    // Make sure the enrollments table has somewhere to store a rejection
    // reason (kept here too since older installs may not have gone
    // through the migrations added to includes/db.php yet).
    try {
        $pdo->exec('ALTER TABLE enrollments ADD COLUMN rejection_reason TEXT NULL');
    } catch (Exception $e) {
        // Column already exists — nothing to do.
    }
    try {
        // Subjects are deactivated rather than deleted now, so existing
        // assignments and history stay intact. Older installs may not
        // have this column yet.
        $pdo->exec('ALTER TABLE subjects ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1');
    } catch (Exception $e) {
        // Column already exists — nothing to do.
    }

    // Admissions review: approve/reject a pending enrollment. Handled first
    // (before re-fetching rows) and finished with a redirect so a page
    // refresh never re-submits the decision.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admission_action'], $_POST['ref'])) {
        $ref = trim((string) $_POST['ref']);
        $action = $_POST['admission_action'];
        $newStatus = $action === 'approve' ? 'Enrolled' : ($action === 'reject' ? 'Rejected' : null);
        if ($newStatus !== null && $ref !== '') {
            if ($action === 'reject') {
                $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
                if ($reason === 'Other') {
                    $other = trim((string) ($_POST['rejection_reason_other'] ?? ''));
                    if ($other !== '') {
                        $reason = $other;
                    }
                } elseif ($reason === 'Incomplete required documents' && !empty($_POST['requirement_missing']) && is_array($_POST['requirement_missing'])) {
                    // Specific documents the admin flagged as missing, appended
                    // onto the reason so the applicant/staff can see exactly
                    // what's needed rather than just the generic category.
                    $missing = array_filter(array_map(function ($v) {
                        return trim((string) $v);
                    }, $_POST['requirement_missing']));
                    if (!empty($missing)) {
                        $reason .= ': ' . implode(', ', $missing);
                    }
                }
                $stmt = $pdo->prepare('UPDATE enrollments SET status = ?, rejection_reason = ? WHERE reference_code = ?');
                $stmt->execute([$newStatus, $reason !== '' ? $reason : null, $ref]);
            } else {
                $stmt = $pdo->prepare('UPDATE enrollments SET status = ?, rejection_reason = NULL WHERE reference_code = ?');
                $stmt->execute([$newStatus, $ref]);
            }
        }
        header('Location: admin.php?tab=admissions');
        exit;
    }

    $activeTab = (($_GET['tab'] ?? '') === 'admissions') ? 'admissions' : 'students';

    $rows = $pdo->query("SELECT * FROM enrollments ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

    // All subjects, grouped/sortable by genre.
    $allSubjects = $pdo->query('SELECT id, name, genre, active FROM subjects ORDER BY active DESC, genre ASC, sort_order ASC, name ASC')->fetchAll(PDO::FETCH_ASSOC);

    // Every subject currently assigned to any student, grouped by
    // enrollment id, so each student card can show what they're enrolled in.
    $subjectsByEnrollment = [];
    $assignedRows = $pdo->query(
        "SELECT es.id, es.enrollment_id, es.subject_id, es.session, es.time_start, es.time_end, s.name, s.genre
         FROM enrollment_subjects es
         JOIN subjects s ON s.id = es.subject_id
         ORDER BY es.time_start ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($assignedRows as $ar) {
        $subjectsByEnrollment[(int) $ar['enrollment_id']][] = [
            'id'        => (int) $ar['id'],
            'subjectId' => (int) $ar['subject_id'],
            'name'      => $ar['name'],
            'genre'     => $ar['genre'],
            'session'   => $ar['session'],
            'timeStart' => $ar['time_start'],
            'timeEnd'   => $ar['time_end'],
        ];
    }

    // Screening questions + submissions live in a separate MySQL database
    // (see includes/screening_db.php). Wrapped in try/catch since that
    // database may be unreachable or not yet initialized.
    $screeningQuestions = [];
    $screeningById = [];
    $screenings = [];
    try {
        $screeningConn = get_screening_conn();
        $screeningQuestions = get_screening_questions($screeningConn);

        $res = $screeningConn->query(
            'SELECT id, child_name, birthdate, age, disabilities, answers_json, total_score, severity_level, created_at
             FROM screenings ORDER BY id DESC'
        );
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $screenings[] = $row;
                $screeningById[(int) $row['id']] = $row;
            }
        }
    } catch (Throwable $e) {
        // Best-effort only — admin dashboard still works without it.
    }

    // Formats any parseable date/time string as mm/dd/yy h:mm AM/PM.
    // Returns an empty string untouched so blank dates don't render as
    // "01/01/70 12:00 AM".
    function format_mdy($value) {
        if (empty($value)) {
            return '';
        }
        $ts = strtotime($value);
        return $ts === false ? $value : date('m/d/y g:i A', $ts);
    }

    // Shape each enrollment row into just what the dashboard needs, and
    // compute age from the stored date of birth where we have one.
    $students = array_map(function ($r) use ($screeningById, $subjectsByEnrollment) {
        $age = null;
        if (!empty($r['student_dob'])) {
            $dob = DateTime::createFromFormat('Y-m-d', $r['student_dob']);
            if ($dob) {
                $age = $dob->diff(new DateTime())->y;
            }
        }
        $enrollmentId  = (int) $r['id'];
        $screeningId   = isset($r['screening_id']) ? (int) $r['screening_id'] : null;
        $linkedScreening = ($screeningId && isset($screeningById[$screeningId])) ? $screeningById[$screeningId] : null;

        // Answers are stored as a JSON object keyed by question id, e.g.
        // {"3": 2, "7": 0}, since questions can now be added/removed.
        $screeningAnswers = null;
        if ($linkedScreening && !empty($linkedScreening['answers_json'])) {
            $decoded = json_decode($linkedScreening['answers_json'], true);
            if (is_array($decoded)) {
                $screeningAnswers = $decoded;
            }
        }

        return [
            'id'         => $enrollmentId,
            'ref'        => $r['reference_code'],
            'name'       => trim($r['student_first_name'] . ' ' . $r['student_last_name']),
            'age'        => $age,
            'grade'      => $r['grade_level'],
            'status'     => $r['status'],
            'submitted'  => format_mdy($r['submitted_at']),
            'diagnosis'  => $r['diagnosis'] ?? '',
            'support'    => $r['support_needs'] ?? '',
            'parent'     => $r['parent_name'],
            'relation'   => $r['relationship'] ?? '',
            'email'      => $r['email'],
            'phone'      => $r['phone'],
            'reason'     => $r['rejection_reason'] ?? '',
            'classSession' => $r['class_session'] ?? '',
            'screeningId'       => $screeningId,
            'screeningScore'    => $linkedScreening['total_score'] ?? null,
            'screeningLevel'    => $linkedScreening['severity_level'] ?? '',
            'screeningDisabilities' => $linkedScreening['disabilities'] ?? '',
            'screeningAnswers' => $screeningAnswers,
            'subjects'   => $subjectsByEnrollment[$enrollmentId] ?? [],
        ];
    }, $rows);

    $pendingCount = count(array_filter($students, function ($s) {
        return !in_array($s['status'], ['Enrolled', 'Rejected', 'Inactive'], true);
    }));
?>
  <div class="dash">
    <aside class="dash-side">
      <img class="dash-logo" src="img/the_gifted_academy_color.png" alt="">
      <nav class="dash-nav">
        <button class="dash-nav-item<?php echo $activeTab === 'students' ? ' active' : ''; ?>" data-tab="students" data-label="Students">Students</button>
        <button class="dash-nav-item<?php echo $activeTab === 'admissions' ? ' active' : ''; ?>" data-tab="admissions" data-label="Admissions">
          Admissions
          <?php if ($pendingCount > 0): ?><span class="dash-nav-badge"><?php echo $pendingCount; ?></span><?php endif; ?>
        </button>
        <button class="dash-nav-item" data-tab="subjects" data-label="Subjects">Subjects</button>
        <button class="dash-nav-item" data-tab="screening" data-label="Screening">Screening</button>
        <button class="dash-nav-item" data-tab="archive" data-label="Archive">Archive</button>
      </nav>
      <button type="button" id="logoutBtn" class="dash-logout" title="Log out" aria-label="Log out">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="M16 17l5-5-5-5"></path><path d="M21 12H9"></path></svg>
      </button>
    </aside>

    <main class="dash-main">
      <div class="dash-header">
        <h1 id="dashTitle"><?php echo $activeTab === 'admissions' ? 'Admissions' : 'Students'; ?></h1>
        <span class="dash-pill">Admin Panel</span>
      </div>

      <section id="tab-students" class="dash-panel<?php echo $activeTab === 'students' ? ' active' : ''; ?>">
        <div class="dash-toolbar">
          <input type="text" id="studentSearch" class="dash-search" placeholder="Search by name...">
          <select id="studentSort" class="dash-sort">
            <option value="none">Default order</option>
            <option value="az">Name A–Z</option>
            <option value="za">Name Z–A</option>
            <option value="grade">Grade level</option>
          </select>
          <select id="studentDisabilityFilter" class="dash-sort">
            <option value="">All disabilities</option>
            <?php foreach ($screeningQuestions as $q): ?>
              <option value="<?php echo (int) $q['id']; ?>"><?php echo htmlspecialchars($q['label']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="dash-grid" id="studentGrid"></div>
        <p class="dash-empty" id="studentsEmpty" style="display:none;"></p>
      </section>

      <section id="tab-admissions" class="dash-panel<?php echo $activeTab === 'admissions' ? ' active' : ''; ?>">
        <div class="dash-toolbar">
          <input type="text" id="admissionSearch" class="dash-search" placeholder="Search by name...">
          <select id="admissionSort" class="dash-sort">
            <option value="none">Default order</option>
            <option value="az">Name A–Z</option>
            <option value="za">Name Z–A</option>
            <option value="grade">Grade level</option>
            <option value="disorder">Diagnosis / Disability</option>
          </select>
          <select id="admissionDisabilityFilter" class="dash-sort">
            <option value="">All disabilities</option>
            <?php foreach ($screeningQuestions as $q): ?>
              <option value="<?php echo (int) $q['id']; ?>"><?php echo htmlspecialchars($q['label']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="dash-grid" id="admissionGrid"></div>
        <p class="dash-empty" id="admissionsEmpty" style="display:none;"></p>
      </section>

      <section id="tab-archive" class="dash-panel">
        <div class="dash-toolbar">
          <input type="text" id="archiveSearch" class="dash-search" placeholder="Search by name...">
          <select id="archiveSort" class="dash-sort">
            <option value="none">Default order</option>
            <option value="az">Name A–Z</option>
            <option value="za">Name Z–A</option>
          </select>
        </div>
        <div class="dash-grid" id="archiveGrid"></div>
        <p class="dash-empty" id="archiveEmpty" style="display:none;"></p>
      </section>

      <section id="tab-subjects" class="dash-panel">
        <div class="dash-toolbar">
          <select id="subjectSort" class="dash-sort">
            <option value="genre">Sort by genre</option>
            <option value="az">Name A–Z</option>
          </select>
        </div>
        <div class="subject-list-scroll" id="subjectList"></div>
        <div class="subject-add-row">
          <input type="text" id="subjectInput" placeholder="Enter new subject" maxlength="60">
          <select id="subjectGenreInput">
            <option value="Academic">Academic</option>
            <option value="Therapy">Therapy</option>
            <option value="Life Skills">Life Skills</option>
            <option value="Physical">Physical</option>
            <option value="Enrichment">Enrichment</option>
          </select>
          <button type="button" id="subjectAddBtn">Add</button>
        </div>
      </section>

      <section id="tab-screening" class="dash-panel">
        <div class="subject-list-scroll" id="questionList"></div>
        <div class="subject-add-row">
          <input type="text" id="questionInput" placeholder="Enter new question" maxlength="200">
          <button type="button" id="questionAddBtn">Add</button>
        </div>

        <h2 class="dash-subhead">Submissions</h2>
        <div style="overflow-x:auto;">
          <table class="admin-table">
            <thead>
              <tr><th>Child</th><th>Age</th><th>Disabilities</th><th>Score</th><th>Level</th><th>Submitted</th></tr>
            </thead>
            <tbody>
              <?php foreach ($screenings as $s): ?>
              <tr>
                <td><?php echo htmlspecialchars($s['child_name']); ?></td>
                <td><?php echo htmlspecialchars((string) $s['age']); ?></td>
                <td><?php echo htmlspecialchars($s['disabilities']); ?></td>
                <td><?php echo htmlspecialchars((string) $s['total_score']); ?></td>
                <td><?php echo htmlspecialchars($s['severity_level']); ?></td>
                <td><?php echo htmlspecialchars(format_mdy($s['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($screenings)): ?>
              <tr><td colspan="6">No screening submissions yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>

  <div class="student-modal-overlay" id="studentModal">
    <div class="student-modal-card" id="studentModalCard"></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
  body.admin-body{display:flex;flex-direction:column;min-height:100vh;}
  body.admin-body .site-footer{margin-top:0;}
  .dash{display:flex;flex:1;}
  .dash-side{
    width:200px;flex-shrink:0;background:var(--blue-deep);
    display:flex;flex-direction:column;align-items:center;
    padding:26px 18px;
  }
  .dash-logo{width:70px;height:70px;object-fit:contain;margin-bottom:10px;}
  .dash-nav{display:flex;flex-direction:column;gap:6px;width:100%;margin-top:8px;}
  .dash-nav-item{
    background:none;border:0;text-align:left;color:#fff;
    font-family:'Inter',sans-serif;font-size:15px;font-weight:600;
    padding:12px 14px;border-radius:999px;cursor:pointer;
  }
  .dash-nav-item.active{background:var(--yellow);color:var(--blue-ink);}
  .dash-nav-badge{
    display:inline-block;background:#c0392b;color:#fff;
    font-size:11px;font-weight:700;border-radius:999px;
    padding:2px 7px;margin-left:6px;vertical-align:2px;
  }
  .dash-nav-item.active .dash-nav-badge{background:var(--blue-ink);color:#fff;}
  .dash-logout{
    margin-top:auto;width:36px;height:36px;border-radius:50%;
    background:var(--yellow);color:var(--blue-ink);
    display:flex;align-items:center;justify-content:center;
    border:0;cursor:pointer;padding:0;
  }
  .dash-main{flex:1;padding:30px 40px;}
  .dash-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px;}
  .dash-header h1{font-size:30px;color:var(--ink);}
  .dash-pill{background:var(--yellow);color:var(--blue-ink);font-weight:700;padding:14px 30px;border-radius:999px;font-size:18px;}
  .dash-panel{display:none;}
  .dash-panel.active{display:block;}
  .dash-empty{color:#7b87a8;font-size:14px;}

  .dash-toolbar{
    display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;
  }
  .dash-search{
    flex:1;min-width:180px;background:var(--paper-soft);border:0;border-radius:14px;
    padding:13px 20px;font-size:14px;color:var(--ink);font-family:'Inter',sans-serif;
  }
  .dash-search:focus{outline:2px solid var(--blue-royal);}
  .dash-sort{
    background:var(--paper-soft);border:0;border-radius:14px;
    padding:13px 20px;font-size:14px;color:var(--ink);font-family:'Inter',sans-serif;
    cursor:pointer;
  }
  .dash-sort:focus{outline:2px solid var(--blue-royal);}

  .dash-grid{
    display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));
    gap:20px;width:100%;
    transition:filter .25s ease;
  }
  .dash-grid.blurred{filter:blur(5px);}
  .student-card{
    background:var(--blue-deep);border-radius:16px;padding:24px 18px;
    text-align:center;cursor:pointer;border:0;color:#fff;
    display:flex;flex-direction:column;align-items:center;gap:14px;
    font-family:'Inter',sans-serif;transition:transform .15s ease;
    position:relative;
  }
  .student-card:hover{transform:translateY(-3px);}
  .student-card.is-inactive{opacity:.55;}
  .student-inactive-badge{
    position:absolute;top:10px;right:10px;
    background:#c0392b;color:#fff;font-size:10px;font-weight:700;
    border-radius:999px;padding:2px 8px;text-transform:uppercase;letter-spacing:.03em;
  }
  .student-rejected-badge{background:#7b87a8;}
  .student-avatar{width:60px;height:60px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;}
  .student-avatar svg{width:34px;height:34px;color:var(--blue-deep);}
  .student-name{font-size:15px;font-weight:600;line-height:1.3;}

  .student-modal-overlay{
    position:fixed;inset:0;z-index:500;
    display:flex;align-items:center;justify-content:center;
    padding:20px;
    background:rgba(8,42,102,.35);
    backdrop-filter:blur(3px);
    opacity:0;pointer-events:none;
    transition:opacity .25s ease;
  }
  .student-modal-overlay.open{opacity:1;pointer-events:auto;}
  .student-modal-card{
    transform:scale(.85);opacity:0;
    transition:transform .25s cubic-bezier(.34,1.56,.64,1), opacity .2s ease;
  }
  .student-modal-overlay.open .student-modal-card{transform:scale(1);opacity:1;}

  /* Resume-style detail card */
  .resume-card{
    background:#fff;border-radius:16px;overflow:hidden;
    max-width:640px;width:100%;
    box-shadow:0 20px 50px rgba(8,42,102,.25);
    position:relative;
  }
  .resume-header{
    background:var(--blue-deep);color:#fff;
    display:flex;align-items:center;gap:18px;
    padding:34px 40px 26px;
  }
  .resume-avatar{
    width:64px;height:64px;border-radius:50%;background:#fff;flex-shrink:0;
    display:flex;align-items:center;justify-content:center;
  }
  .resume-avatar svg{width:36px;height:36px;color:var(--blue-deep);}
  .resume-name{font-size:22px;font-weight:700;line-height:1.25;}
  .resume-meta{
    display:flex;flex-wrap:wrap;gap:10px;margin-top:6px;
    font-size:13px;color:var(--yellow);font-weight:600;
  }
  .resume-meta span:not(:last-child)::after{content:'•';margin-left:10px;color:rgba(255,255,255,.4);}

  .resume-body{padding:28px 40px 36px;max-height:60vh;overflow-y:auto;}
  .resume-section{margin-bottom:22px;}
  .resume-section:last-of-type{margin-bottom:0;}
  .resume-section-title{
    font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
    color:var(--blue-royal);margin:0 0 10px;padding-bottom:6px;
    border-bottom:1px solid #e3e8f4;
  }
  .resume-row{
    display:flex;justify-content:space-between;gap:20px;
    font-size:14px;line-height:1.6;padding:3px 0;
  }
  .resume-label{color:#7b87a8;font-weight:600;flex-shrink:0;}
  .resume-value{color:var(--ink);text-align:right;}

  .subject-tag-row{
    display:flex;justify-content:space-between;align-items:center;gap:10px;
    background:#f1f3f9;border-radius:10px;padding:8px 12px;font-size:13px;
    margin-bottom:8px;
  }
  .subject-tag-name{font-weight:600;color:var(--ink);}
  .subject-tag-meta{color:#7b87a8;font-size:12px;}
  .subject-tag-remove{
    background:none;border:0;color:#c0392b;font-weight:600;font-size:12px;cursor:pointer;
  }
  .assign-subject-row{
    display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;
  }
  .assign-subject-row select{
    background:#f1f3f9;border:1px solid #e3e8f4;border-radius:8px;
    padding:8px 10px;font-size:13px;font-family:'Inter',sans-serif;color:var(--ink);
  }
  .assign-subject-row button{
    background:var(--blue-deep);color:#fff;border:0;border-radius:8px;
    padding:8px 16px;font-size:13px;font-weight:600;cursor:pointer;
  }
  .assign-subject-row button:hover{background:var(--blue-royal);}

  .detail-back{
    position:absolute;top:16px;left:16px;z-index:2;
    background:rgba(255,255,255,.2);border:0;border-radius:50%;
    width:34px;height:34px;display:flex;align-items:center;justify-content:center;
    color:#fff;cursor:pointer;transition:background .15s ease;
  }
  .detail-back:hover{background:rgba(255,255,255,.35);}

  .detail-actions{display:flex;gap:12px;margin-top:26px;}
  .detail-actions button{
    flex:1;border:0;border-radius:14px;padding:14px 20px;
    font-size:15px;font-weight:700;cursor:pointer;
    font-family:'Inter',sans-serif;transition:opacity .15s ease,background .15s ease;
  }
  .btn-approve{background:var(--blue-deep);color:#fff;}
  .btn-approve:hover{opacity:.85;}
  .btn-approve:disabled{opacity:.5;cursor:not-allowed;}
  .btn-reject{background:#f1f3f9;color:var(--ink);}
  .btn-reject:hover{background:#e3e8f4;}
  .btn-drop{background:#f1f3f9;color:#c0392b;}
  .btn-drop:hover{background:#fbe3e0;}
  .btn-reactivate{background:var(--blue-deep);color:#fff;}
  .btn-reactivate:hover{opacity:.85;}

  .reject-reason-field{margin-top:22px;}
  .reject-reason-field label{
    display:block;font-size:13px;font-weight:600;color:#7b87a8;
    margin-bottom:6px;
  }
  .reject-reason-field select,
  .reject-reason-field input[type="text"]{
    width:100%;background:#f1f3f9;border:1px solid #e3e8f4;
    color:var(--ink);border-radius:10px;padding:10px 14px;font-size:14px;
    font-family:'Inter',sans-serif;
  }
  .reject-reason-field select option{color:#000;}
  .reject-reason-field input[type="text"]{margin-top:10px;}
  .reject-reason-field select:focus,
  .reject-reason-field input[type="text"]:focus{outline:2px solid var(--blue-royal);}
  .requirement-checklist{
    display:flex;flex-direction:column;gap:8px;
    background:#f1f3f9;border:1px solid #e3e8f4;border-radius:10px;
    padding:12px 14px;
  }
  .requirement-check{
    display:flex;align-items:center;gap:10px;
    font-size:14px;color:var(--ink);font-family:'Inter',sans-serif;
    cursor:pointer;
  }
  .requirement-check input[type="checkbox"]{
    width:16px;height:16px;accent-color:var(--blue-royal);cursor:pointer;flex-shrink:0;
  }

  .subject-list-scroll{
    max-height:360px;overflow-y:auto;
    display:flex;flex-direction:column;gap:16px;
    padding-right:4px;
  }
  .subject-genre-heading{
    font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;
    color:var(--blue-royal);margin:4px 0 -6px;
  }
  .subject-row{
    background:var(--paper-soft);border-radius:14px;
    padding:20px 26px;display:flex;align-items:center;justify-content:space-between;
    font-size:16px;color:var(--ink);
  }
  .subject-row.is-inactive{opacity:.55;}
  .subject-row-genre{
    font-size:12px;color:#7b87a8;font-weight:600;margin-left:10px;
  }
  .subject-row-badge{
    display:inline-block;background:#7b87a8;color:#fff;font-size:10px;font-weight:700;
    border-radius:999px;padding:2px 8px;text-transform:uppercase;letter-spacing:.03em;
    margin-left:10px;vertical-align:2px;
  }
  .subject-toggle{
    background:none;border:0;color:#c0392b;font-weight:600;
    font-size:14px;cursor:pointer;padding:4px 8px;flex-shrink:0;
  }
  .subject-toggle.is-reactivate{color:var(--blue-royal);}
  .subject-toggle:hover{text-decoration:underline;}
  .subject-remove{
    background:none;border:0;color:#c0392b;font-weight:600;
    font-size:14px;cursor:pointer;padding:4px 8px;
  }
  .subject-remove:hover{text-decoration:underline;}
  .subject-add-row{
    display:flex;gap:14px;margin-top:20px;flex-wrap:wrap;
  }
  .subject-add-row input{
    flex:1;min-width:180px;background:var(--paper-soft);border:0;border-radius:14px;
    padding:16px 22px;font-size:15px;color:var(--ink);
    font-family:'Inter',sans-serif;
  }
  .subject-add-row select{
    background:var(--paper-soft);border:0;border-radius:14px;
    padding:0 18px;font-size:15px;color:var(--ink);font-family:'Inter',sans-serif;
  }
  .subject-add-row input:focus{outline:2px solid var(--blue-royal);}
  .subject-add-row button{
    background:var(--blue-deep);color:#fff;border:0;border-radius:14px;
    padding:0 34px;font-size:15px;font-weight:600;cursor:pointer;
    font-family:'Inter',sans-serif;
  }
  .subject-add-row button:hover{background:var(--blue-royal);}
  .subject-empty{color:#7b87a8;font-size:14px;padding:8px 4px;}
  .dash-subhead{font-size:20px;color:var(--blue-deep);margin:36px 0 18px;}

  @media (max-width:820px){
    .dash{flex-direction:column;}
    .dash-side{width:100%;flex-direction:row;justify-content:space-between;}
    .dash-nav{flex-direction:row;}
    .dash-main{padding:24px 5vw;}
    .dash-toolbar{flex-direction:column;}
  }
  </style>

  <script>
  const students = <?php echo json_encode($students, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
  const allSubjects = <?php echo json_encode($allSubjects, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

  // The screening questions currently configured in the admin panel, in
  // display order. Built dynamically from the database now instead of a
  // hardcoded q1-q7 list, so it stays in sync as questions are added or
  // removed. Keys match the string form of each question's id, which is
  // how PHP's json_encode() serializes the answers_json object.
  const DISABILITY_QUESTIONS = <?php echo json_encode($screeningQuestions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
    .map(function (q) { return { key: String(q.id), label: q.label }; });

  // Checklist shown under the "Incomplete required documents" reason so
  // the admin can specify exactly which documents are missing.
  const REQUIREMENT_ITEMS = [
    'Birth certificate',
    'Recent medical / psychological evaluation',
    'Proof of address',
    'Parent or guardian valid ID',
    'Immunization record',
    'Signed enrollment consent form'
  ];

  function requirementChecklistHtml() {
    return REQUIREMENT_ITEMS.map(function (item, i) {
      return '<label class="requirement-check">' +
        '<input type="checkbox" name="requirement_missing[]" value="' + esc(item) + '" id="reqItem' + i + '">' +
        '<span>' + esc(item) + '</span>' +
        '</label>';
    }).join('');
  }

  const CLASS_TIME_BLOCKS = {
    morning: [['07:00','08:00'],['08:00','09:00'],['09:00','10:00'],['10:00','11:00']],
    afternoon: [['13:00','14:00'],['14:00','15:00'],['15:00','16:00']]
  };

  function formatTimeLabel(t) {
    const parts = t.split(':');
    let h = parseInt(parts[0], 10);
    const m = parts[1];
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12;
    if (h === 0) h = 12;
    return h + ':' + m + ' ' + ampm;
  }

  function severityLabel(v) {
    if (v === 0) return 'None';
    if (v === 1) return 'Mild';
    if (v === 2) return 'Moderate';
    if (v === 3) return 'Severe';
    return '';
  }

  // Shown only when there are zero real enrollments yet, so you can see
  // what the dashboard looks like with data. Swapped out automatically
  // the moment a real enrollment comes in.
  const exampleStudents = [
    { ref: 'EX-1', name: 'John Lanbert Tubieras', age: 20, grade: '2', status: 'Enrolled', submitted: '2026-07-02', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-2', name: 'Klent Morales Dacanay', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-3', name: 'Joren Lalamonan', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-4', name: 'Johanna Dacanay Morales', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-5', name: 'Rheden Fernandez', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-6', name: 'Justine Josh Guia', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-7', name: 'Alford Tobilla', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] },
    { ref: 'EX-8', name: 'Bong Bong Marcos', age: null, grade: '', status: '', submitted: '', diagnosis: '', support: '', parent: '', relation: '', email: '', phone: '', subjects: [] }
  ];

  const usingExamples = students.length === 0;

  // Students tab shows anyone who has been approved, whether currently
  // active or dropped (Inactive), so staff can find and reactivate them.
  // Admissions tab shows everything still awaiting a decision.
  const approvedStudents = usingExamples ? exampleStudents : students.filter(function (s) { return s.status === 'Enrolled' || s.status === 'Inactive'; });
  const pendingAdmissions = usingExamples ? [] : students.filter(function (s) { return s.status !== 'Enrolled' && s.status !== 'Rejected' && s.status !== 'Inactive'; });
  const rejectedStudents = usingExamples ? [] : students.filter(function (s) { return s.status === 'Rejected'; });

  const personIcon = '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"></circle><path d="M4 20c0-4.4 3.6-8 8-8s8 3.6 8 8"></path></svg>';

  function esc(str) {
    const div = document.createElement('div');
    div.textContent = (str === null || str === undefined) ? '' : String(str);
    return div.innerHTML;
  }

  async function apiCall(action, body) {
    try {
      const res = await fetch('admin.php?ajax=' + encodeURIComponent(action), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body || {})
      });
      return await res.json();
    } catch (e) {
      return { ok: false, error: 'Network error. Please try again.' };
    }
  }

  // Filters a list by name (case-insensitive substring match) and applies
  // an optional sort, plus an optional disability filter. Shared by both
  // the Students and Admissions grids.
  function filterAndSort(list, searchTerm, sortMode, disabilityFilter) {
    let result = list;
    const q = (searchTerm || '').trim().toLowerCase();
    if (q) {
      result = result.filter(function (s) {
        return (s.name || '').toLowerCase().indexOf(q) !== -1;
      });
    }

    if (disabilityFilter) {
      result = result.filter(function (s) {
        const score = s.screeningAnswers ? s.screeningAnswers[disabilityFilter] : null;
        return typeof score === 'number' && score > 0;
      });
    }

    if (sortMode === 'az' || sortMode === 'za') {
      result = result.slice().sort(function (a, b) {
        return (a.name || '').localeCompare(b.name || '');
      });
      if (sortMode === 'za') result.reverse();
    } else if (sortMode === 'grade') {
      result = result.slice().sort(function (a, b) {
        const ga = (a.grade || '').trim();
        const gb = (b.grade || '').trim();
        if (!ga && gb) return 1;
        if (ga && !gb) return -1;
        if (!ga && !gb) return (a.name || '').localeCompare(b.name || '');
        const cmp = ga.localeCompare(gb, undefined, { numeric: true, sensitivity: 'base' });
        return cmp !== 0 ? cmp : (a.name || '').localeCompare(b.name || '');
      });
    } else if (sortMode === 'disorder') {
      result = result.slice().sort(function (a, b) {
        const da = (a.diagnosis || '').trim();
        const db = (b.diagnosis || '').trim();
        if (!da && db) return 1;
        if (da && !db) return -1;
        if (!da && !db) return (a.name || '').localeCompare(b.name || '');
        const cmp = da.localeCompare(db, undefined, { sensitivity: 'base' });
        return cmp !== 0 ? cmp : (a.name || '').localeCompare(b.name || '');
      });
    } else if (disabilityFilter) {
      result = result.slice().sort(function (a, b) {
        const sa = (a.screeningAnswers && a.screeningAnswers[disabilityFilter]) || 0;
        const sb = (b.screeningAnswers && b.screeningAnswers[disabilityFilter]) || 0;
        if (sb !== sa) return sb - sa;
        return (a.name || '').localeCompare(b.name || '');
      });
    }
    return result;
  }

  function studentCard(s) {
    const inactive = s.status === 'Inactive';
    const rejected = s.status === 'Rejected';
    return '<button class="student-card' + (inactive ? ' is-inactive' : '') + '" data-ref="' + esc(s.ref) + '">' +
      (inactive ? '<span class="student-inactive-badge">Inactive</span>' : '') +
      (rejected ? '<span class="student-inactive-badge student-rejected-badge">Rejected</span>' : '') +
      '<span class="student-avatar">' + personIcon + '</span>' +
      '<span class="student-name">' + esc(s.name) + '</span>' +
      '</button>';
  }

  function renderGrid() {
    const grid = document.getElementById('studentGrid');
    const emptyMsg = document.getElementById('studentsEmpty');
    emptyMsg.style.display = 'none';

    const searchTerm = document.getElementById('studentSearch').value;
    const sortMode = document.getElementById('studentSort').value;
    const disabilityFilter = document.getElementById('studentDisabilityFilter').value;
    const visible = filterAndSort(approvedStudents, searchTerm, sortMode, disabilityFilter);

    if (usingExamples) {
      emptyMsg.textContent = 'No enrollment submissions yet — showing example students below.';
      emptyMsg.style.display = 'block';
    } else if (approvedStudents.length === 0) {
      emptyMsg.textContent = 'No approved students yet. Review pending admissions in the Admissions tab.';
      emptyMsg.style.display = 'block';
    } else if (visible.length === 0) {
      emptyMsg.textContent = disabilityFilter
        ? 'No students match this disability filter.'
        : 'No students match your search.';
      emptyMsg.style.display = 'block';
    }
    grid.innerHTML = visible.map(function (s) { return studentCard(s); }).join('');
    attachCardHandlers(grid, visible, 'students');
  }

  function renderAdmissions() {
    const grid = document.getElementById('admissionGrid');
    const emptyMsg = document.getElementById('admissionsEmpty');
    emptyMsg.style.display = 'none';

    const searchTerm = document.getElementById('admissionSearch').value;
    const sortMode = document.getElementById('admissionSort').value;
    const disabilityFilter = document.getElementById('admissionDisabilityFilter').value;
    const visible = filterAndSort(pendingAdmissions, searchTerm, sortMode, disabilityFilter);

    if (!pendingAdmissions.length) {
      emptyMsg.textContent = 'No pending admissions right now.';
      emptyMsg.style.display = 'block';
    } else if (visible.length === 0) {
      emptyMsg.textContent = disabilityFilter
        ? 'No admissions match this disability filter.'
        : 'No admissions match your search.';
      emptyMsg.style.display = 'block';
    }
    grid.innerHTML = visible.map(function (s) { return studentCard(s); }).join('');
    attachCardHandlers(grid, visible, 'admissions');
  }

  function renderArchive() {
    const grid = document.getElementById('archiveGrid');
    const emptyMsg = document.getElementById('archiveEmpty');
    emptyMsg.style.display = 'none';

    const searchTerm = document.getElementById('archiveSearch').value;
    const sortMode = document.getElementById('archiveSort').value;
    const visible = filterAndSort(rejectedStudents, searchTerm, sortMode, '');

    if (!rejectedStudents.length) {
      emptyMsg.textContent = 'No rejected applications archived yet.';
      emptyMsg.style.display = 'block';
    } else if (visible.length === 0) {
      emptyMsg.textContent = 'No archived applications match your search.';
      emptyMsg.style.display = 'block';
    }
    grid.innerHTML = visible.map(function (s) { return studentCard(s); }).join('');
    attachCardHandlers(grid, visible, 'archive');
  }

  document.getElementById('studentSearch').addEventListener('input', renderGrid);
  document.getElementById('studentSort').addEventListener('change', renderGrid);
  document.getElementById('studentDisabilityFilter').addEventListener('change', renderGrid);
  document.getElementById('admissionSearch').addEventListener('input', renderAdmissions);
  document.getElementById('admissionSort').addEventListener('change', renderAdmissions);
  document.getElementById('admissionDisabilityFilter').addEventListener('change', renderAdmissions);
  document.getElementById('archiveSearch').addEventListener('input', renderArchive);
  document.getElementById('archiveSort').addEventListener('change', renderArchive);

  const modalOverlay = document.getElementById('studentModal');
  const modalCard = document.getElementById('studentModalCard');
  let activeGridEl = null;

  // --- Resume-style detail rendering -----------------------------------

  function resumeRow(label, value) {
    if (!value) return '';
    return '<div class="resume-row"><span class="resume-label">' + label + '</span><span class="resume-value">' + value + '</span></div>';
  }

  function resumeSection(title, rows) {
    const filtered = rows.filter(function (r) { return r; });
    if (!filtered.length) return '';
    return '<div class="resume-section">' +
      '<h3 class="resume-section-title">' + title + '</h3>' +
      '<div class="resume-section-body">' + filtered.join('') + '</div>' +
      '</div>';
  }

  function classSessionLabel(s) {
    if (s === 'morning') return 'Morning (7:00 AM – 11:00 AM)';
    if (s === 'afternoon') return 'Afternoon (1:00 PM – 4:00 PM)';
    return '';
  }

  function subjectsSectionHtml(selected) {
    const subjects = selected.subjects || [];
    let rows = subjects.map(function (sub) {
      return '<div class="subject-tag-row">' +
        '<div><span class="subject-tag-name">' + esc(sub.name) + '</span>' +
        '<span class="subject-tag-meta"> — ' + esc(sub.genre) + ' · ' +
        formatTimeLabel(sub.timeStart) + '–' + formatTimeLabel(sub.timeEnd) + '</span></div>' +
        (selected.__isAdmission ? '' : '<button type="button" class="subject-tag-remove" data-assigned-id="' + sub.id + '">Remove</button>') +
        '</div>';
    }).join('');
    if (!rows) rows = '<p class="subject-empty" style="padding:0;">No subjects enrolled yet.</p>';
    return resumeSection('Subjects Enrolled', [rows]);
  }

  function assignSubjectFormHtml(selected) {
    if (selected.__isAdmission || selected.__isArchive || selected.status === 'Inactive') return '';
    const activeSubjects = allSubjects.filter(function (sub) { return Number(sub.active) !== 0; });
    if (!activeSubjects.length) {
      return resumeSection('Assign a Subject', ['<p class="subject-empty" style="padding:0;">No active subjects available. Activate one in the Subjects tab first.</p>']);
    }
    const genreGroups = {};
    activeSubjects.forEach(function (sub) {
      if (!genreGroups[sub.genre]) genreGroups[sub.genre] = [];
      genreGroups[sub.genre].push(sub);
    });
    const optionsHtml = Object.keys(genreGroups).sort().map(function (genre) {
      const opts = genreGroups[genre].map(function (sub) {
        return '<option value="' + sub.id + '">' + esc(sub.name) + '</option>';
      }).join('');
      return '<optgroup label="' + esc(genre) + '">' + opts + '</optgroup>';
    }).join('');

    return '<div class="resume-section">' +
      '<h3 class="resume-section-title">Assign a Subject</h3>' +
      '<div class="assign-subject-row">' +
        '<select id="assignSubjectSelect">' + optionsHtml + '</select>' +
        '<select id="assignSessionSelect">' +
          '<option value="morning">Morning</option>' +
          '<option value="afternoon">Afternoon</option>' +
        '</select>' +
        '<select id="assignTimeSelect"></select>' +
        '<button type="button" id="assignSubjectBtn">Add</button>' +
      '</div>' +
    '</div>';
  }

  function detailRowsHtml(selected) {
    return (
      resumeSection('Status', [
        resumeRow('Current status', esc(selected.status || 'N/A')),
        (selected.status === 'Rejected' && selected.reason) ? resumeRow('Reason for rejection', esc(selected.reason)) : ''
      ]) +
      resumeSection('Academic Information', [
        resumeRow('Grade level', esc(selected.grade || 'N/A')),
        resumeRow('Diagnosis', esc(selected.diagnosis || 'N/A')),
        resumeRow('Support needs', esc(selected.support || 'N/A')),
        selected.classSession ? resumeRow('Class session', classSessionLabel(selected.classSession)) : ''
      ]) +
      (selected.screeningId ? resumeSection('Developmental Screening', [
        resumeRow('Screening ID', '#' + esc(selected.screeningId)),
        (selected.screeningScore !== null && selected.screeningScore !== undefined) ? resumeRow('Score', esc(selected.screeningScore)) : '',
        selected.screeningLevel ? resumeRow('Severity level', esc(selected.screeningLevel)) : '',
        selected.screeningDisabilities ? resumeRow('Disabilities noted', esc(selected.screeningDisabilities)) : ''
      ]) : '') +
      (selected.screeningAnswers ? resumeSection('Screening Answers', DISABILITY_QUESTIONS.map(function (dq) {
        const v = selected.screeningAnswers[dq.key];
        return (typeof v === 'number') ? resumeRow(dq.label, severityLabel(v)) : '';
      })) : '') +
      (!selected.__isAdmission && !selected.__isArchive ? subjectsSectionHtml(selected) + assignSubjectFormHtml(selected) : '') +
      resumeSection('Guardian & Contact', [
        resumeRow('Parent / Guardian', esc(selected.parent || 'N/A') + (selected.relation ? ' (' + esc(selected.relation) + ')' : '')),
        resumeRow('Email', esc(selected.email || 'N/A')),
        resumeRow('Phone', esc(selected.phone || 'N/A'))
      ]) +
      resumeSection('Enrollment Record', [
        resumeRow('Reference code', esc(selected.ref)),
        resumeRow('Submitted', esc(selected.submitted || 'N/A'))
      ])
    );
  }

  function studentActionButtonsHtml(selected) {
    if (selected.status === 'Inactive') {
      return '<div class="detail-actions"><button type="button" id="reactivateBtn" class="btn-reactivate">Reactivate student</button></div>';
    }
    if (selected.status === 'Enrolled') {
      return '<div class="detail-actions"><button type="button" id="dropBtn" class="btn-drop">Drop student</button></div>';
    }
    return '';
  }

  function archiveActionButtonsHtml() {
    return '<div class="detail-actions"><button type="button" id="restoreBtn" class="btn-reactivate">Restore to admissions</button></div>';
  }

  function openDetail(ref, dataset, viewType, gridEl) {
    const selected = dataset.find(function (s) { return s.ref === ref; });
    if (!selected) return;
    selected.__isAdmission = viewType === 'admissions';
    selected.__isArchive = viewType === 'archive';

    modalCard.innerHTML =
      '<div class="resume-card">' +
        '<button class="detail-back" id="detailBack" aria-label="Close">' +
          '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="M12 19l-7-7 7-7"></path></svg>' +
        '</button>' +
        '<div class="resume-header">' +
          '<span class="resume-avatar">' + personIcon + '</span>' +
          '<div class="resume-heading">' +
            '<div class="resume-name">' + esc(selected.name) + '</div>' +
            '<div class="resume-meta">' +
              (selected.age ? '<span>' + esc(selected.age) + ' yrs old</span>' : '') +
              (selected.grade ? '<span>Grade ' + esc(selected.grade) + '</span>' : '') +
              '<span>Ref ' + esc(selected.ref) + '</span>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="resume-body">' + detailRowsHtml(selected) +
          (viewType === 'admissions' ?
            '<form method="post" action="admin.php?tab=admissions" id="admissionDecisionForm">' +
              '<input type="hidden" name="ref" value="' + esc(selected.ref) + '">' +
              '<div class="field reject-reason-field">' +
                '<label for="rejectReason">Reason (required to reject) <span style="color:#c0392b;">*</span></label>' +
                '<select id="rejectReason" name="rejection_reason">' +
                  '<option value="">Select a reason</option>' +
                  '<option value="Incomplete required documents">Incomplete required documents</option>' +
                  '<option value="Age not within accepted range for grade level">Age not within accepted range for grade level</option>' +
                  '<option value="Support needs exceed current program capacity">Support needs exceed current program capacity</option>' +
                  '<option value="Missing parent/guardian consent">Missing parent/guardian consent</option>' +
                  '<option value="Grade level not currently offered">Grade level not currently offered</option>' +
                  '<option value="Enrollment capacity reached for this term">Enrollment capacity reached for this term</option>' +
                  '<option value="Other">Other (specify below)</option>' +
                '</select>' +
                '<input type="text" id="rejectReasonOther" name="rejection_reason_other" placeholder="Specify reason" maxlength="200" style="display:none;">' +
              '</div>' +
              '<div class="field reject-reason-field" id="requirementChecklistWrap" style="display:none;">' +
                '<label>Which requirements are missing? <span style="color:#c0392b;">*</span></label>' +
                '<div class="requirement-checklist">' + requirementChecklistHtml() + '</div>' +
              '</div>' +
              '<div class="detail-actions">' +
                '<button type="submit" name="admission_action" value="reject" id="rejectSubmitBtn" class="btn-reject">Reject</button>' +
                '<button type="submit" name="admission_action" value="approve" id="approveSubmitBtn" class="btn-approve">Confirm</button>' +
              '</div>' +
            '</form>'
          : (viewType === 'archive' ? archiveActionButtonsHtml() : studentActionButtonsHtml(selected))) +
        '</div>' +
      '</div>';

    activeGridEl = gridEl;
    gridEl.classList.add('blurred');
    modalOverlay.classList.add('open');
    document.getElementById('detailBack').addEventListener('click', closeDetail);

    if (viewType === 'admissions') {
      const reasonSelect = document.getElementById('rejectReason');
      const reasonOther = document.getElementById('rejectReasonOther');
      const rejectBtn = document.getElementById('rejectSubmitBtn');
      const approveBtn = document.getElementById('approveSubmitBtn');
      const decisionForm = document.getElementById('admissionDecisionForm');

      const requirementWrap = document.getElementById('requirementChecklistWrap');

      reasonSelect.addEventListener('change', function () {
        reasonOther.style.display = reasonSelect.value === 'Other' ? 'block' : 'none';
        requirementWrap.style.display = reasonSelect.value === 'Incomplete required documents' ? 'block' : 'none';
        if (approveBtn) {
          const hasReason = reasonSelect.value !== '';
          approveBtn.disabled = hasReason;
        }
      });

      // Reject: validate a reason was given, then require an explicit
      // confirmation before the form actually submits.
      rejectBtn.addEventListener('click', function (e) {
        e.preventDefault();

        const reason = reasonSelect.value;
        const otherText = reasonOther.value.trim();
        const checkedItems = Array.prototype.slice.call(
          requirementWrap.querySelectorAll('input[name="requirement_missing[]"]:checked')
        ).map(function (cb) { return cb.value; });

        if (!reason || (reason === 'Other' && !otherText)) {
          reasonSelect.style.outline = '2px solid #c0392b';
          reasonSelect.focus();
          Swal.fire({
            icon: 'warning',
            title: 'Reason required',
            text: 'Please select (and if needed, specify) a reason before rejecting this application.'
          });
          return;
        }

        if (reason === 'Incomplete required documents' && checkedItems.length === 0) {
          requirementWrap.style.outline = '2px solid #c0392b';
          requirementWrap.style.borderRadius = '10px';
          Swal.fire({
            icon: 'warning',
            title: 'Select at least one item',
            text: 'Please check off which required documents are missing.'
          });
          return;
        }
        requirementWrap.style.outline = '';

        const displayReason = reason === 'Other' ? otherText : reason;
        const checklistHtml = checkedItems.length
          ? '<br><span style="font-size:13px;color:#7b87a8;">Missing: ' + esc(checkedItems.join(', ')) + '</span>'
          : '';

        Swal.fire({
          icon: 'warning',
          title: 'Reject this application?',
          html: 'Reason: <strong>' + esc(displayReason) + '</strong>' + checklistHtml +
            '<br>This will be recorded and cannot be undone from here.',
          showCancelButton: true,
          confirmButtonText: 'Reject application',
          confirmButtonColor: '#c0392b',
          cancelButtonText: 'Cancel'
        }).then(function (result) {
          if (!result.isConfirmed) return;
          const hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = 'admission_action';
          hidden.value = 'reject';
          decisionForm.appendChild(hidden);
          decisionForm.submit();
        });
      });

      // Approve: also gated behind a confirmation, so a stray click
      // doesn't instantly enroll someone.
      approveBtn.addEventListener('click', function (e) {
        e.preventDefault();

        Swal.fire({
          icon: 'question',
          title: 'Approve this application?',
          text: 'This student will be enrolled and moved to the Students tab.',
          showCancelButton: true,
          confirmButtonText: 'Approve',
          confirmButtonColor: '#114BB8',
          cancelButtonText: 'Cancel'
        }).then(function (result) {
          if (!result.isConfirmed) return;
          const hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = 'admission_action';
          hidden.value = 'approve';
          decisionForm.appendChild(hidden);
          decisionForm.submit();
        });
      });
    } else if (viewType === 'archive') {
      // Restore: pulls a rejected application back into Admissions for
      // another look, clearing the old rejection reason.
      const restoreBtn = document.getElementById('restoreBtn');
      if (restoreBtn) {
        restoreBtn.addEventListener('click', function () {
          Swal.fire({
            icon: 'question',
            title: 'Restore this application?',
            text: 'It will move back to the Admissions tab for review, and the previous rejection reason will be cleared.',
            showCancelButton: true,
            confirmButtonText: 'Restore',
            confirmButtonColor: '#114BB8'
          }).then(function (result) {
            if (!result.isConfirmed) return;
            apiCall('restore_application', { ref: selected.ref }).then(function (res) {
              if (res.ok) location.reload();
              else Swal.fire({ icon: 'error', title: 'Could not restore application', text: res.error || '' });
            });
          });
        });
      }
    } else {
      // Drop / reactivate
      const dropBtn = document.getElementById('dropBtn');
      const reactivateBtn = document.getElementById('reactivateBtn');
      if (dropBtn) {
        dropBtn.addEventListener('click', function () {
          Swal.fire({
            icon: 'warning',
            title: 'Drop this student?',
            text: 'They will be marked inactive and can be reactivated later.',
            showCancelButton: true,
            confirmButtonText: 'Drop student',
            confirmButtonColor: '#c0392b'
          }).then(function (result) {
            if (!result.isConfirmed) return;
            apiCall('set_student_status', { ref: selected.ref, status: 'Inactive' }).then(function (res) {
              if (res.ok) location.reload();
              else Swal.fire({ icon: 'error', title: 'Could not update status', text: res.error || '' });
            });
          });
        });
      }
      if (reactivateBtn) {
        reactivateBtn.addEventListener('click', function () {
          apiCall('set_student_status', { ref: selected.ref, status: 'Enrolled' }).then(function (res) {
            if (res.ok) location.reload();
            else Swal.fire({ icon: 'error', title: 'Could not update status', text: res.error || '' });
          });
        });
      }

      // Assign-subject controls
      const sessionSelect = document.getElementById('assignSessionSelect');
      const timeSelect = document.getElementById('assignTimeSelect');
      const assignBtn = document.getElementById('assignSubjectBtn');

      function refreshTimeOptions() {
        if (!sessionSelect || !timeSelect) return;
        const blocks = CLASS_TIME_BLOCKS[sessionSelect.value] || [];
        timeSelect.innerHTML = blocks.map(function (b) {
          return '<option value="' + b[0] + '|' + b[1] + '">' + formatTimeLabel(b[0]) + ' – ' + formatTimeLabel(b[1]) + '</option>';
        }).join('');
      }
      if (sessionSelect) {
        sessionSelect.addEventListener('change', refreshTimeOptions);
        refreshTimeOptions();
      }
      if (assignBtn) {
        assignBtn.addEventListener('click', function () {
          const subjectSelect = document.getElementById('assignSubjectSelect');
          const timeVal = timeSelect.value.split('|');
          apiCall('assign_subject', {
            enrollment_id: selected.id,
            subject_id: parseInt(subjectSelect.value, 10),
            session: sessionSelect.value,
            time_start: timeVal[0],
            time_end: timeVal[1]
          }).then(function (res) {
            if (res.ok) location.reload();
            else Swal.fire({ icon: 'error', title: 'Could not assign subject', text: res.error || '' });
          });
        });
      }

      modalCard.querySelectorAll('.subject-tag-remove').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const id = parseInt(btn.getAttribute('data-assigned-id'), 10);
          apiCall('remove_assigned_subject', { id: id }).then(function (res) {
            if (res.ok) location.reload();
            else Swal.fire({ icon: 'error', title: 'Could not remove subject', text: res.error || '' });
          });
        });
      });
    }
  }

  function closeDetail() {
    modalOverlay.classList.remove('open');
    if (activeGridEl) activeGridEl.classList.remove('blurred');
  }

  modalOverlay.addEventListener('click', function (e) {
    if (e.target === modalOverlay) closeDetail();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDetail();
  });

  function attachCardHandlers(gridEl, dataset, viewType) {
    gridEl.querySelectorAll('.student-card').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openDetail(btn.getAttribute('data-ref'), dataset, viewType, gridEl);
      });
    });
  }

  document.getElementById('logoutBtn').addEventListener('click', function () {
    Swal.fire({
      icon: 'question',
      title: 'Log out?',
      text: 'Are you sure you want to log out of the admin panel?',
      showCancelButton: true,
      confirmButtonText: 'Log out',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#c0392b',
      cancelButtonColor: '#114BB8'
    }).then(function (result) {
      if (result.isConfirmed) {
        window.location.href = 'admin.php?logout=1';
      }
    });
  });

  document.querySelectorAll('.dash-nav-item').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.dash-nav-item').forEach(function (b) { b.classList.remove('active'); });
      document.querySelectorAll('.dash-panel').forEach(function (p) { p.classList.remove('active'); });
      btn.classList.add('active');
      document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
      document.getElementById('dashTitle').textContent =
        btn.dataset.tab === 'screening' ? 'Screening Questions' : btn.dataset.label;
    });
  });

  // --- Subjects tab: real, shared, DB-backed (admin.php AJAX API) ------
  let subjectsState = allSubjects.slice();

  function renderSubjects() {
    const list = document.getElementById('subjectList');
    const sortMode = document.getElementById('subjectSort').value;
    let ordered = subjectsState.slice();
    if (sortMode === 'az') {
      ordered.sort(function (a, b) { return a.name.localeCompare(b.name); });
    } else {
      ordered.sort(function (a, b) {
        const g = a.genre.localeCompare(b.genre);
        return g !== 0 ? g : a.name.localeCompare(b.name);
      });
    }

    if (!ordered.length) {
      list.innerHTML = '<p class="subject-empty">No subjects yet — add one below.</p>';
      return;
    }

    let html = '';
    let lastGenre = null;
    ordered.forEach(function (sub) {
      if (sortMode === 'genre' && sub.genre !== lastGenre) {
        html += '<div class="subject-genre-heading">' + esc(sub.genre) + '</div>';
        lastGenre = sub.genre;
      }
      const isActive = Number(sub.active) !== 0;
      html += '<div class="subject-row' + (isActive ? '' : ' is-inactive') + '">' +
        '<span>' + esc(sub.name) +
          (sortMode === 'az' ? '<span class="subject-row-genre">' + esc(sub.genre) + '</span>' : '') +
          (isActive ? '' : '<span class="subject-row-badge">Inactive</span>') +
        '</span>' +
        '<button type="button" class="subject-toggle' + (isActive ? '' : ' is-reactivate') + '" data-id="' + sub.id + '" data-active="' + (isActive ? '1' : '0') + '">' +
          (isActive ? 'Deactivate' : 'Activate') +
        '</button>' +
        '</div>';
    });
    list.innerHTML = html;
    list.querySelectorAll('.subject-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = parseInt(btn.getAttribute('data-id'), 10);
        const currentlyActive = btn.getAttribute('data-active') === '1';
        const nextActive = currentlyActive ? 0 : 1;
        apiCall('set_subject_status', { id: id, active: nextActive }).then(function (res) {
          if (res.ok) {
            subjectsState = subjectsState.map(function (s) {
              return s.id === id ? Object.assign({}, s, { active: nextActive }) : s;
            });
            renderSubjects();
          } else {
            Swal.fire({ icon: 'error', title: 'Could not update subject', text: res.error || '' });
          }
        });
      });
    });
  }

  document.getElementById('subjectSort').addEventListener('change', renderSubjects);

  function addSubject() {
    const input = document.getElementById('subjectInput');
    const genreInput = document.getElementById('subjectGenreInput');
    const value = input.value.trim();
    if (!value) return;
    apiCall('add_subject', { name: value, genre: genreInput.value }).then(function (res) {
      if (res.ok) {
        subjectsState.push({ id: res.id, name: res.name, genre: res.genre, active: 1 });
        input.value = '';
        renderSubjects();
        input.focus();
      } else {
        Swal.fire({ icon: 'error', title: 'Could not add subject', text: res.error || '' });
      }
    });
  }

  document.getElementById('subjectAddBtn').addEventListener('click', addSubject);
  document.getElementById('subjectInput').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') addSubject();
  });

  renderSubjects();

  // --- Screening tab: real, shared, DB-backed questions -----------------
  let questionsState = DISABILITY_QUESTIONS.map(function (q) { return { id: q.key, label: q.label }; });

  function renderQuestions() {
    const list = document.getElementById('questionList');
    if (!questionsState.length) {
      list.innerHTML = '<p class="subject-empty">No questions yet — add one below.</p>';
      return;
    }
    list.innerHTML = questionsState.map(function (q, i) {
      return '<div class="subject-row">' +
        '<span>' + (i + 1) + '. ' + esc(q.label) + '</span>' +
        '<button type="button" class="subject-remove" data-id="' + q.id + '">Remove</button>' +
        '</div>';
    }).join('');
    list.querySelectorAll('.subject-remove').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.getAttribute('data-id');
        apiCall('remove_question', { id: id }).then(function (res) {
          if (res.ok) {
            questionsState = questionsState.filter(function (q) { return q.id !== id; });
            renderQuestions();
          } else {
            Swal.fire({ icon: 'error', title: 'Could not remove question', text: res.error || '' });
          }
        });
      });
    });
  }

  function addQuestion() {
    const input = document.getElementById('questionInput');
    const value = input.value.trim();
    if (!value) return;
    apiCall('add_question', { label: value }).then(function (res) {
      if (res.ok) {
        questionsState.push({ id: String(res.id), label: res.label });
        input.value = '';
        renderQuestions();
        input.focus();
      } else {
        Swal.fire({ icon: 'error', title: 'Could not add question', text: res.error || '' });
      }
    });
  }

  document.getElementById('questionAddBtn').addEventListener('click', addQuestion);
  document.getElementById('questionInput').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') addQuestion();
  });

  renderQuestions();

  renderGrid();
  renderAdmissions();
  renderArchive();
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
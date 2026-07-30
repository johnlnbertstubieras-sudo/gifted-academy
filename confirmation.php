<?php
session_start();
$pageTitle = 'Enrollment Received';
$ref = $_SESSION['last_reference'] ?? null;
if (!$ref) {
    header('Location: index.php#enrollment');
    exit;
}
unset($_SESSION['last_reference']);
require __DIR__ . '/includes/header.php';
?>

<section class="confirm">
  <svg class="mark reveal reveal-scale" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <circle class="mark-ring" cx="50" cy="50" r="46" fill="#FFE499"/>
    <path class="mark-check" d="M30 52l14 14 26-30" stroke="#114BB8" stroke-width="7" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>
  <h1>Enrollment received!</h1>
  <p>Thank you for applying to <?php echo htmlspecialchars(SITE_NAME); ?>. Our admissions team will review your submission and reach out within 2 business days.</p>
  <div class="ref-code">Reference: <?php echo htmlspecialchars($ref); ?></div>
  <p style="margin-top:28px;"><a class="btn btn-primary" href="index.php#home">Back to home</a></p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
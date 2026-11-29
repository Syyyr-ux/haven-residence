<?php
include "config.php";
$page_title = "Features";
$active = "features";
include "includes/header.php";

$features = [
    ['students.php', 'bi-person-vcard',  'Student Records',      'manage all student information'],
    ['rooms.php',    'bi-building',      'Room Management',      'set up and update room details'],
    ['students.php', 'bi-person-check',  'Room Assignment',      'assign students to available rooms'],
    ['payments.php', 'bi-credit-card-2-front', 'Payment Tracking', 'monitor and record payments'],
    ['requests.php', 'bi-wrench',        'Maintenance Requests', 'handle dormitory maintenance issues'],
    ['reports.php',  'bi-search',        'Search & Reports',     'generate reports and search records'],
];
?>
<div class="page-head">
  <div>
    <h1>Features</h1>
    <div class="sub">Everything you need to run the dormitory, in one place.</div>
  </div>
</div>

<div class="row g-3 feature-grid">
  <?php foreach ($features as [$file, $ico, $title, $desc]): ?>
    <div class="col-12 col-md-6 col-xl-4">
      <a class="feature-card" href="<?= BASE_URL ?>/<?= $file ?>">
        <i class="bi <?= $ico ?>"></i>
        <b><?= e($title) ?></b>
        <span><?= e($desc) ?></span>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php include "includes/footer.php"; ?>

<?php
/**
 * includes/header.php  -  PAGE TOP (owner: Member 1)
 * Set these BEFORE including it:
 *     $pageTitle = 'My Reports';              // text shown in the browser tab
 *     $extraCss  = ['reports.css'];           // optional: your own css file(s) from assets/css/
 *     $extraJs   = ['notifications.js'];      // optional: your own js file(s) from assets/js/ (loaded in footer)
 */
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? 'TrashTalk';
$extraCss  = $extraCss  ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | TrashTalk</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
  <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/' . $css)) ?>">
  <?php endforeach; ?>
</head>
<body class="<?= is_logged_in() ? 'app' : 'public' ?>">
<a class="skip-link" href="#main">Skip to the content</a>
<?php require __DIR__ . '/navbar.php'; ?>
<main class="container" id="main">
<?php foreach (flash_get() as $f): ?>
  <div class="alert alert-flash alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
<?php endforeach; ?>

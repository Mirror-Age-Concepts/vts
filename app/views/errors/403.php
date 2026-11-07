<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forbidden — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>
<div class="container text-center py-5">
  <h1 class="display-4">403</h1>
  <p class="text-muted"><?= e($GLOBALS['vts_error'] ?? 'You do not have permission to access this resource.') ?></p>
  <a href="<?= e(url('dashboard')) ?>" class="btn btn-primary">Back to dashboard</a>
</div>
</body>
</html>

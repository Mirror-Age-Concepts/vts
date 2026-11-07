<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Unexpected error — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
  <meta name="robots" content="noindex">
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>
<div class="container text-center py-5">
  <h1 class="display-4">500</h1>
  <p class="text-muted">An unexpected error occurred. The problem has been logged and our team will look into it shortly.</p>
  <a href="<?= e(url('dashboard')) ?>" class="btn btn-primary">Restart your session</a>
</div>
</body>
</html>

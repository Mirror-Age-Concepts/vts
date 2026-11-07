<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Method not allowed — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>
<div class="container text-center py-5">
  <h1 class="display-4">405</h1>
  <p class="text-muted"><?= e($message ?? 'This endpoint does not accept that HTTP method.') ?></p>
  <a href="<?= e(url('dashboard')) ?>" class="btn btn-primary">Back to dashboard</a>
</div>
</body>
</html>

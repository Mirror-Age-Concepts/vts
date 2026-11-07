<?php /** @var array $roles */ ?>
<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Role</th><th>Description</th><th>Users</th><th>System role</th></tr></thead>
      <tbody>
      <?php foreach ($roles as $r): ?>
        <tr>
          <td class="fw-semibold"><?= e($r['name']) ?><br><code class="small"><?= e($r['key']) ?></code></td>
          <td class="text-muted small"><?= e($r['description'] ?? '') ?></td>
          <td><?= number_format($r['user_count']) ?></td>
          <td><?= (int)$r['is_system'] === 1 ? 'Yes' : 'No' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

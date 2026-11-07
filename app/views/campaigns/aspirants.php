<?php /** @var array $aspirants @var array $parties @var array $positions */ ?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="vts-card p-4">
      <h5 class="mb-3">Aspirant profile</h5>
      <form id="aspirantForm" enctype="multipart/form-data">
        <?= \Vts\Core\Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label">Full name *</label>
          <input type="text" class="form-control" name="full_name" id="aName" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Position contested *</label>
          <select class="form-select" name="position" id="aPosition" required>
            <option value="">— Select position —</option>
            <?php
            $levels = ['federal' => 'Federal', 'state' => 'State', 'local' => 'Local'];
            foreach ($levels as $lvl => $label):
                $opts = array_values(array_filter($positions, fn($p) => $p['level'] === $lvl));
                if (!$opts) continue;
            ?>
              <optgroup label="<?= e($label) ?>">
                <?php foreach ($opts as $p): ?>
                  <option value="<?= e($p['name']) ?>"><?= e($p['name']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Political party</label>
          <select class="form-select" name="party_id" id="aParty">
            <option value="">— No party —</option>
            <?php foreach ($parties as $party): ?>
              <option value="<?= (int)$party['id'] ?>"><?= e($party['name']) ?> (<?= e($party['acronym']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Constituency</label>
          <input type="text" class="form-control" name="constituency" id="aConstituency" placeholder="e.g. Enugu East Senatorial District">
        </div>
        <div class="mb-3">
          <label class="form-label">Slogan</label>
          <input type="text" class="form-control" name="slogan" id="aSlogan">
        </div>
        <div class="mb-3">
          <label class="form-label">Phone</label>
          <input type="text" class="form-control" name="phone" id="aPhone">
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" class="form-control" name="email" id="aEmail">
        </div>
        <div class="mb-3">
          <label class="form-label">Social links</label>
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text" style="width:90px">Facebook</span>
            <input type="text" class="form-control" name="social[facebook]" id="aSocialFacebook" placeholder="facebook.com/yourpage">
          </div>
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text" style="width:90px">X (Twitter)</span>
            <input type="text" class="form-control" name="social[x]" id="aSocialX" placeholder="x.com/handle">
          </div>
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text" style="width:90px">Instagram</span>
            <input type="text" class="form-control" name="social[instagram]" id="aSocialInstagram" placeholder="instagram.com/handle">
          </div>
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text" style="width:90px">LinkedIn</span>
            <input type="text" class="form-control" name="social[linkedin]" id="aSocialLinkedin" placeholder="linkedin.com/in/handle">
          </div>
          <div class="input-group input-group-sm">
            <span class="input-group-text" style="width:90px">TikTok</span>
            <input type="text" class="form-control" name="social[tiktok]" id="aSocialTiktok" placeholder="tiktok.com/@handle">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Profile photograph</label>
          <input type="file" class="form-control" name="photo_path" accept="image/*">
        </div>
        <div class="mb-3">
          <label class="form-label">Logo / branding</label>
          <input type="file" class="form-control" name="logo_path" accept="image/*">
        </div>
        <div class="mb-3">
          <label class="form-label">Biography</label>
          <textarea class="form-control" name="biography" id="aBio" rows="4"></textarea>
        </div>
        <input type="hidden" name="id" id="aId" value="">
        <div id="formError" class="alert alert-danger d-none"></div>
        <button class="btn btn-primary" type="submit">Save profile</button>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="vts-card">
      <div class="card-header-custom">Aspirant records</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Name</th><th>Position</th><th>Party</th><th>Constituency</th><th>Campaigns</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($aspirants as $a): ?>
            <tr>
              <td class="fw-semibold">
                <?php if (!empty($a['photo_path'])): ?>
                  <img src="<?= e(asset('uploads/' . $a['photo_path'])) ?>" class="rounded-circle me-1" style="width:28px;height:28px;object-fit:cover" alt="">
                <?php endif; ?>
                <?= e($a['full_name']) ?>
                <?php $social = json_decode((string)($a['social_links'] ?? ''), true); if (is_array($social)): ?>
                  <div class="small">
                    <?php foreach (['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok'] as $k => $label): ?>
                      <?php if (!empty($social[$k])): ?><a href="<?= e($social[$k]) ?>" target="_blank" rel="noopener" class="me-2"><?= e($label) ?></a><?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td class="small"><?= e($a['position']) ?></td>
              <td class="small">
                <?php if (!empty($a['party_name'])): ?>
                  <span class="badge text-bg-light border"><?= e($a['party_acronym'] ?? $a['party_name']) ?></span>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="small text-muted"><?= e($a['constituency'] ?? '—') ?></td>
              <td><?= number_format($a['campaign_count']) ?></td>
              <td><button class="btn btn-sm btn-outline-primary edit-aspirant" data-a='<?= e(json_encode($a)) ?>'>Edit</button></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  document.querySelectorAll('.edit-aspirant').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var a = JSON.parse(btn.dataset.a);
      document.getElementById('aId').value = a.id;
      document.getElementById('aName').value = a.full_name;
      var posSel = document.getElementById('aPosition');
      var posOpt = posSel.querySelector('option[value="' + CSS.escape(a.position) + '"]');
      if (!posOpt && a.position) {
        posOpt = document.createElement('option');
        posOpt.value = a.position;
        posOpt.textContent = a.position;
        posSel.appendChild(posOpt);
      }
      posSel.value = a.position;
      document.getElementById('aParty').value = a.party_id || '';
      document.getElementById('aConstituency').value = a.constituency || '';
      document.getElementById('aSlogan').value = a.slogan || '';
      document.getElementById('aPhone').value = a.phone || '';
      document.getElementById('aEmail').value = a.email || '';
      document.getElementById('aBio').value = a.biography || '';
      var social = {};
      try { social = JSON.parse(a.social_links || '{}'); } catch (e) { social = {}; }
      document.getElementById('aSocialFacebook').value = social.facebook || '';
      document.getElementById('aSocialX').value = social.x || '';
      document.getElementById('aSocialInstagram').value = social.instagram || '';
      document.getElementById('aSocialLinkedin').value = social.linkedin || '';
      document.getElementById('aSocialTiktok').value = social.tiktok || '';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });

  document.getElementById('aspirantForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    var err = document.getElementById('formError');
    err.classList.add('d-none'); btn.disabled = true;
    fetch(<?= json_encode(url('aspirants/save')) ?>, { method:'POST', body:new FormData(this), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
        else { err.textContent = res.message; err.classList.remove('d-none'); btn.disabled = false; }
      });
  });
</script>

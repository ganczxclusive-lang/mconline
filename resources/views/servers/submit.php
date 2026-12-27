<?php
declare(strict_types=1);
?>
<h1 class="h3 fw-bold mb-3"><?= e(lang('submit_server')) ?></h1>
<form method="POST" action="/submit" class="card border-0 shadow-sm p-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">Название сервера *</label>
            <input type="text" name="name" class="form-control" maxlength="120" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold"><?= e(lang('platform')) ?></label>
            <select name="platform" id="mcPlatform" class="form-select">
                <option value="java">Minecraft Java (25565)</option>
                <option value="bedrock">Minecraft Bedrock (19132)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold"><?= e(lang('country')) ?></label>
            <input type="text" name="country" class="form-control" value="RU" maxlength="2">
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">IP-адрес или домен *</label>
            <input type="text" name="address" class="form-control" placeholder="play.example.com" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Порт *</label>
            <input type="number" name="port" id="mcPort" class="form-control" value="25565" min="1" max="65535" required>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-semibold">Категория</label>
            <select name="category_id" class="form-select">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Сайт (https://...)</label>
        <input type="url" name="website" class="form-control" placeholder="https://example.com">
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Описание</label>
        <textarea name="description" class="form-control" rows="4"></textarea>
    </div>

    <?php if (!empty($modeTags)): ?>
        <div class="mb-3">
            <div class="form-label fw-semibold">Режимы и мини-игры</div>
            <div class="d-flex flex-wrap gap-3">
                <?php foreach ($modeTags as $t): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="mode_tag_ids[]" value="<?= (int)$t['id'] ?>" id="mode_<?= (int)$t['id'] ?>">
                        <label class="form-check-label" for="mode_<?= (int)$t['id'] ?>"><?= e($t['name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($modTags)): ?>
        <div class="mb-4">
            <div class="form-label fw-semibold">Моды</div>
            <div class="d-flex flex-wrap gap-3">
                <?php foreach ($modTags as $t): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="mod_tag_ids[]" value="<?= (int)$t['id'] ?>" id="mod_<?= (int)$t['id'] ?>">
                        <label class="form-check-label" for="mod_<?= (int)$t['id'] ?>"><?= e($t['name']) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <button type="submit" class="btn btn-success fw-semibold"><?= e(lang('submit_server')) ?></button>
</form>
<script>
document.getElementById('mcPlatform')?.addEventListener('change', (ev) => {
  const portInput = document.getElementById('mcPort');
  if (!portInput) return;
  if (ev.target.value === 'bedrock' && portInput.value === '25565') portInput.value = '19132';
  if (ev.target.value === 'java' && portInput.value === '19132') portInput.value = '25565';
});
</script>

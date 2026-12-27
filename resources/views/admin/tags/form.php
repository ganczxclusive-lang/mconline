<?php
declare(strict_types=1);
$action = $isEdit ? '/admin/tags/edit/' . (int)$tag['id'] : '/admin/tags/create';
?>
<h1 class="h3 fw-bold mb-3"><?= e($isEdit ? lang('edit_tag') : lang('add_tag')) ?></h1>
<form method="POST" action="<?= e($action) ?>" class="card border-0 shadow-sm p-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <label class="form-label fw-semibold">Тип</label>
            <select name="type" class="form-select">
                <option value="version" <?= $tag['type'] === 'version' ? 'selected' : '' ?>>version</option>
                <option value="mode" <?= $tag['type'] === 'mode' ? 'selected' : '' ?>>mode</option>
                <option value="mod" <?= $tag['type'] === 'mod' ? 'selected' : '' ?>>mod</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Название *</label>
            <input type="text" name="name" class="form-control" value="<?= e($tag['name']) ?>" required>
        </div>
        <div class="col-md-5">
            <label class="form-label fw-semibold">Slug (ЧПУ)</label>
            <input type="text" name="slug" class="form-control" value="<?= e($tag['slug']) ?>" placeholder="auto">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">H1 *</label>
        <input type="text" name="h1" class="form-control" value="<?= e($tag['h1']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">SEO Title *</label>
        <input type="text" name="seo_title" class="form-control" value="<?= e($tag['seo_title']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">SEO Description</label>
        <textarea name="seo_description" class="form-control" rows="2"><?= e($tag['seo_description']) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label fw-semibold">SEO Text (HTML, строго под списком серверов)</label>
        <textarea name="seo_text" class="form-control" rows="5"><?= e($tag['seo_text']) ?></textarea>
    </div>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Сохранить</button>
        <a href="/admin/tags" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

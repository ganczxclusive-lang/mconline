<?php
declare(strict_types=1);
use App\Models\Tag;
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 fw-bold mb-0"><?= e(lang('seo_tags_management')) ?></h1>
    <a href="/admin/tags/create" class="btn btn-primary"><?= e(lang('add_tag')) ?></a>
</div>

<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="/admin/tags" class="btn btn-sm <?= $filterType === null ? 'btn-dark' : 'btn-outline-secondary' ?>">Все</a>
    <a href="/admin/tags?type=version" class="btn btn-sm <?= $filterType === 'version' ? 'btn-info' : 'btn-outline-info' ?>">Версии</a>
    <a href="/admin/tags?type=mode" class="btn btn-sm <?= $filterType === 'mode' ? 'btn-primary' : 'btn-outline-primary' ?>">Режимы</a>
    <a href="/admin/tags?type=mod" class="btn btn-sm <?= $filterType === 'mod' ? 'btn-warning' : 'btn-outline-warning' ?>">Моды</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>ID</th><th>Тип</th><th>Название / H1</th><th>URL</th><th>Серверов</th><th>Robots</th><th class="text-end">Действия</th></tr>
            </thead>
            <tbody>
            <?php foreach ($tags as $t): ?>
                <tr>
                    <td><?= (int)$t['id'] ?></td>
                    <td><span class="badge bg-secondary"><?= e($t['type']) ?></span></td>
                    <td>
                        <div class="fw-semibold"><?= e($t['name']) ?></div>
                        <small class="text-muted"><?= e($t['h1']) ?></small>
                    </td>
                    <td><a href="<?= e(Tag::url($t)) ?>" target="_blank" rel="noopener noreferrer"><code><?= e(Tag::url($t)) ?></code></a></td>
                    <td><?= (int)($t['active_servers_count'] ?? 0) ?></td>
                    <td>
                        <span class="badge <?= ((int)($t['active_servers_count'] ?? 0) > 0) ? 'bg-success' : 'bg-secondary' ?>">
                            <?= ((int)($t['active_servers_count'] ?? 0) > 0) ? 'index, follow' : 'noindex, follow' ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="/admin/tags/edit/<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="/admin/tags/delete/<?= (int)$t['id'] ?>" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

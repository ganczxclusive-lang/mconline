<?php
declare(strict_types=1);
use App\Core\Auth;
use App\Core\Security;
use App\Models\Tag;

$addr = $server['address'] . ':' . (int)$server['port'];
$encAddr = rawurlencode((string)$server['address']);
$encPort = (int)$server['port'];
?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1">
                    <?php if ((int)$server['highlight'] === 1): ?>
                        <span class="badge bg-warning text-dark me-1">VIP</span>
                    <?php endif; ?>
                    <?= e($server['name']) ?>
                </h1>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge <?= ($server['platform'] ?? 'java') === 'bedrock' ? 'bg-info text-dark' : 'bg-primary' ?>">
                        <?= ($server['platform'] ?? 'java') === 'bedrock' ? e(lang('platform_bedrock')) : e(lang('platform_java')) ?>
                    </span>
                    <span class="badge <?= (int)$server['status'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                        <?= (int)$server['status'] === 1 ? e(lang('online')) : e(lang('offline')) ?>
                    </span>
                    <code><?= e($addr) ?></code>
                    <?php if (!empty($server['version'])): ?>
                        <span class="badge bg-light text-dark border"><?= e($server['version']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary js-copy-ip"
                        data-address="<?= e($addr) ?>" data-copied="<?= e(lang('copied')) ?>">
                    <i class="bi bi-clipboard me-1"></i><?= e(lang('copy_ip')) ?>
                </button>
                <form method="POST" action="/server/<?= e($encAddr) ?>/<?= $encPort ?>/vote" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-hand-thumbs-up me-1"></i><?= e(lang('vote')) ?> (<?= (int)$server['votes'] ?>)
                    </button>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-4">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted"><?= e(lang('players')) ?></div>
                    <div class="h5 fw-bold mb-0"><?= (int)$server['players'] ?> / <?= (int)$server['max_players'] ?></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted"><?= e(lang('votes')) ?></div>
                    <div class="h5 fw-bold mb-0"><?= (int)$server['votes'] ?></div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="p-3 bg-light rounded">
                    <div class="small text-muted"><?= e(lang('country')) ?></div>
                    <div class="h5 fw-bold mb-0"><?= e($server['country']) ?></div>
                </div>
            </div>
        </div>

        <?php if (!empty($tags)): ?>
            <div class="d-flex flex-wrap gap-1 mb-3">
                <?php foreach ($tags as $tag): ?>
                    <a href="<?= e(Tag::url($tag)) ?>" class="badge bg-light text-dark border text-decoration-none">
                        <?= e($tag['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($server['motd'])): ?>
            <div class="alert alert-secondary py-2 small mb-3"><strong>MOTD:</strong> <?= e($server['motd']) ?></div>
        <?php endif; ?>

        <?php if (!empty($server['description'])): ?>
            <div class="mb-3"><?= Security::safeHtml((string)$server['description']) ?></div>
        <?php endif; ?>

        <?php if (Security::isValidHttpUrl((string)($server['website'] ?? ''))): ?>
            <a href="<?= e($server['website']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-box-arrow-up-right me-1"></i>Сайт сервера
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold"><?= e(lang('comments')) ?> (<?= count($comments) ?>)</div>
    <div class="card-body">
        <?php if (Auth::user()): ?>
            <form method="POST" action="/server/<?= e($encAddr) ?>/<?= $encPort ?>/comment" class="mb-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <textarea name="comment" class="form-control mb-2" rows="2" maxlength="1500" required></textarea>
                <button type="submit" class="btn btn-primary btn-sm">Отправить</button>
            </form>
        <?php endif; ?>
        <?php foreach ($comments as $c): ?>
            <div class="border-bottom pb-2 mb-2">
                <div class="small fw-semibold"><?= e($c['username']) ?> <span class="text-muted fw-normal">&middot; <?= e($c['created_at']) ?></span></div>
                <div><?= nl2br(e($c['comment'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

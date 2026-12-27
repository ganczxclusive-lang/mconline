<?php
declare(strict_types=1);
use App\Models\Tag;
?>
<div class="p-4 p-md-5 mb-4 bg-dark text-white rounded-3 shadow-sm">
    <h1 class="display-6 fw-bold"><?= e(lang('hero_title')) ?></h1>
    <p class="lead mb-3"><?= e(lang('hero_subtitle')) ?></p>
    <div class="d-flex flex-wrap gap-2">
        <a href="/servers" class="btn btn-success"><i class="bi bi-server me-1"></i><?= e(lang('all_servers')) ?></a>
        <a href="/submit" class="btn btn-outline-light"><i class="bi bi-plus-circle me-1"></i><?= e(lang('submit_server')) ?></a>
    </div>
</div>

<?php if (!empty($featuredServers)): ?>
    <h2 class="h4 fw-bold mb-3"><i class="bi bi-star-fill text-warning me-2"></i><?= e(lang('featured_servers')) ?></h2>
    <div class="row g-3 mb-4">
        <?php foreach ($featuredServers as $srv): ?>
            <?php $addr = $srv['address'] . ':' . (int)$srv['port']; ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-warning shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <a href="/server/<?= e(rawurlencode($srv['address']) . ':' . (int)$srv['port']) ?>" class="fw-bold text-decoration-none text-dark">
                                <?= e($srv['name']) ?>
                            </a>
                            <span class="badge bg-warning text-dark">VIP</span>
                        </div>
                        <div class="mb-2 d-flex flex-wrap gap-1">
                            <span class="badge <?= ($srv['platform'] ?? 'java') === 'bedrock' ? 'bg-info text-dark' : 'bg-primary' ?>">
                                <?= ($srv['platform'] ?? 'java') === 'bedrock' ? 'Bedrock' : 'Java' ?>
                            </span>
                            <span class="badge <?= (int)$srv['status'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                <?= (int)$srv['status'] === 1 ? e(lang('online')) : e(lang('offline')) ?>
                            </span>
                            <?php if (!empty($srv['version'])): ?>
                                <span class="badge bg-light text-dark border"><?= e($srv['version']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small mb-3">
                            <?= (int)$srv['players'] ?> / <?= (int)$srv['max_players'] ?> <?= e(lang('players')) ?> &middot;
                            <?= (int)$srv['votes'] ?> <?= e(lang('votes')) ?>
                        </div>
                        <div class="mt-auto d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary js-copy-ip flex-grow-1"
                                    data-address="<?= e($addr) ?>" data-copied="<?= e(lang('copied')) ?>">
                                <i class="bi bi-clipboard me-1"></i><?= e($addr) ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach (['version' => 'Версии Minecraft', 'mode' => 'Режимы и мини-игры', 'mod' => 'Моды'] as $type => $heading): ?>
        <?php if (!empty($tagGroups[$type])): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h3 class="h6 fw-bold mb-2"><?= e($heading) ?></h3>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($tagGroups[$type] as $tag): ?>
                                <a href="<?= e(Tag::url($tag)) ?>" class="badge bg-light text-dark border text-decoration-none">
                                    <?= e($tag['name']) ?> (<?= (int)($tag['active_servers_count'] ?? 0) ?>)
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

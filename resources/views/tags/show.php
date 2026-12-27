<?php
declare(strict_types=1);
use App\Core\Security;
use App\Models\Tag;
?>
<h1 class="h3 fw-bold mb-3"><?= e($tag['h1']) ?> <span class="text-muted fs-6">(<?= (int)$total ?>)</span></h1>

<?php if (empty($servers)): ?>
    <div class="alert alert-secondary mb-4"><?= e(lang('no_servers_found')) ?></div>
<?php else: ?>
    <div class="list-group shadow-sm mb-4">
        <?php foreach ($servers as $srv): ?>
            <?php $addr = $srv['address'] . ':' . (int)$srv['port']; ?>
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 <?= (int)$srv['highlight'] === 1 ? 'list-group-item-warning' : '' ?>">
                <div>
                    <div class="fw-bold">
                        <?php if ((int)$srv['highlight'] === 1): ?>
                            <span class="badge bg-warning text-dark me-1">VIP</span>
                        <?php endif; ?>
                        <a href="/server/<?= e(rawurlencode($srv['address']) . ':' . (int)$srv['port']) ?>" class="text-decoration-none text-dark">
                            <?= e($srv['name']) ?>
                        </a>
                        <span class="badge <?= ($srv['platform'] ?? 'java') === 'bedrock' ? 'bg-info text-dark' : 'bg-primary' ?> ms-1">
                            <?= ($srv['platform'] ?? 'java') === 'bedrock' ? 'Bedrock' : 'Java' ?>
                        </span>
                    </div>
                    <div class="small text-muted">
                        <code><?= e($addr) ?></code>
                        <?php if (!empty($srv['version'])): ?> &middot; <?= e($srv['version']) ?><?php endif; ?>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge <?= (int)$srv['status'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                        <?= (int)$srv['players'] ?>/<?= (int)$srv['max_players'] ?>
                    </span>
                    <span class="small fw-semibold"><i class="bi bi-hand-thumbs-up me-1"></i><?= (int)$srv['votes'] ?></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary js-copy-ip"
                            data-address="<?= e($addr) ?>" data-copied="<?= e(lang('copied')) ?>">
                        <?= e(lang('copy_ip')) ?>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($totalPages > 1): ?>
    <nav class="mb-4">
        <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e(Tag::url($tag)) ?>?page=<?= $p ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php if (!empty($tag['seo_text'])): ?>
    <section class="card border-0 shadow-sm mt-4">
        <div class="card-body">
            <?= Security::safeHtml((string)$tag['seo_text']) ?>
        </div>
    </section>
<?php endif; ?>

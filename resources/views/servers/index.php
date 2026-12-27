<?php
declare(strict_types=1);
?>
<h1 class="h3 fw-bold mb-3"><?= e(lang('servers_catalog')) ?> <span class="text-muted fs-6">(<?= (int)$total ?>)</span></h1>

<form method="GET" action="/servers" class="card border-0 shadow-sm mb-4">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold"><?= e(lang('search')) ?></label>
            <input type="text" name="q" value="<?= e($filters['q']) ?>" class="form-control form-control-sm" placeholder="play.example.com">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold"><?= e(lang('platform')) ?></label>
            <select name="platform" class="form-select form-select-sm">
                <option value="">Все</option>
                <option value="java" <?= $filters['platform'] === 'java' ? 'selected' : '' ?>>Java</option>
                <option value="bedrock" <?= $filters['platform'] === 'bedrock' ? 'selected' : '' ?>>Bedrock</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold"><?= e(lang('status')) ?></label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Любой</option>
                <option value="1" <?= $filters['status'] === '1' ? 'selected' : '' ?>><?= e(lang('online')) ?></option>
                <option value="0" <?= $filters['status'] === '0' ? 'selected' : '' ?>><?= e(lang('offline')) ?></option>
            </select>
        </div>
        <div class="col-md-2">
            <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" name="highlight" value="1" id="vipFilter" <?= $filters['highlight'] === '1' ? 'checked' : '' ?>>
                <label class="form-check-label small" for="vipFilter"><?= e(lang('vip_only')) ?></label>
            </div>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><?= e(lang('apply_filters')) ?></button>
            <a href="/servers" class="btn btn-outline-secondary btn-sm"><?= e(lang('reset_filters')) ?></a>
        </div>
    </div>
</form>

<?php if (empty($servers)): ?>
    <div class="alert alert-secondary"><?= e(lang('no_servers_found')) ?></div>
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
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php $qs = array_merge($_GET, ['page' => $p]); ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="/servers?<?= e(http_build_query($qs)) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

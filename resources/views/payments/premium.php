<?php
declare(strict_types=1);
$currency = (string)config('payment_currency', 'USD');
$isRu = lang('_html_lang') === 'ru';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><i class="bi bi-star-fill text-warning me-2"></i><?= e(lang('purchase_highlight')) ?></h1>
        <div class="text-muted small"><?= e(lang('payment_gateway')) ?>: <code><?= e($activeGatewayName) ?></code></div>
    </div>
</div>

<?php if (!$isOnlineEnabled): ?>
    <div class="alert alert-warning shadow-sm border-0 mb-4">
        <div class="fw-semibold"><i class="bi bi-info-circle-fill me-1"></i><?= e(lang('payment_manual_notice')) ?></div>
        <?php if ($pendingOrder): ?>
            <div class="small mt-1">
                <?= e(sprintf(lang('payment_order_created'), (int)$pendingOrder['id'])) ?>
                (<?= e($pendingOrder['server_name']) ?>, <?= (int)$pendingOrder['days'] ?> <?= e(lang('days')) ?> — <?= number_format((float)$pendingOrder['amount'], 2) ?> <?= e($pendingOrder['currency']) ?>)
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($plans as $plan): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h2 class="h5 fw-bold mb-0"><?= e($isRu ? $plan['name_ru'] : $plan['name_en']) ?></h2>
                        <?php if ($plan['discount_percent'] > 0): ?>
                            <span class="badge bg-success">-<?= (int)$plan['discount_percent'] ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="display-6 fw-bold text-primary"><?= number_format((float)$plan['amount'], 2) ?> <span class="fs-5 text-muted"><?= e($currency) ?></span></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold"><?= e(lang('payment_create_order')) ?></div>
            <div class="card-body">
                <?php if (empty($userServers)): ?>
                    <p class="text-muted"><?= e(lang('payment_no_servers')) ?></p>
                    <a href="/submit" class="btn btn-primary"><?= e(lang('submit_server')) ?></a>
                <?php else: ?>
                    <form method="POST" action="/premium">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Сервер</label>
                            <select name="server_id" class="form-select" required>
                                <?php foreach ($userServers as $srv): ?>
                                    <option value="<?= (int)$srv['id'] ?>"><?= e($srv['name']) ?> (<?= e($srv['address'] . ':' . (int)$srv['port']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold"><?= e(lang('payment_tariff')) ?></label>
                            <select name="tariff" class="form-select">
                                <?php foreach ($plans as $plan): ?>
                                    <option value="<?= e($plan['code']) ?>"><?= e($isRu ? $plan['name_ru'] : $plan['name_en']) ?> — <?= number_format((float)$plan['amount'], 2) ?> <?= e($currency) ?></option>
                                <?php endforeach; ?>
                                <option value="custom"><?= e(lang('payment_tariff_custom')) ?></option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Дней</label>
                            <input type="number" name="days" class="form-control" min="<?= (int)config('minimum_days', 1) ?>" max="<?= (int)config('maximum_days', 30) ?>" value="7">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Контакт (Telegram / Discord / Email)</label>
                            <input type="text" name="note" class="form-control" maxlength="200">
                        </div>
                        <button type="submit" class="btn btn-warning fw-semibold w-100"><?= e(lang('payment_create_order')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold"><?= e(lang('payment_orders_history')) ?></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>#</th><th>Сервер</th><th>Сумма</th><th>Статус</th><th><?= e(lang('payment_expires_at')) ?></th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($userPayments)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4"><?= e(lang('payment_no_orders')) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($userPayments as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($p['server_name']) ?></div>
                                <small class="text-muted"><?= e($p['tariff']) ?> (<?= (int)$p['days'] ?> <?= e(lang('days')) ?>)</small>
                            </td>
                            <td><?= number_format((float)$p['amount'], 2) ?> <?= e($p['currency']) ?></td>
                            <td>
                                <span class="badge <?= $p['status'] === 'paid' ? 'bg-success' : ($p['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                                    <?= e(lang('payment_status_' . $p['status'])) ?>
                                </span>
                            </td>
                            <td><?= !empty($p['expires_at']) ? e($p['expires_at']) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

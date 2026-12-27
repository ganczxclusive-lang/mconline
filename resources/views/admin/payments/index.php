<?php
declare(strict_types=1);
$currency = (string)config('payment_currency', 'USD');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0"><?= e(lang('payments_management')) ?></h1>
        <small class="text-muted"><?= e(lang('payment_gateway')) ?>: <code><?= e($activeGatewayName) ?></code> (<?= e(implode(', ', $availableGateways)) ?>)</small>
    </div>
    <form method="POST" action="/admin/payments/expire">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(lang('run_expiration_sweep')) ?></button>
    </form>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><?= e(lang('grant_vip_title')) ?></div>
    <div class="card-body">
        <form method="POST" action="/admin/payments/grant" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Сервер</label>
                <select name="server_id" class="form-select form-select-sm" required>
                    <?php foreach ($servers as $srv): ?>
                        <option value="<?= (int)$srv['id'] ?>">#<?= (int)$srv['id'] ?> <?= e($srv['name']) ?><?= (int)$srv['highlight'] === 1 ? ' [VIP]' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Тариф</label>
                <select name="tariff" class="form-select form-select-sm">
                    <option value="custom">custom</option>
                    <?php foreach ($plans as $plan): ?>
                        <option value="<?= e($plan['code']) ?>"><?= e($plan['code']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Дней</label>
                <input type="number" name="days" class="form-control form-control-sm" min="1" max="365" value="7" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Сумма (<?= e($currency) ?>)</label>
                <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" value="0.00">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-warning btn-sm fw-semibold w-100"><?= e(lang('grant_vip_submit')) ?></button>
            </div>
            <div class="col-12">
                <input type="text" name="note" class="form-control form-control-sm" maxlength="200" placeholder="Комментарий">
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr><th>ID</th><th>Сервер</th><th>Шлюз</th><th>Тариф</th><th>Сумма</th><th>Статус</th><th><?= e(lang('payment_expires_at')) ?></th><th class="text-end">Действия</th></tr>
            </thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($p['server_name']) ?></div>
                        <small class="text-muted"><?= e($p['username'] ?? '—') ?></small>
                    </td>
                    <td><code><?= e($p['gateway']) ?></code></td>
                    <td><?= e($p['tariff']) ?> (<?= (int)$p['days'] ?> <?= e(lang('days')) ?>)</td>
                    <td><?= number_format((float)$p['amount'], 2) ?> <?= e($p['currency']) ?></td>
                    <td>
                        <span class="badge <?= $p['status'] === 'paid' ? 'bg-success' : ($p['status'] === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                            <?= e(lang('payment_status_' . $p['status'])) ?>
                        </span>
                    </td>
                    <td><?= !empty($p['expires_at']) ? e($p['expires_at']) : '—' ?></td>
                    <td class="text-end">
                        <?php if ($p['status'] === 'pending'): ?>
                            <form method="POST" action="/admin/payments/<?= (int)$p['id'] ?>/approve" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($p['status'] === 'paid' || $p['status'] === 'pending'): ?>
                            <form method="POST" action="/admin/payments/<?= (int)$p['id'] ?>/revoke" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Payment;
use App\Models\Server;
use App\Payments\PaymentGatewayManager;

final class PaymentController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $manager = new PaymentGatewayManager();
        $payments = Payment::listForUser(0, true);
        $servers = Server::forUser(0, true);

        render('admin/payments/index', [
            'title' => lang('payments_management'),
            'payments' => $payments,
            'servers' => $servers,
            'plans' => Payment::plans(),
            'activeGatewayName' => $manager->active()->getName(),
            'availableGateways' => $manager->names(),
        ]);
    }

    public function grant(): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/payments');
        }
        $serverId = (int)($_POST['server_id'] ?? 0);
        $server = Server::findById($serverId);
        if ($server === null) {
            flash('error', lang('server_not_found'));
            redirect('/admin/payments');
        }

        $days = max(1, min(365, (int)($_POST['days'] ?? 7)));
        $amount = max(0.0, (float)($_POST['amount'] ?? 0));
        $tariff = trim((string)($_POST['tariff'] ?? 'custom'));
        $note = trim((string)($_POST['note'] ?? 'Ручная активация администратором'));
        $gateway = (new PaymentGatewayManager())->active()->getName();

        $paymentId = Payment::createOrder(
            $serverId,
            (int)$server['user_id'],
            $gateway,
            $tariff,
            $days,
            $amount,
            (string)config('payment_currency', 'USD'),
            $note
        );
        $exp = Payment::activateHighlight($paymentId);
        flash('success', sprintf(lang('vip_granted_success'), (string)$exp));
        redirect('/admin/payments');
    }

    /** @param array<string, string> $params */
    public function approve(array $params): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/payments');
        }
        $id = (int)($params['id'] ?? 0);
        $payment = Payment::findById($id);
        if ($payment === null || $payment['status'] !== 'pending') {
            flash('error', lang('no_payments_found'));
            redirect('/admin/payments');
        }
        Payment::activateHighlight($id);
        flash('success', sprintf(lang('vip_approved_success'), $id));
        redirect('/admin/payments');
    }

    /** @param array<string, string> $params */
    public function revoke(array $params): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/payments');
        }
        Payment::revoke((int)($params['id'] ?? 0));
        flash('success', lang('vip_revoked_success'));
        redirect('/admin/payments');
    }

    public function expire(): void
    {
        Auth::requireAdmin();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/admin/payments');
        }
        $res = Payment::expireVipHighlights();
        flash('success', sprintf(lang('vip_sweep_done'), $res['expired_payments'], $res['revoked_servers']));
        redirect('/admin/payments');
    }
}

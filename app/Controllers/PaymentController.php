<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Payment;
use App\Models\Server;
use App\Payments\PaymentGatewayManager;

final class PaymentController
{
    public function showPremium(): void
    {
        $user = Auth::requireAuth();
        $manager = new PaymentGatewayManager();
        $gateway = $manager->active();

        $userServers = Server::forUser((int)$user['id'], ($user['role'] ?? 'user') === 'admin');
        $userPayments = Payment::listForUser((int)$user['id'], ($user['role'] ?? 'user') === 'admin');
        $pendingId = isset($_GET['pending']) ? (int)$_GET['pending'] : 0;
        $pendingOrder = null;
        if ($pendingId > 0) {
            foreach ($userPayments as $p) {
                if ((int)$p['id'] === $pendingId && $p['status'] === 'pending') {
                    $pendingOrder = $p;
                    break;
                }
            }
        }

        render('payments/premium', [
            'title' => lang('purchase_highlight'),
            'plans' => Payment::plans(),
            'userServers' => $userServers,
            'userPayments' => $userPayments,
            'pendingOrder' => $pendingOrder,
            'activeGatewayName' => $gateway->getName(),
            'isOnlineEnabled' => $gateway->isOnlineEnabled(),
        ]);
    }

    public function createOrder(): void
    {
        $user = Auth::requireAuth();
        if (!Security::verifyCsrf()) {
            flash('error', lang('invalid_csrf'));
            redirect('/premium');
        }

        $serverId = (int)($_POST['server_id'] ?? 0);
        $server = Server::findById($serverId);
        if ($server === null || (($user['role'] ?? 'user') !== 'admin' && (int)$server['user_id'] !== (int)$user['id'])) {
            flash('error', lang('server_not_found'));
            redirect('/premium');
        }

        $tariffCode = trim((string)($_POST['tariff'] ?? ''));
        $requestedDays = (int)($_POST['days'] ?? 7);
        $price = Payment::calculatePrice($tariffCode, $requestedDays);
        $note = trim((string)($_POST['note'] ?? ''));
        $currency = (string)config('payment_currency', 'USD');

        $manager = new PaymentGatewayManager();
        $gateway = $manager->active();

        $paymentId = Payment::createOrder(
            $serverId,
            (int)$user['id'],
            $gateway->getName(),
            $price['tariff'],
            $price['days'],
            $price['amount'],
            $currency,
            $note
        );

        $redirectUrl = $gateway->createPayment(
            $paymentId,
            $price['amount'],
            $currency,
            "VIP highlight for {$server['name']} ({$price['days']}d)"
        );

        flash('info', sprintf(lang('payment_order_created'), $paymentId));
        redirect($redirectUrl);
    }

    /** @param array<string, string> $params */
    public function webhook(array $params): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $gatewayName = (string)($params['gateway'] ?? '');
        $manager = new PaymentGatewayManager();
        $gateway = $manager->get($gatewayName);
        if ($gateway === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Unknown payment gateway']);
            return;
        }

        $raw = (string)file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        $payload = is_array($decoded) ? $decoded : $_POST;
        $headers = function_exists('getallheaders') ? (array)getallheaders() : [];

        $verifiedId = $gateway->handleWebhook($payload, $headers);
        if ($verifiedId === null || $verifiedId <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Webhook rejected or unsupported']);
            return;
        }

        $payment = Payment::findById($verifiedId);
        if ($payment === null || $payment['gateway'] !== $gateway->getName()) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Payment not found']);
            return;
        }
        if ($payment['status'] === 'paid') {
            echo json_encode(['ok' => true, 'already_paid' => true, 'payment_id' => $verifiedId]);
            return;
        }
        if ($payment['status'] !== 'pending') {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Invalid payment status']);
            return;
        }

        Payment::activateHighlight($verifiedId);
        echo json_encode(['ok' => true, 'payment_id' => $verifiedId]);
    }
}

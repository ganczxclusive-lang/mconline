<?php
declare(strict_types=1);

use App\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Controllers\Admin\TagController as AdminTagController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\PaymentController;
use App\Controllers\SeoController;
use App\Controllers\ServerController;
use App\Controllers\TagController;

/** @var \App\Core\Router $router */

// Public Minecraft catalog & homepage
$router->get('/', [HomeController::class, 'index']);
$router->get('/servers', [ServerController::class, 'index']);
$router->get('/server/{addressPort}', [ServerController::class, 'show']);
$router->get('/submit', [ServerController::class, 'showSubmit']);
$router->post('/submit', [ServerController::class, 'submit']);
$router->post('/server/{address}/{port}/vote', [ServerController::class, 'vote']);
$router->post('/server/{address}/{port}/comment', [ServerController::class, 'comment']);
$router->post('/server/{address}/{port}/ping', [ServerController::class, 'ping']);

// SEF SEO Landing Pages
$router->get('/version/{slug}', [TagController::class, 'version']);
$router->get('/mode/{slug}', [TagController::class, 'mode']);
$router->get('/mods/{slug}', [TagController::class, 'mod']);

// SEO endpoints
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);

// Auth
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/logout', [AuthController::class, 'logout']);

// Monetization & Pluggable Payment Gateways (No PayPal)
$router->get('/premium', [PaymentController::class, 'showPremium']);
$router->post('/premium', [PaymentController::class, 'createOrder']);
$router->post('/payments/webhook/{gateway}', [PaymentController::class, 'webhook']);

// Admin SEO Tags CRUD
$router->get('/admin/tags', [AdminTagController::class, 'index']);
$router->get('/admin/tags/create', [AdminTagController::class, 'showCreate']);
$router->post('/admin/tags/create', [AdminTagController::class, 'create']);
$router->get('/admin/tags/edit/{id}', [AdminTagController::class, 'showEdit']);
$router->post('/admin/tags/edit/{id}', [AdminTagController::class, 'update']);
$router->post('/admin/tags/delete/{id}', [AdminTagController::class, 'delete']);

// Admin Payments & Manual VIP Management
$router->get('/admin/payments', [AdminPaymentController::class, 'index']);
$router->post('/admin/payments/grant', [AdminPaymentController::class, 'grant']);
$router->post('/admin/payments/{id}/approve', [AdminPaymentController::class, 'approve']);
$router->post('/admin/payments/{id}/revoke', [AdminPaymentController::class, 'revoke']);
$router->post('/admin/payments/expire', [AdminPaymentController::class, 'expire']);

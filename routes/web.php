<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\DashboardController;
use App\Controllers\DisconnectionController;
use App\Controllers\PaymentController;
use App\Controllers\SettingsController;
use App\Controllers\SubscriberController;
use App\Controllers\WorkOrderController;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\CsrfMiddleware;
use App\Core\Middleware\RoleMiddleware;
use App\Core\Router;

$router = new Router();

$router->get('/', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get(
    '/dashboard',
    [DashboardController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);

$router->get(
    '/settings',
    [SettingsController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/backup',
    [SettingsController::class, 'backupPage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/backup/download',
    [SettingsController::class, 'downloadBackup'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/plans',
    [SettingsController::class, 'plansPage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/users',
    [SettingsController::class, 'usersPage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/profile',
    [SettingsController::class, 'profilePage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/settings/branding',
    [SettingsController::class, 'brandingPage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->get(
    '/activity-logs',
    [SettingsController::class, 'activityLogsPage'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/backup',
    [SettingsController::class, 'backup'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/backup/delete',
    [SettingsController::class, 'deleteBackup'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/plans',
    [SettingsController::class, 'createPlan'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/plans/update',
    [SettingsController::class, 'updatePlan'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/users',
    [SettingsController::class, 'createUser'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/profile',
    [SettingsController::class, 'updateProfile'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/profile/password',
    [SettingsController::class, 'updateProfilePassword'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);
$router->post(
    '/settings/branding',
    [SettingsController::class, 'updateBranding'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);

$router->get(
    '/subscribers',
    [SubscriberController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor', 'front_desk']]]]
);
$router->get(
    '/subscribers/details',
    [SubscriberController::class, 'details'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor', 'front_desk']]]]
);
$router->get(
    '/masterlist',
    [SubscriberController::class, 'masterlist'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);
$router->get(
    '/masterlist/export',
    [SubscriberController::class, 'exportMasterlist'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);
$router->get(
    '/subscribers/create',
    [SubscriberController::class, 'create'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);
$router->post(
    '/subscribers',
    [SubscriberController::class, 'store'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);
$router->post(
    '/subscribers/update',
    [SubscriberController::class, 'update'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);
$router->post(
    '/subscribers/update-status',
    [SubscriberController::class, 'updateStatus'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);
$router->post(
    '/subscribers/delete',
    [SubscriberController::class, 'delete'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);

$router->get(
    '/billing',
    [BillingController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);
$router->post(
    '/billing/generate',
    [BillingController::class, 'generate'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);

$router->get(
    '/payments',
    [PaymentController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);
$router->post(
    '/payments',
    [PaymentController::class, 'store'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);

$router->get(
    '/soa',
    [PaymentController::class, 'soa'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor', 'front_desk']]]]
);
$router->get(
    '/soa/subscriber-summary',
    [PaymentController::class, 'soaSubscriberSummary'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor', 'front_desk']]]]
);
$router->get(
    '/soa/subscriber-paid-bills',
    [PaymentController::class, 'soaSubscriberPaidBills'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor', 'front_desk']]]]
);

$router->get(
    '/workorders',
    [WorkOrderController::class, 'index'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);
$router->post(
    '/workorders',
    [WorkOrderController::class, 'store'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);
$router->get(
    '/workorders/print',
    [WorkOrderController::class, 'print'],
    [AuthMiddleware::class, [RoleMiddleware::class, [['admin', 'front_desk']]]]
);

$router->post(
    '/disconnections/check',
    [DisconnectionController::class, 'check'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin']]]]
);

$router->post(
    '/reactivations',
    [DisconnectionController::class, 'reactivate'],
    [AuthMiddleware::class, CsrfMiddleware::class, [RoleMiddleware::class, [['admin', 'supervisor']]]]
);

return $router;

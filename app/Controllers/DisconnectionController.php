<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Services\DisconnectionService;

final class DisconnectionController extends Controller
{
    private DisconnectionService $service;

    public function __construct()
    {
        $this->service = new DisconnectionService();
    }

    public function check(Request $request)
    {
        try {
            $count = $this->service->processOverdueDisconnects($this->actorUserId());
            Session::flash('success', 'Subscribers marked for reactivation: ' . $count);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Disconnection check failed: ' . $exception->getMessage());
        }

        return $this->redirect('/billing');
    }

    public function reactivate(Request $request)
    {
        $subscriberId = (int) $request->input('subscriber_id', 0);
        $percentage = (float) $request->input('reactivation_percentage', (string) config('billing.default_reactivation_percentage', 10));

        if ($subscriberId <= 0 || $percentage <= 0) {
            Session::flash('error', 'Invalid reactivation request.');
            return $this->redirect('/subscribers');
        }

        try {
            $result = $this->service->reactivate($subscriberId, $percentage, $this->actorUserId());
            Session::flash(
                'success',
                'Reactivated subscriber #' . $subscriberId . '. Total required payment: ' . money((float) $result['total_required'])
            );
        } catch (\Throwable $exception) {
            Session::flash('error', 'Reactivation failed: ' . $exception->getMessage());
        }

        return $this->redirect('/subscribers');
    }
}

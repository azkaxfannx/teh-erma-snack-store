<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Fulfillment;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderLabelController extends Controller
{
    public function __invoke(Request $request, Order $order): View
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || ! in_array($user->role, [UserRole::Owner, UserRole::Admin, UserRole::Produksi], true)) {
            abort(403);
        }

        if ($order->fulfillment === Fulfillment::Pickup) {
            abort(404);
        }

        $order->loadMissing(['items', 'customer']);

        return view('admin.order-label', [
            'order' => $order,
        ]);
    }
}

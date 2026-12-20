<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuOrder;
use App\Services\MenuOrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuOrderController extends Controller
{
    public function index(Request $request)
    {
        $show = $request->query('show', 'open');
        $orders = MenuOrder::with('items', 'handler')
            ->when($show === 'open', fn ($q) => $q->whereIn('status', ['new', 'preparing', 'on_the_way']))
            ->when($show === 'today', fn ($q) => $q->where('created_at', '>=', now()->startOfDay()))
            ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'preparing' THEN 1 WHEN 'on_the_way' THEN 2 ELSE 3 END")
            ->latest()->limit(200)->get();

        return view(\App\Support\StaffApp::view('admin.orders'), [
            'orders' => $orders,
            'show' => $show,
            'todayTotal' => MenuOrder::where('created_at', '>=', now()->startOfDay())->where('status', 'delivered')->sum('total'),
            'latestId' => (int) MenuOrder::max('id'),
        ]);
    }

    /** Polled by the orders screen to ring and refresh when a new order arrives. */
    public function feed()
    {
        return response()->json([
            'latest_id' => (int) MenuOrder::max('id'),
            'new_count' => MenuOrder::where('status', 'new')->count(),
        ]);
    }

    public function update(Request $request, MenuOrder $order, MenuOrderService $orders)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(MenuOrder::STATUSES))],
            'reason' => 'nullable|string|max:200',
        ]);
        $orders->move($order, $data['status'], $request->user(), $data['reason'] ?? null);

        return back()->with('ok', "الطلب {$order->code}: {$order->statusLabel()}.");
    }
}

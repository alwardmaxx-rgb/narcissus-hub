<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuOrder;
use App\Models\MenuOrderItem;
use App\Services\MenuOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Staff app: guest food orders and the menu. */
class RestaurantController extends Controller
{
    public function orders(Request $request): JsonResponse
    {
        $show = $request->query('show', 'open');
        $orders = MenuOrder::with('items', 'handler')
            ->when($show === 'open', fn ($q) => $q->whereIn('status', ['new', 'preparing', 'on_the_way']))
            ->when($show === 'today', fn ($q) => $q->where('created_at', '>=', now()->startOfDay()))
            ->orderByRaw("CASE status WHEN 'new' THEN 0 WHEN 'preparing' THEN 1 WHEN 'on_the_way' THEN 2 ELSE 3 END")
            ->latest()->latest('id')->limit(100)->get();

        return response()->json([
            'orders' => $orders->map(fn (MenuOrder $order): array => $this->present($order)),
            'today_total' => (int) MenuOrder::where('created_at', '>=', now()->startOfDay())->where('status', 'delivered')->sum('total'),
        ]);
    }

    public function moveOrder(Request $request, MenuOrder $order, MenuOrderService $service): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(MenuOrder::STATUSES))],
            'reason' => 'required_if:status,cancelled|nullable|string|max:200',
        ], ['reason.required_if' => 'اكتب سبب الإلغاء.']);
        $service->move($order, $data['status'], $request->user(), $data['reason'] ?? null);

        return response()->json(['message' => "الطلب {$order->code}: {$order->statusLabel()}.", 'order' => $this->present($order->load('items', 'handler'))]);
    }

    public function menu(): JsonResponse
    {
        return response()->json(['categories' => MenuCategory::orderBy('sort')->with('items')->get()->map(fn (MenuCategory $c): array => [
            'id' => $c->id, 'name' => $c->name, 'active' => $c->active,
            'items' => $c->items->map(fn (MenuItem $item): array => $this->item($item)),
        ])]);
    }

    /** Price and availability; names and photos stay in the office panel. */
    public function updateItem(Request $request, MenuItem $item): JsonResponse
    {
        $item->update($request->validate(['available' => 'sometimes|required|boolean', 'price' => 'sometimes|nullable|integer|min:0']));

        return response()->json(['message' => $item->name.': تم الحفظ.', 'item' => $this->item($item)]);
    }

    /** @return array<string, mixed> */
    private function item(MenuItem $item): array
    {
        return ['id' => $item->id, 'name' => $item->name, 'price' => $item->price, 'available' => $item->available, 'image' => $item->imageUrl()];
    }

    /** @return array<string, mixed> */
    private function present(MenuOrder $order): array
    {
        return [
            'code' => $order->code, 'status' => $order->status, 'status_label' => $order->statusLabel(),
            'next' => MenuOrder::NEXT[$order->status] ?? [],
            'location_type' => $order->location_type, 'location' => $order->location, 'where' => $order->whereLabel(),
            'guest_name' => $order->guest_name, 'guest_phone' => $order->guest_phone, 'notes' => $order->notes,
            'total' => $order->total, 'handler' => $order->handler?->name, 'cancel_reason' => $order->cancel_reason,
            'at' => $order->created_at?->toIso8601String(),
            'items' => $order->items->map(fn (MenuOrderItem $i): array => ['name' => $i->name, 'quantity' => $i->quantity, 'line_total' => $i->line_total]),
        ];
    }
}

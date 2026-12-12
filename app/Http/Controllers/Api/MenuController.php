<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuOrder;
use App\Services\MenuOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    /** The menu as guests see it: active categories, every item with whether it can be ordered now. */
    public static function menu(): array
    {
        return MenuCategory::where('active', true)->orderBy('sort')->with('items')->get()
            ->map(fn (MenuCategory $c) => [
                'id' => $c->id, 'name' => $c->name, 'name_en' => $c->name_en,
                'items' => $c->items->filter(fn (MenuItem $i) => $i->price !== null)->values()->map(fn (MenuItem $i) => [
                    'id' => $i->id, 'name' => $i->name, 'name_en' => $i->name_en, 'price' => $i->price,
                    'kcal' => $i->kcal, 'image' => $i->imageUrl(), 'available' => $i->available,
                ]),
            ])->filter(fn ($c) => $c['items']->isNotEmpty())->values()->all();
    }

    public function index(): JsonResponse
    {
        return response()->json(['categories' => self::menu()]);
    }

    public function store(Request $request, MenuOrderService $orders): JsonResponse
    {
        $request->merge(['guest_phone' => preg_replace('/[\s\-()]/', '', (string) $request->input('guest_phone')) ?: null]);
        $data = $request->validate([
            'guest_name' => 'required|string|max:80',
            'guest_phone' => ['nullable', 'regex:/^(\+?967|00967)?0?7\d{8}$/'],
            'location_type' => ['required', Rule::in(array_keys(MenuOrder::LOCATIONS))],
            'location' => 'required_unless:location_type,pickup|nullable|string|max:20',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:40',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:50',
        ], [
            'guest_phone.regex' => 'رقم الجوال غير صحيح. مثال: 777123456',
            'location.required_unless' => 'اكتب رقم الغرفة أو الطاولة.',
            'items.required' => 'السلة فارغة.',
        ]);

        $order = $orders->place($data);

        return response()->json($this->present($order), 201);
    }

    public function show(MenuOrder $order): JsonResponse
    {
        return response()->json($this->present($order->load('items')));
    }

    private function present(MenuOrder $order): array
    {
        return [
            'code' => $order->code,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'where' => $order->whereLabel(),
            'total' => $order->total,
            'cancel_reason' => $order->cancel_reason,
            'created_at' => $order->created_at?->toIso8601String(),
            'items' => $order->items->map(fn ($i) => ['name' => $i->name, 'quantity' => $i->quantity, 'line_total' => $i->line_total]),
        ];
    }
}

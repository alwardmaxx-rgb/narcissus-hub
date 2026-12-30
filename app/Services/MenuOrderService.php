<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\MenuOrder;
use App\Models\User;
use App\Services\Sms\SmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MenuOrderService
{
    public function __construct(private SmsService $sms) {}

    /**
     * @param  array{guest_name:string,guest_phone:?string,location_type:string,location:?string,notes:?string,items:array<int,array{id:int,quantity:int}>}  $data
     */
    public function place(array $data): MenuOrder
    {
        $wanted = collect($data['items'])->groupBy('id')->map(fn ($rows) => (int) $rows->sum('quantity'));
        $items = MenuItem::with('category')->whereIn('id', $wanted->keys())->get()->keyBy('id');

        $unavailable = $wanted->keys()->reject(fn ($id) => $items->get($id)?->orderable());
        if ($unavailable->isNotEmpty()) {
            $names = $unavailable->map(fn ($id) => $items->get($id)?->name)->filter()->implode('، ');
            throw ValidationException::withMessages(['items' => 'بعض الأصناف غير متوفرة الآن'.($names ? ": {$names}" : '').'. احذفها من السلة وأعد المحاولة.']);
        }

        $order = DB::transaction(function () use ($data, $wanted, $items) {
            $order = MenuOrder::create([
                'code' => $this->newCode(),
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'location_type' => $data['location_type'],
                'location' => $data['location_type'] === 'pickup' ? null : ($data['location'] ?? null),
                'notes' => $data['notes'] ?? null,
                'total' => 0,
                'status' => 'new',
            ]);
            $total = 0;
            foreach ($wanted as $id => $qty) {
                $item = $items[$id];
                $line = $item->price * $qty;
                $total += $line;
                $order->items()->create([
                    'menu_item_id' => $item->id, 'name' => $item->name, 'price' => $item->price,
                    'quantity' => $qty, 'line_total' => $line,
                ]);
            }
            $order->update(['total' => $total]);

            return $order;
        });

        $this->notifyStaff($order->load('items'));

        return $order;
    }

    public function move(MenuOrder $order, string $status, User $by, ?string $reason = null): MenuOrder
    {
        if (! in_array($status, MenuOrder::NEXT[$order->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'لا يمكن نقل الطلب من "'.$order->statusLabel().'" إلى "'.(MenuOrder::STATUSES[$status] ?? $status).'".']);
        }
        $order->status = $status;
        $order->handled_by ??= $by->id;
        if ($status === 'preparing') {
            $order->accepted_at = now();
        }
        if ($status === 'delivered') {
            $order->delivered_at = now();
        }
        if ($status === 'cancelled') {
            $order->cancel_reason = $reason;
        }
        $order->save();

        return $order;
    }

    private function notifyStaff(MenuOrder $order): void
    {
        $phones = collect(config('hotel.order_notify_phones'));
        if ($phones->isEmpty()) {
            return;
        }
        $lines = $order->items->map(fn ($i) => "{$i->quantity}× {$i->name}")->implode("\n");
        $body = "طلب جديد {$order->code} - {$order->whereLabel()}\n{$order->guest_name}\n{$lines}\nالإجمالي: ".number_format($order->total).' ريال';
        foreach ($phones as $phone) {
            $this->sms->send($phone, 'menu_order', $body);
        }
    }

    private function newCode(): string
    {
        do {
            $code = 'OR'.strtoupper(Str::random(5));
        } while (MenuOrder::where('code', $code)->exists());

        return $code;
    }
}

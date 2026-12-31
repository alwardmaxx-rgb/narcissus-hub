<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\AppToken;
use App\Models\Booking;
use App\Models\MenuOrder;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Models\StaffTask;
use App\Models\User;
use App\Support\StaffApp;
use Illuminate\Http\Request;

/** The Android staff app: its start page, account page, sign-in key and notifications feed. */
class StaffAppController extends Controller
{
    public function home(Request $request)
    {
        return redirect(StaffApp::home($request->user()));
    }

    public function account(Request $request)
    {
        return view('app.account', ['user' => $request->user()]);
    }

    /** Called once by the app after signing in: gives the phone its key for the feed. */
    public function token(Request $request)
    {
        $data = $request->validate(['device' => 'nullable|string|max:150']);
        $user = $request->user();
        abort_unless(StaffApp::sections($user), 403);

        return response()->json([
            'token' => AppToken::issue($user, $data['device'] ?? null),
            'name' => $user->name,
            'role' => User::ROLES[$user->role] ?? $user->role,
        ]);
    }

    /** Signing out on the phone: the key stops working. */
    public function revoke(Request $request)
    {
        $request->attributes->get('app_token')?->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * What is waiting for this employee, by their role. The app checks every 30 seconds and rings
     * for any key it has not seen before. Keys are stable ("order:12"), so nothing rings twice.
     */
    public function feed(Request $request)
    {
        $user = $request->user();
        $items = collect();

        if ($user->hasPermission('payments.review')) {
            Payment::with('booking', 'wallet')->where('status', 'submitted')->latest('id')->limit(20)->get()
                ->each(fn (Payment $p) => $items->push($this->item('payment', $p->id, 'دفعة جديدة للمراجعة',
                    ($p->wallet?->name ?? '').' · '.number_format($p->amount).' ريال · حجز '.$p->booking?->code,
                    route('admin.payments'), $p->created_at)));
        }

        if ($user->hasPermission('orders.manage')) {
            MenuOrder::with('items')->where('status', 'new')->latest('id')->limit(20)->get()
                ->each(fn (MenuOrder $o) => $items->push($this->item('order', $o->id, 'طلب جديد · '.$o->whereLabel(),
                    $o->items->map(fn ($i) => $i->quantity.'× '.$i->name)->implode('، '),
                    route('admin.orders'), $o->created_at)));
        }

        if ($user->hasPermission('requests.handle')) {
            ServiceRequest::with('room')->where('status', 'new')
                // Extending a stay or a late checkout waits for the front desk.
                ->when(! $user->hasPermission('bookings.manage'), fn ($q) => $q->whereNotIn('type', ['extend', 'late_checkout']))
                ->latest('id')->limit(20)->get()
                ->each(fn (ServiceRequest $r) => $items->push($this->item('request', $r->id,
                    ($r->room ? 'غرفة '.$r->room->number.': ' : '').ServiceRequest::TYPES[$r->type],
                    $r->summary(), route('staff.requests'), $r->created_at)));
        }

        if ($user->hasPermission('staff.app') && in_array($user->role, ['housekeeping', 'supervisor', 'manager', 'admin'], true)) {
            StaffTask::with('room')->where('status', 'open')->whereDate('due_date', '<=', today()->addDay())
                ->when($user->role === 'housekeeping', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $user->id)))
                ->latest('id')->limit(20)->get()
                ->each(fn (StaffTask $t) => $items->push($this->item('task', $t->id, 'مهمة جديدة',
                    $t->title, route('staff.tasks'), $t->created_at)));
        }

        if ($user->hasPermission('bookings.manage')) {
            Booking::with('facility')->where('status', BookingStatus::AwaitingConfirmation)->latest('id')->limit(20)->get()
                ->each(fn (Booking $b) => $items->push($this->item('booking', $b->id, 'حجز بانتظار تأكيدك · '.$b->code,
                    $b->guest_name.' · '.$b->facility?->name.' · '.$b->start_date->format('m-d'),
                    route('admin.bookings.show', $b), $b->updated_at)));
            Booking::with('facility')->where('status', BookingStatus::Confirmed)->whereNull('ezee_reservation_no')
                ->where('confirmed_at', '>=', now()->subDays(3))->latest('id')->limit(20)->get()
                ->each(fn (Booking $b) => $items->push($this->item('booking', $b->id, 'حجز مؤكد · '.$b->code,
                    $b->guest_name.' · '.$b->facility?->name.' · '.$b->start_date->format('m-d').' (بانتظار eZee)',
                    route('admin.bookings.show', $b), $b->confirmed_at)));
        }

        return response()->json([
            'name' => $user->name,
            'role' => User::ROLES[$user->role] ?? $user->role,
            'counts' => $items->countBy('type'),
            'items' => $items->sortByDesc('at')->values(),
        ]);
    }

    private function item(string $type, int $id, string $title, string $body, string $url, $at): array
    {
        return ['key' => "{$type}:{$id}", 'type' => $type, 'title' => $title, 'body' => trim($body, ' ·'), 'url' => $url, 'at' => $at?->toIso8601String()];
    }
}

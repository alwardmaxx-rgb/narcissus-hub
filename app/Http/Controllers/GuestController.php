<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\ServiceItem;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Services\GuestService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The guest's own pages, opened from the SMS links or the QR code in the room. No login: the link holds a secret. */
class GuestController extends Controller
{
    public const ID_TYPES = ['national' => 'بطاقة شخصية', 'passport' => 'جواز سفر', 'family' => 'بطاقة عائلية', 'other' => 'أخرى'];

    public const LATE_TIMES = ['14:00' => '2 ظهراً', '16:00' => '4 عصراً', '18:00' => '6 مساءً'];

    /** QR code in the room: opens the page of whoever is staying there today. */
    public function room(string $token)
    {
        $room = Room::with('facility')->where('token', $token)->firstOrFail();
        $booking = $room->currentBooking();

        return $booking ? redirect()->to($booking->guestUrl()) : view('guest.no-stay', compact('room'));
    }

    public function stay(Booking $booking, string $token)
    {
        $this->check($booking, $token);
        $booking->load('facility', 'rooms', 'charges', 'payments');

        return view('guest.stay', [
            'booking' => $booking,
            'token' => $token,
            'items' => ServiceItem::where('active', true)->orderBy('sort')->orderBy('name')->get()->groupBy('category'),
            'requests' => $booking->serviceRequests()->limit(20)->get(),
            'guest' => Guest::byPhone($booking->guest_phone),
        ]);
    }

    /** Polled by the page so the guest sees «قيد التنفيذ» → «تم التوصيل» without refreshing. */
    public function status(Booking $booking, string $token)
    {
        $this->check($booking, $token);

        return response()->json($booking->serviceRequests()->limit(20)->get()
            ->map(fn (ServiceRequest $r) => ['id' => $r->id, 'status' => $r->status, 'label' => $r->statusLabel(), 'note' => $r->staff_note]));
    }

    public function order(Request $request, Booking $booking, string $token, GuestService $guests)
    {
        $this->check($booking, $token);
        $data = $request->validate([
            'type' => 'required|in:food,housekeeping,maintenance',
            'qty' => 'array', 'qty.*' => 'nullable|integer|min:0|max:20',
            'notes' => 'nullable|string|max:300',
        ]);
        $chosen = ServiceItem::where('active', true)->where('category', $data['type'])->whereIn('id', array_keys(array_filter($data['qty'] ?? [])))->get();
        $items = $chosen->map(fn ($i) => ['name' => $i->name, 'qty' => (int) $data['qty'][$i->id], 'price' => (int) $i->price])->values()->all();
        if (! $items && blank($data['notes'] ?? null)) {
            return back()->withErrors(['type' => 'اختر صنفاً واحداً على الأقل أو اكتب طلبك.']);
        }
        $guests->request($booking, $data['type'], $items, $data['notes'] ?? null);

        return redirect()->to($booking->guestUrl().'#requests')->with('ok', 'وصل طلبك ✓ ستتغير حالته هنا تلقائياً.');
    }

    public function extend(Request $request, Booking $booking, string $token, GuestService $guests)
    {
        $this->check($booking, $token);
        $data = $request->validate(['kind' => 'required|in:extend,late', 'nights' => 'required_if:kind,extend|nullable|integer|min:1|max:14',
            'until' => 'required_if:kind,late|nullable|in:'.implode(',', array_keys(self::LATE_TIMES))]);
        $open = $booking->serviceRequests()->whereIn('type', ['extend', 'late_checkout'])->whereIn('status', ['new', 'in_progress'])->exists();
        if ($open) {
            return back()->withErrors(['kind' => 'لديك طلب قيد المراجعة بالفعل.']);
        }
        $data['kind'] === 'extend'
            ? $guests->requestExtend($booking, (int) $data['nights'])
            : $guests->requestLateCheckout($booking, self::LATE_TIMES[$data['until']]);

        return redirect()->to($booking->guestUrl().'#requests')->with('ok', 'أُرسل طلبك للاستقبال، وتصلك رسالة بالرد.');
    }

    public function precheckin(Booking $booking, string $token)
    {
        $this->check($booking, $token);

        return view('guest.precheckin', ['booking' => $booking->load('facility'), 'token' => $token]);
    }

    public function savePrecheckin(Request $request, Booking $booking, string $token)
    {
        $this->check($booking, $token);
        abort_unless(in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::AwaitingConfirmation, BookingStatus::UnderReview, BookingStatus::PendingPayment], true) && ! $booking->checked_out_at, 422);
        $data = $request->validate([
            'id_type' => 'required|in:'.implode(',', array_keys(self::ID_TYPES)),
            'id_number' => 'required|string|max:40',
            'id_photo' => ($booking->id_file ? 'nullable' : 'required').'|image|max:6144',
            'arrival_time' => 'nullable|string|max:20',
        ], ['id_photo.required' => 'أرفق صورة الهوية.', 'id_photo.image' => 'الملف يجب أن يكون صورة.', 'id_photo.max' => 'حجم الصورة كبير (الحد 6 ميجا).']);

        if ($request->hasFile('id_photo')) {
            // Private disk (storage/app/private): not reachable from the web; staff view it through the panel.
            $path = $request->file('id_photo')->storeAs('ids', $booking->code.'-'.Str::random(12).'.'.$request->file('id_photo')->extension(), 'local');
            if ($booking->id_file) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($booking->id_file);
            }
            $data['id_file'] = $path;
        }
        unset($data['id_photo']);
        $booking->update($data + ['precheckin_at' => now()]);

        return redirect()->to($booking->guestUrl('precheckin'))->with('ok', 'تم تسجيل دخولك المسبق ✓ عند وصولك فقط استلم المفتاح.');
    }

    public function review(Booking $booking, string $token)
    {
        $this->check($booking, $token);

        return view('guest.review', ['booking' => $booking, 'token' => $token, 'review' => $booking->review, 'google' => Setting::get('google_review_url')]);
    }

    public function saveReview(Request $request, Booking $booking, string $token, GuestService $guests)
    {
        $this->check($booking, $token);
        abort_unless($booking->status === BookingStatus::Confirmed, 422);
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'comment' => 'nullable|string|max:1000'], ['rating.required' => 'اختر عدد النجوم.']);
        $guests->review($booking, (int) $data['rating'], $data['comment'] ?? null);

        return redirect()->to($booking->guestUrl('review'));
    }

    public function googleClicked(Booking $booking, string $token)
    {
        $this->check($booking, $token);
        $booking->review?->update(['sent_to_google' => true]);

        return redirect()->away(Setting::get('google_review_url') ?: '/');
    }

    private function check(Booking $booking, string $token): void
    {
        abort_unless(hash_equals($booking->guestToken(), $token), 404);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Campaign;
use App\Models\Coupon;
use App\Models\Facility;
use App\Models\Guest;
use App\Models\Review;
use App\Models\ServiceItem;
use App\Models\Setting;
use App\Services\GuestService;
use App\Services\Sms\Templates;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Guests and loyalty, reviews, room-service menu, room QR codes and marketing campaigns. */
class GuestsController extends Controller
{
    public function index(Request $request)
    {
        $guests = Guest::query()
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('phone', 'like', '%'.ltrim($t, '0').'%')))
            ->orderByDesc($request->sort === 'recent' ? 'last_stay_on' : 'points')->paginate(50);

        return view('admin.guests', compact('guests'));
    }

    public function show(Guest $guest)
    {
        $bookings = Booking::with('facility')->where(fn ($q) => $q->where('guest_phone', 'like', '%'.substr($guest->phone, 3)))->latest()->limit(30)->get();

        return view('admin.guest', [
            'guest' => $guest,
            'bookings' => $bookings,
            'transactions' => $guest->transactions()->with('booking', 'user')->limit(50)->get(),
            'coupons' => Coupon::where('phone', $guest->phone)->latest()->limit(20)->get(),
        ]);
    }

    public function redeem(Request $request, Guest $guest, GuestService $guests)
    {
        $data = $request->validate(['reward' => 'required|in:discount,free_night']);
        $coupon = $guests->redeem($guest, $data['reward'], $request->user());

        return back()->with('ok', "تم الاستبدال: {$coupon->label()} بالكود {$coupon->code}، وأُرسل للضيف برسالة.");
    }

    public function points(Request $request, Guest $guest, GuestService $guests)
    {
        $data = $request->validate(['points' => 'required|integer|between:-10000,10000|not_in:0', 'reason' => 'required|string|max:100']);
        $guests->addPoints($guest, (int) $data['points'], $data['reason'], null, $request->user());

        return back()->with('ok', 'تم تعديل رصيد النقاط.');
    }

    public function optOut(Guest $guest)
    {
        $guest->update(['marketing_opt_out' => ! $guest->marketing_opt_out]);

        return back()->with('ok', $guest->marketing_opt_out ? 'لن تصل لهذا الضيف رسائل تسويقية.' : 'أُعيد الضيف لقائمة الرسائل التسويقية.');
    }

    public function reviews(Request $request)
    {
        $reviews = Review::with('booking.facility')->when($request->low, fn ($q) => $q->where('rating', '<=', 3))->latest()->paginate(50);
        Review::whereNull('seen_at')->update(['seen_at' => now()]);
        $stats = Review::selectRaw('count(*) as n, avg(rating) as avg, sum(case when rating >= 4 then 1 else 0 end) as high, sum(sent_to_google) as google')->first();

        return view('admin.reviews', compact('reviews', 'stats'));
    }

    // ---- Room service menu ----

    public function services()
    {
        return view('admin.services', ['items' => ServiceItem::orderBy('category')->orderBy('sort')->orderBy('name')->get()->groupBy('category')]);
    }

    public function saveService(Request $request, ?ServiceItem $item = null)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(ServiceItem::CATEGORIES))],
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:0',
            'sort' => 'nullable|integer|min:0|max:999',
            'active' => 'boolean',
        ]);
        $data['active'] = $request->boolean('active', ! $item);
        $data['sort'] ??= 0;
        $item ? $item->update($data) : ServiceItem::create($data);

        return back()->with('ok', 'تم حفظ «'.$data['name'].'».');
    }

    /** Printable sheet: one QR code per room, to put in a frame on the desk. */
    public function qr(Request $request)
    {
        $facilities = Facility::with(['rooms' => fn ($q) => $q->where('active', true)->orderBy('number')])->whereHas('rooms')
            ->when($request->facility, fn ($q, $f) => $q->whereKey($f))->get();
        $qr = new QRCode(new QROptions(['outputType' => 'svg', 'eccLevel' => 1, 'addQuietzone' => true, 'outputBase64' => true]));
        $codes = [];
        foreach ($facilities as $facility) {
            foreach ($facility->rooms as $room) {
                $codes[$room->id] = $qr->render($room->qrUrl());
            }
        }

        return view('admin.rooms-qr', compact('facilities', 'codes'));
    }

    // ---- Marketing ----

    public function campaigns()
    {
        return view('admin.campaigns', [
            'campaigns' => Campaign::with('creator')->latest()->limit(30)->get(),
            'audience' => Guest::where('marketing_opt_out', false)->count(),
            'default' => Templates::render('marketing', ['التاريخ' => today()->next('Thursday')->format('Y-m-d')]),
        ]);
    }

    public function sendCampaign(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:100', 'body' => 'required|string|max:600', 'confirm' => 'accepted'],
            ['confirm.accepted' => 'أكّد الإرسال بوضع علامة على المربع.']);
        abort_if(Campaign::where('status', 'sending')->exists(), 422, 'هناك حملة قيد الإرسال. انتظر انتهاءها أو أوقفها.');
        Campaign::create($data + ['recipients' => Guest::where('marketing_opt_out', false)->count(), 'created_by' => $request->user()->id]);

        return back()->with('ok', 'بدأ الإرسال: نحو 50 رسالة كل دقيقة. تابع العدّاد هنا.');
    }

    public function stopCampaign(Campaign $campaign)
    {
        $campaign->update(['status' => 'stopped']);

        return back()->with('ok', 'أُوقفت الحملة.');
    }
}

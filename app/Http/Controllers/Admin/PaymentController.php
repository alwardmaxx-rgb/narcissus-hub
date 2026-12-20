<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with('booking', 'wallet')->where('status', 'submitted')->oldest()->get();

        if (\App\Support\StaffApp::active()) {
            // The app also shows what was reviewed today.
            $show = request()->query('show', 'pending');
            $reviewed = Payment::with('booking', 'wallet', 'reviewer')->whereDate('reviewed_at', today())
                ->where('status', $show === 'rejected' ? 'rejected' : 'verified')->latest('reviewed_at')->limit(100)->get();

            return view('app.payments', compact('payments', 'show', 'reviewed'));
        }

        return view('admin.payments', compact('payments'));
    }

    public function approve(Request $request, Payment $payment, PaymentService $service)
    {
        $data = $request->validate(['actual_amount' => 'nullable|integer|min:1']);
        $service->approve($payment, $request->user(), $data['actual_amount'] ?? null);

        return back()->with('ok', "تم تأكيد الدفعة للحجز {$payment->booking->code}.");
    }

    public function reject(Request $request, Payment $payment, PaymentService $service)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $service->reject($payment, $request->user(), $data['reason']);

        return back()->with('ok', 'تم رفض الدفعة وإبلاغ الزائر.');
    }
}

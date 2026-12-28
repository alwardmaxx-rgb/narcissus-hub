<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Staff app: the accountant matches wallet transfers with the statement. */
class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $show = $request->query('show', 'pending');
        $payments = Payment::with('booking.facility', 'wallet', 'reviewer')
            ->when($show === 'pending', fn ($q) => $q->where('status', 'submitted')->oldest())
            ->when($show !== 'pending', fn ($q) => $q->where('status', $show === 'rejected' ? 'rejected' : 'verified')
                ->whereDate('reviewed_at', today())->latest('reviewed_at'))
            ->limit(100)->get();

        return response()->json([
            'payments' => $payments->map(fn (Payment $payment): array => $this->present($payment)),
            'pending' => Payment::where('status', 'submitted')->count(),
        ]);
    }

    public function approve(Request $request, Payment $payment, PaymentService $service): JsonResponse
    {
        $data = $request->validate(['actual_amount' => 'nullable|integer|min:1']);
        $service->approve($payment, $request->user(), $data['actual_amount'] ?? null);

        return response()->json(['message' => "تم تأكيد الدفعة للحجز {$payment->booking->code}."]);
    }

    public function reject(Request $request, Payment $payment, PaymentService $service): JsonResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $service->reject($payment, $request->user(), $data['reason']);

        return response()->json(['message' => 'تم رفض الدفعة وإبلاغ الزائر.']);
    }

    /** @return array<string, mixed> */
    private function present(Payment $payment): array
    {
        $booking = $payment->booking;

        return [
            'id' => $payment->id, 'wallet' => $payment->wallet?->name ?? 'نقداً', 'ref' => $payment->transaction_ref,
            'payer_phone' => $payment->payer_phone, 'amount' => $payment->amount, 'status' => $payment->status,
            'due' => max(0, $booking->amount_due_now - $booking->amount_paid),
            'booking' => $booking->code, 'guest_name' => $booking->guest_name, 'facility' => $booking->facility->name,
            'reviewer' => $payment->reviewer?->name, 'reject_reason' => $payment->reject_reason,
            'at' => $payment->created_at?->toIso8601String(), 'reviewed_at' => $payment->reviewed_at?->toIso8601String(),
        ];
    }
}

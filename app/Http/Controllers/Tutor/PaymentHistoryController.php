<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\RefundRequest;
use App\Models\RefundTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Gia sư — "Lịch sử thanh toán": gộp tiền đã trả (phí nhận lớp — phần "Gia sư nhận lớp")
 * và tiền được hoàn (giao dịch hoàn tiền — phần hoàn phí). Chỉ xem, không thao tác.
 */
class PaymentHistoryController extends Controller
{
    /** Trạng thái giao dịch thanh toán => [nhãn, tone] */
    public const PAYMENT_STATUSES = [
        PaymentTransaction::STATUS_PENDING      => ['Đang chờ thanh toán', 'warning'],
        PaymentTransaction::STATUS_SUCCESS      => ['Thành công', 'success'],
        'completed'                             => ['Thành công', 'success'], // dữ liệu cũ
        PaymentTransaction::STATUS_FAILED       => ['Thất bại', 'danger'],
        PaymentTransaction::STATUS_LATE_SUCCESS => ['Thanh toán muộn – chờ hoàn tiền', 'warning'],
    ];

    /** Nhãn trạng thái; thanh toán muộn thì theo tiến độ yêu cầu tự hoàn (RefundService::refundLatePayment) */
    private static function paymentStatus(PaymentTransaction $p): array
    {
        if ($p->status === PaymentTransaction::STATUS_LATE_SUCCESS) {
            $auto = $p->refundRequests->firstWhere('source_type', RefundRequest::SOURCE_SYSTEM);

            return match ($auto?->status) {
                'refunded'      => ['Thanh toán muộn – đã hoàn tiền', 'success'],
                'refunding'     => ['Thanh toán muộn – đang hoàn tiền', 'info'],
                'refund_failed' => ['Thanh toán muộn – hoàn tiền lỗi, Trung tâm đang xử lý', 'danger'],
                default         => self::PAYMENT_STATUSES[$p->status],
            };
        }

        return self::PAYMENT_STATUSES[$p->status] ?? [$p->status, 'neutral'];
    }

    public function index(Request $request): View
    {
        $accountId = (int) Auth::id();
        $type = (string) $request->query('loai');

        $payments = PaymentTransaction::with(['tutorClass', 'refundRequests'])
            ->where('account_id', $accountId)
            ->get()
            ->map(fn (PaymentTransaction $p) => (object) [
                'kind'      => 'payment',
                'id'        => $p->payment_transaction_id,
                'class'     => $p->tutorClass,
                'amount'    => (float) $p->amount,
                'at'        => $p->paid_at ?? $p->transaction_at,
                'status'    => self::paymentStatus($p),
                'reference' => $p->external_reference,
                // Giao dịch còn trong thời gian giữ chỗ: cho quay lại màn hình thanh toán
                'link'      => $p->status === PaymentTransaction::STATUS_PENDING
                    && $p->reservation_expires_at?->isFuture()
                    && Route::has('tutor.class-payments.show')
                        ? route('tutor.class-payments.show', $p->payment_transaction_id) : null,
                'linkLabel' => 'Tiếp tục thanh toán',
            ]);

        $refunds = RefundTransaction::with('request.payment.tutorClass')
            ->whereHas('request.payment', fn ($q) => $q->where('account_id', $accountId))
            ->get()
            ->map(fn (RefundTransaction $t) => (object) [
                'kind'      => 'refund',
                'id'        => $t->refund_transaction_id,
                'class'     => $t->request?->payment?->tutorClass,
                'amount'    => (float) $t->refund_amount,
                'at'        => $t->refunded_at ?? $t->request?->decided_at,
                'status'    => [$t->statusLabel(), $t->statusTone()],
                'reference' => 'Yêu cầu hoàn phí #' . $t->refund_request_id,
                'link'      => route('tutor.refunds.show', $t->refund_request_id),
                'linkLabel' => 'Xem yêu cầu',
            ]);

        $rows = $payments->concat($refunds)
            ->when($type === 'thanh-toan', fn ($c) => $c->where('kind', 'payment'))
            ->when($type === 'hoan-tien', fn ($c) => $c->where('kind', 'refund'))
            ->sortByDesc(fn ($r) => $r->at ? Carbon::parse($r->at)->timestamp : 0)
            ->values();

        $paidStatuses = [PaymentTransaction::STATUS_SUCCESS, 'completed', PaymentTransaction::STATUS_LATE_SUCCESS];

        return view('tutor.payments.index', [
            'rows'  => $rows,
            'type'  => $type,
            'stats' => [
                'paid'     => PaymentTransaction::where('account_id', $accountId)->whereIn('status', $paidStatuses)->sum('amount'),
                'refunded' => $refunds->filter(fn ($r) => $r->status[1] === 'success')->sum('amount'),
                'pending'  => PaymentTransaction::where('account_id', $accountId)->where('status', PaymentTransaction::STATUS_PENDING)->count()
                    + RefundTransaction::where('status', 'pending')
                        ->whereHas('request.payment', fn ($q) => $q->where('account_id', $accountId))->count(),
            ],
        ]);
    }
}

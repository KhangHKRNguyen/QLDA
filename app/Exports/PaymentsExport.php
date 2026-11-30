<?php

namespace App\Exports;

use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PaymentsExport implements FromQuery, WithHeadings, WithMapping
{
    protected $fromDate;

    protected $toDate;

    protected $status;

    public function __construct(Request $request)
    {
        $this->fromDate = $request->input('from_date');
        $this->toDate = $request->input('to_date');
        $this->status = $request->input('status');
    }

    public function query(): Builder
    {
        $query = PaymentTransaction::query()
            ->with(['account.person', 'tutorClass']);

        if ($this->fromDate) {
            $query->whereDate('transaction_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('transaction_at', '<=', $this->toDate);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query
            ->orderByDesc('transaction_at')
            ->orderByDesc('payment_transaction_id');
    }

    public function headings(): array
    {
        return [
            'Mã giao dịch',
            'Tài khoản',
            'Gia sư',
            'Mã lớp',
            'Số tiền',
            'Trạng thái',
            'Thời gian giao dịch',
            'Thời gian thanh toán',
        ];
    }

    public function map(mixed $item): array
    {
        return [
            $item->payment_transaction_id,
            $item->account?->username ?? '—',
            $item->account?->person?->full_name ?? '—',
            $item->tutor_class_id ?? '—',
            $item->amount,
            $item->status,
            $item->transaction_at?->format('d/m/Y H:i') ?? '—',
            $item->paid_at?->format('d/m/Y H:i') ?? '—',
        ];
    }
}

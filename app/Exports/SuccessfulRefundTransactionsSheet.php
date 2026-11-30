<?php

namespace App\Exports;

use App\Models\RefundTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SuccessfulRefundTransactionsSheet implements FromQuery, WithHeadings, WithMapping, WithTitle
{
    protected $fromDate;

    protected $toDate;

    public function __construct(Request $request)
    {
        $this->fromDate = $request->input('from_date');
        $this->toDate = $request->input('to_date');
    }

    public function query(): Builder
    {
        $query = RefundTransaction::query()
            ->where('status', 'success');

        if ($this->fromDate) {
            $query->whereDate('refunded_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('refunded_at', '<=', $this->toDate);
        }

        return $query
            ->orderByDesc('refunded_at')
            ->orderByDesc('refund_transaction_id');
    }

    public function headings(): array
    {
        return [
            'Mã giao dịch hoàn',
            'Mã yêu cầu hoàn',
            'Số tiền hoàn',
            'Trạng thái',
            'Thời gian hoàn',
        ];
    }

    public function map(mixed $item): array
    {
        return [
            $item->refund_transaction_id,
            $item->refund_request_id ?? '—',
            $item->refund_amount,
            $item->status,
            $item->refunded_at?->format('d/m/Y H:i') ?? '—',
        ];
    }

    public function title(): string
    {
        return 'Giao dịch hoàn thành công';
    }
}

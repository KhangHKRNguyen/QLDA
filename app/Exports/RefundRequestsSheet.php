<?php

namespace App\Exports;

use App\Models\RefundRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class RefundRequestsSheet implements FromQuery, WithHeadings, WithMapping, WithTitle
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
        $query = RefundRequest::query();

        if ($this->fromDate) {
            $query->whereDate('received_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('received_at', '<=', $this->toDate);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query
            ->orderByDesc('received_at')
            ->orderByDesc('refund_request_id');
    }

    public function headings(): array
    {
        return [
            'Mã yêu cầu',
            'Mã giao dịch thanh toán',
            'Trạng thái',
            'Tiền dự kiến hoàn',
            'Tiền được duyệt',
            'Ngày tiếp nhận',
        ];
    }

    public function map(mixed $item): array
    {
        return [
            $item->refund_request_id,
            $item->payment_transaction_id ?? '—',
            $item->status,
            $item->expected_refund_amount ?? 0,
            $item->actual_refund_amount ?? 0,
            $item->received_at
                ? Carbon::parse($item->received_at)->format('d/m/Y H:i')
                : '—',
        ];
    }

    public function title(): string
    {
        return 'Yêu cầu hoàn tiền';
    }
}

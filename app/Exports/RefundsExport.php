<?php

namespace App\Exports;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RefundsExport implements Export, WithMultipleSheets
{
    public function __construct(protected Request $request) {}

    public function sheets(): array
    {
        return [
            new RefundRequestsSheet($this->request),
            new SuccessfulRefundTransactionsSheet($this->request),
        ];
    }
}

<?php

namespace App\Exports;

use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TutorsExport implements FromQuery, WithHeadings, WithMapping
{
    protected $status;

    public function __construct(Request $request)
    {
        $this->status = $request->input('status');
    }

    public function query(): Builder
    {
        $query = Account::query()
            ->with(['person', 'role'])
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Gia sư');
            });

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query->orderByDesc('account_id');
    }

    public function headings(): array
    {
        return [
            'Mã tài khoản',
            'Tên đăng nhập',
            'Họ và tên',
            'Email',
            'Số điện thoại',
            'Trạng thái',
        ];
    }

    public function map(mixed $item): array
    {
        return [
            $item->account_id,
            $item->username,
            $item->person?->full_name ?? 'Chưa cập nhật',
            $item->person?->email ?? 'Chưa cập nhật',
            $item->person?->phone_number ?? 'Chưa cập nhật',
            $item->status,
        ];
    }
}

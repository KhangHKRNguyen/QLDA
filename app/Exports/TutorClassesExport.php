<?php

namespace App\Exports;

use App\Models\TutorClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TutorClassesExport implements FromQuery, WithHeadings, WithMapping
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
        $query = TutorClass::query();

        if ($this->fromDate) {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('created_at', '<=', $this->toDate);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('class_id');
    }

    public function headings(): array
    {
        return [
            'Mã lớp',
            'Môn học',
            'Khối lớp',
            'Trạng thái',
            'Ngày tạo',
        ];
    }

    public function map(mixed $item): array
    {
        return [
            $item->class_id,
            $item->subject,
            $item->grade_level,
            $item->status,
            $item->created_at?->format('d/m/Y'),
        ];
    }
}

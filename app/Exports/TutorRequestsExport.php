<?php
namespace App\Exports;

use App\Models\TutorRequest;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TutorRequestsExport implements FromQuery, WithHeadings, WithMapping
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

    public function query(): \Illuminate\Database\Eloquent\Builder
{
    
        $query = TutorRequest::query();

        if ($this->fromDate) {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('created_at', '<=', $this->toDate);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        return $query->orderByDesc('created_at');
    }

    public function headings(): array
    {
        return [
            'Mã yêu cầu',
            'Môn học',
            'Khối lớp',
            'Hình thức học',
            'Trạng thái',
            'Ngày tạo',
        ];
    }

    public function map($item): array
    {
        return [
            $item->tutor_request_id,
            $item->subject,
            $item->grade_level,
            $item->learning_format,
            $item->status,
            $item->created_at?->format('d/m/Y'),
        ];
    }
}

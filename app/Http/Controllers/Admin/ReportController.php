<?php
namespace App\Http\Controllers\Admin;
use App\Exports\TutorRequestsExport;
use App\Exports\TutorClassesExport;
use App\Exports\TutorsExport;
use App\Exports\PaymentsExport;
use App\Exports\RefundRequestsSheet;
use App\Exports\RefundsExport;
use App\Exports\SuccessfulRefundTransactionsSheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PaymentTransaction;
use App\Models\RefundTransaction;
use App\Models\TutorClass;
use App\Models\TutorRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RefundRequest;

class ReportController extends Controller
{
    /**
     * Hiển thị trang báo cáo tổng quan dành cho Giám đốc.
     */
    public function index(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // Kiểm tra khoảng thời gian hợp lệ.
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        // Báo cáo yêu cầu tìm gia sư.
        $tutorRequests = TutorRequest::query();

        if ($fromDate) {
            $tutorRequests->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $tutorRequests->whereDate('created_at', '<=', $toDate);
        }

        // Báo cáo lớp học.
        $tutorClasses = TutorClass::query();

        if ($fromDate) {
            $tutorClasses->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $tutorClasses->whereDate('created_at', '<=', $toDate);
        }

        // Báo cáo thanh toán thành công.
        $payments = PaymentTransaction::query()
            ->where('status', PaymentTransaction::STATUS_SUCCESS);

        if ($fromDate) {
            $payments->whereDate('paid_at', '>=', $fromDate);
        }

        if ($toDate) {
            $payments->whereDate('paid_at', '<=', $toDate);
        }

        // Báo cáo hoàn tiền thực tế thành công.
        $refunds = RefundTransaction::query()
            ->where('status', 'success');

        if ($fromDate) {
            $refunds->whereDate('refunded_at', '>=', $fromDate);
        }

        if ($toDate) {
            $refunds->whereDate('refunded_at', '<=', $toDate);
        }

        // Đếm gia sư đang hoạt động theo vai trò và trạng thái tài khoản.
        $activeTutors = Account::query()
            ->where('status', 'active')
            ->whereHas('role', function ($query) {
                $query->where('role_name', 'Gia sư');
            })
            ->count();

        // Tổng hợp số liệu.
        $statistics = [
            'tutor_requests' => $tutorRequests->count(),

            'tutor_classes' => $tutorClasses->count(),

            'active_tutors' => $activeTutors,

            'successful_payments' => $payments->sum('amount'),

            'successful_refunds' => $refunds->sum('refund_amount'),

            'refund_requests' => DB::table('refund_requests')
                ->when($fromDate, fn ($query) =>
                    $query->whereDate('received_at', '>=', $fromDate)
                )
                ->when($toDate, fn ($query) =>
                    $query->whereDate('received_at', '<=', $toDate)
                )
                ->count(),
        ];

        return view('admin.reports.index', compact(
            'statistics',
            'fromDate',
            'toDate'
        ));
    }
    /**
 * Báo cáo chi tiết yêu cầu tìm gia sư.
 */
public function tutorRequests(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $query = TutorRequest::query();

    if ($request->filled('from_date')) {
        $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('created_at', '<=', $request->to_date);
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    $statistics = [
        'total' => (clone $query)->count(),
        'pending' => (clone $query)->where('status', 'pending')->count(),
        'processing' => (clone $query)->where('status', 'processing')->count(),
        'completed' => (clone $query)->where('status', 'completed')->count(),
        'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
    ];

    $tutorRequests = $query
        ->orderByDesc('created_at')
        ->paginate(10)
        ->withQueryString();

    return view('admin.reports.tutor-requests', compact(
        'statistics',
        'tutorRequests'
    ));
}
/**
 * Báo cáo chi tiết lớp học.
 */
public function tutorClasses(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $query = TutorClass::query();

    if ($request->filled('from_date')) {
        $query->whereDate('created_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('created_at', '<=', $request->to_date);
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Tổng số lớp học.
    $totalClasses = (clone $query)->count();

    // Thống kê theo trạng thái.
    $statusStatistics = (clone $query)
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    // Thống kê theo môn học.
    $subjectStatistics = (clone $query)
        ->select('subject', DB::raw('COUNT(*) as total'))
        ->groupBy('subject')
        ->orderByDesc('total')
        ->get();

    // Thống kê theo khối lớp.
    $gradeStatistics = (clone $query)
        ->select('grade_level', DB::raw('COUNT(*) as total'))
        ->groupBy('grade_level')
        ->orderBy('grade_level')
        ->get();

    // Danh sách lớp học.
    $tutorClasses = $query
        ->orderByDesc('created_at')
        ->paginate(10)
        ->withQueryString();

    return view('admin.reports.tutor-classes', compact(
        'totalClasses',
        'statusStatistics',
        'subjectStatistics',
        'gradeStatistics',
        'tutorClasses'
    ));
}
/**
 * Báo cáo chi tiết gia sư.
 */
public function tutors(Request $request)
{
    $request->validate([
        'status' => ['nullable', 'string'],
    ]);

    // Chỉ lấy tài khoản thuộc vai trò Gia sư.
    $query = Account::query()
        ->with(['person', 'role'])
        ->whereHas('role', function ($q) {
            $q->where('role_name', 'Gia sư');
        });

    // Lọc theo trạng thái tài khoản.
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Tổng số gia sư theo bộ lọc.
    $totalTutors = (clone $query)->count();

    // Thống kê theo trạng thái thực tế.
    $statusStatistics = (clone $query)
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    // Số gia sư đang hoạt động.
    $activeTutors = (clone $query)
        ->where('status', 'active')
        ->count();

    // Số gia sư chờ xác minh.
    $pendingTutors = (clone $query)
        ->where('status', 'pending_verification')
        ->count();

    // Số gia sư bị khóa.
    $lockedTutors = (clone $query)
        ->where('status', 'locked')
        ->count();

    // Danh sách gia sư.
    $tutors = $query
        ->orderBy('account_id', 'desc')
        ->paginate(10)
        ->withQueryString();

    return view('admin.reports.tutors', compact(
        'totalTutors',
        'activeTutors',
        'pendingTutors',
        'lockedTutors',
        'statusStatistics',
        'tutors'
    ));
}
/**
 * Báo cáo chi tiết thanh toán.
 */
public function payments(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $query = PaymentTransaction::query()
        ->with(['account.person', 'tutorClass']);

    // Lọc theo ngày giao dịch.
    if ($request->filled('from_date')) {
        $query->whereDate('transaction_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('transaction_at', '<=', $request->to_date);
    }

    // Lọc theo trạng thái.
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Thống kê số lượng theo từng trạng thái.
    $totalTransactions = (clone $query)->count();

    $statusStatistics = (clone $query)
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    // Chỉ tính giao dịch thanh toán thành công thông thường.
    $successfulCount = (clone $query)
        ->where('status', PaymentTransaction::STATUS_SUCCESS)
        ->count();

    $successfulAmount = (clone $query)
        ->where('status', PaymentTransaction::STATUS_SUCCESS)
        ->sum('amount');

    // Danh sách giao dịch.
    $payments = $query
        ->orderByDesc('transaction_at')
        ->paginate(10)
        ->withQueryString();

    return view('admin.reports.payments', compact(
        'totalTransactions',
        'statusStatistics',
        'successfulCount',
        'successfulAmount',
        'payments'
    ));
}
/**
 * Báo cáo chi tiết hoàn tiền.
 */
public function refunds(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    // Danh sách yêu cầu hoàn tiền.
    $query = RefundRequest::query();

    if ($request->filled('from_date')) {
        $query->whereDate('received_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $query->whereDate('received_at', '<=', $request->to_date);
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    $totalRequests = (clone $query)->count();

    $statusStatistics = (clone $query)
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    // Tổng số tiền dự kiến hoàn theo các yêu cầu.
    $expectedRefundAmount = (clone $query)
        ->sum('expected_refund_amount');

    // Tổng số tiền hoàn thực tế đã được ghi nhận trong quyết định.
    $approvedRefundAmount = (clone $query)
        ->sum('actual_refund_amount');

    // Giao dịch chuyển tiền hoàn thực tế thành công.
    $successfulRefunds = RefundTransaction::query()
        ->where('status', 'success');

    if ($request->filled('from_date')) {
        $successfulRefunds->whereDate('refunded_at', '>=', $request->from_date);
    }

    if ($request->filled('to_date')) {
        $successfulRefunds->whereDate('refunded_at', '<=', $request->to_date);
    }

    $successfulRefundCount = (clone $successfulRefunds)->count();

    $successfulRefundAmount = (clone $successfulRefunds)
        ->sum('refund_amount');

    // Danh sách yêu cầu hoàn tiền.
    $refundRequests = $query
        ->orderByDesc('received_at')
        ->paginate(10)
        ->withQueryString();

    // Danh sách giao dịch hoàn tiền thành công.
    $refundTransactions = $successfulRefunds
        ->orderByDesc('refunded_at')
        ->paginate(10, ['*'], 'transaction_page')
        ->withQueryString();

    return view('admin.reports.refunds', compact(
        'totalRequests',
        'statusStatistics',
        'expectedRefundAmount',
        'approvedRefundAmount',
        'successfulRefundCount',
        'successfulRefundAmount',
        'refundRequests',
        'refundTransactions'
    ));
}
/**
 * Xuất Excel báo cáo yêu cầu tìm gia sư.
 */
public function exportTutorRequests(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    return Excel::download(
        new TutorRequestsExport($request),
        'bao-cao-yeu-cau-tim-gia-su.xlsx'
    );
}

/**
 * Xuất Excel báo cáo lớp học.
 */
public function exportTutorClasses(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    return Excel::download(
        new TutorClassesExport($request),
        'bao-cao-lop-hoc.xlsx'
    );
}

/**
 * Xuất Excel báo cáo gia sư.
 */
public function exportTutors(Request $request)
{
    $request->validate([
        'status' => ['nullable', 'string'],
    ]);

    return Excel::download(
        new TutorsExport($request),
        'bao-cao-gia-su.xlsx'
    );
}

/**
 * Xuất Excel báo cáo thanh toán.
 */
public function exportPayments(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    return Excel::download(
        new PaymentsExport($request),
        'bao-cao-thanh-toan.xlsx'
    );
}

/**
 * Xuất Excel báo cáo hoàn tiền.
 */
public function exportRefunds(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    return Excel::download(
        new RefundsExport($request),
        'bao-cao-hoan-tien.xlsx'
    );
}

/**
 * Xuất PDF báo cáo lớp học.
 */
public function exportTutorClassesPdf(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $export = new TutorClassesExport($request);
    $query = $export->query();
    $tutorClasses = $query->get();

    $totalClasses = (clone $query)->reorder()->count();
    $statusStatistics = (clone $query)
        ->reorder()
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();
    $subjectStatistics = (clone $query)
        ->reorder()
        ->select('subject', DB::raw('COUNT(*) as total'))
        ->groupBy('subject')
        ->orderByDesc('total')
        ->get();
    $gradeStatistics = (clone $query)
        ->reorder()
        ->select('grade_level', DB::raw('COUNT(*) as total'))
        ->groupBy('grade_level')
        ->orderBy('grade_level')
        ->get();

    $statistics = ['Tổng số lớp học' => $totalClasses];
    foreach ($statusStatistics as $item) {
        $statistics['Trạng thái: ' . $item->status] = $item->total;
    }
    foreach ($subjectStatistics as $item) {
        $statistics['Môn học: ' . $item->subject] = $item->total;
    }
    foreach ($gradeStatistics as $item) {
        $statistics['Khối lớp: ' . $item->grade_level] = $item->total;
    }

    return $this->downloadReportPdf(
        'Báo cáo lớp học',
        'bao-cao-lop-hoc.pdf',
        [
            'Từ ngày' => $request->input('from_date'),
            'Đến ngày' => $request->input('to_date'),
            'Trạng thái' => $request->input('status'),
        ],
        $statistics,
        [[
            'title' => 'Danh sách lớp học',
            'headings' => $export->headings(),
            'rows' => $tutorClasses->map(fn ($item) => $export->map($item))->all(),
        ]]
    );
}

/**
 * Xuất PDF báo cáo gia sư.
 */
public function exportTutorsPdf(Request $request)
{
    $request->validate([
        'status' => ['nullable', 'string'],
    ]);

    $export = new TutorsExport($request);
    $query = $export->query();
    $tutors = $query->get();

    $totalTutors = (clone $query)->reorder()->count();
    $statusStatistics = (clone $query)
        ->reorder()
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    $statistics = [
        'Tổng số gia sư' => $totalTutors,
        'Đang hoạt động' => (clone $query)->reorder()->where('status', 'active')->count(),
        'Chờ xác minh' => (clone $query)->reorder()->where('status', 'pending_verification')->count(),
        'Đang bị khóa' => (clone $query)->reorder()->where('status', 'locked')->count(),
    ];
    foreach ($statusStatistics as $item) {
        $statistics['Trạng thái: ' . $item->status] = $item->total;
    }

    return $this->downloadReportPdf(
        'Báo cáo gia sư',
        'bao-cao-gia-su.pdf',
        ['Trạng thái' => $request->input('status')],
        $statistics,
        [[
            'title' => 'Danh sách tài khoản gia sư',
            'headings' => $export->headings(),
            'rows' => $tutors->map(fn ($item) => $export->map($item))->all(),
        ]]
    );
}

/**
 * Xuất PDF báo cáo thanh toán.
 */
public function exportPaymentsPdf(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $export = new PaymentsExport($request);
    $query = $export->query();
    $payments = $query->get();

    $statusStatistics = (clone $query)
        ->reorder()
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();
    $successfulQuery = (clone $query)
        ->reorder()
        ->where('status', PaymentTransaction::STATUS_SUCCESS);
    $successfulCount = (clone $successfulQuery)->count();
    $successfulAmount = (clone $successfulQuery)->sum('amount');

    $statistics = [
        'Tổng số giao dịch' => (clone $query)->reorder()->count(),
        'Giao dịch thành công' => $successfulCount,
        'Tổng phí nhận lớp đã thanh toán' => number_format($successfulAmount, 0, ',', '.') . ' VNĐ',
    ];
    foreach ($statusStatistics as $item) {
        $statistics['Trạng thái: ' . $item->status] = $item->total;
    }

    return $this->downloadReportPdf(
        'Báo cáo thanh toán',
        'bao-cao-thanh-toan.pdf',
        [
            'Từ ngày' => $request->input('from_date'),
            'Đến ngày' => $request->input('to_date'),
            'Trạng thái' => $request->input('status'),
        ],
        $statistics,
        [[
            'title' => 'Danh sách giao dịch thanh toán',
            'headings' => $export->headings(),
            'rows' => $payments->map(fn ($item) => $export->map($item))->all(),
        ]]
    );
}

/**
 * Xuất PDF báo cáo hoàn tiền.
 */
public function exportRefundsPdf(Request $request)
{
    $request->validate([
        'from_date' => ['nullable', 'date'],
        'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        'status' => ['nullable', 'string'],
    ]);

    $requestExport = new RefundRequestsSheet($request);
    $requestQuery = $requestExport->query();
    $refundRequests = $requestQuery->get();

    $statusStatistics = (clone $requestQuery)
        ->reorder()
        ->select('status', DB::raw('COUNT(*) as total'))
        ->groupBy('status')
        ->orderBy('status')
        ->get();

    $transactionExport = new SuccessfulRefundTransactionsSheet($request);
    $transactionQuery = $transactionExport->query();
    $refundTransactions = $transactionQuery->get();

    $successfulRefundAmount = (clone $transactionQuery)->reorder()->sum('refund_amount');
    $statistics = [
        'Tổng yêu cầu hoàn tiền' => (clone $requestQuery)->reorder()->count(),
        'Tổng tiền dự kiến hoàn' => number_format(
            (clone $requestQuery)->reorder()->sum('expected_refund_amount'),
            0,
            ',',
            '.'
        ) . ' VNĐ',
        'Tổng tiền được duyệt hoàn' => number_format(
            (clone $requestQuery)->reorder()->sum('actual_refund_amount'),
            0,
            ',',
            '.'
        ) . ' VNĐ',
        'Số giao dịch hoàn tiền thành công' => (clone $transactionQuery)->reorder()->count(),
        'Tổng tiền đã hoàn thực tế' => number_format($successfulRefundAmount, 0, ',', '.') . ' VNĐ',
    ];
    foreach ($statusStatistics as $item) {
        $statistics['Trạng thái yêu cầu: ' . $item->status] = $item->total;
    }

    return $this->downloadReportPdf(
        'Báo cáo hoàn tiền',
        'bao-cao-hoan-tien.pdf',
        [
            'Từ ngày' => $request->input('from_date'),
            'Đến ngày' => $request->input('to_date'),
            'Trạng thái yêu cầu' => $request->input('status'),
        ],
        $statistics,
        [
            [
                'title' => 'Danh sách yêu cầu hoàn tiền',
                'headings' => $requestExport->headings(),
                'rows' => $refundRequests->map(fn ($item) => $requestExport->map($item))->all(),
            ],
            [
                'title' => 'Giao dịch hoàn tiền thành công',
                'headings' => $transactionExport->headings(),
                'rows' => $refundTransactions->map(fn ($item) => $transactionExport->map($item))->all(),
            ],
        ]
    );
}

private function downloadReportPdf(
    string $title,
    string $filename,
    array $filters,
    array $statistics,
    array $sections
) {
    return Pdf::loadView('admin.reports.pdf', [
        'title' => $title,
        'filters' => array_filter($filters, fn ($value) => $value !== null && $value !== ''),
        'statistics' => $statistics,
        'sections' => $sections,
    ])
        ->setPaper('a4', 'landscape')
        ->download($filename);
}
}

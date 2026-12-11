<?php

namespace App\Http\Controllers;

use App\Models\TutorClass;
use App\Models\TutorRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TutorClassController extends Controller
{
    public function index(Request $request)
    {
        $query = TutorClass::with(['customer', 'tutorRequest']);

        if ($request->filled('status')) {
            // "Đã có gia sư" = các trạng thái sau khi gia sư nhận lớp (đang dạy, đang xử lý hoàn phí, hoàn thành)
            $request->status === 'assigned'
                ? $query->whereIn('status', \App\Services\TeachingService::ASSIGNED_STATUSES)
                : $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('subject', 'like', "%{$keyword}%")
                  ->orWhere('grade_level', 'like', "%{$keyword}%")
                  ->orWhere('location', 'like', "%{$keyword}%")
                  ->orWhere('class_id', ltrim(str_ireplace('CLS-', '', $keyword), '0#'));
            });
        }

        $tutorClasses = $query->orderByDesc('class_id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'all'        => TutorClass::count(),
            'pending'    => TutorClass::where('status', TutorClass::STATUS_OPEN)->count(),
            'hidden'     => TutorClass::where('status', TutorClass::STATUS_HIDDEN)->count(),
            'processing' => TutorClass::where('status', TutorClass::STATUS_RESERVED)->count(),
            'teaching'   => TutorClass::where('status', TutorClass::STATUS_TEACHING)->count(),
        ];

        $confirmedRequests = TutorRequest::with('customer')
            ->where('status', 'confirmed')
            ->doesntHave('tutorClass')
            ->orderByDesc('tutor_request_id')
            ->get();

        return view('admin.tutor_classes.index', compact('tutorClasses', 'stats', 'confirmedRequests'));
    }

    public function storeFromRequest(Request $request, $requestId)
    {
        $tutorRequest = TutorRequest::with('tutorClass')->findOrFail($requestId);

        if ($tutorRequest->status !== 'confirmed') {
            return redirect()
                ->back()
                ->with('error', 'Chỉ được tạo lớp học từ yêu cầu đã xác nhận.');
        }

        if ($tutorRequest->tutorClass) {
            return redirect()
                ->back()
                ->with('error', 'Yêu cầu này đã được tạo lớp học trước đó.');
        }

        $validated = $request->validate([
            'fee_per_session' => 'required|numeric|min:0',
            'enrollment_fee'  => 'required|numeric|min:0',
            'location'        => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($tutorRequest, $validated) {
            TutorClass::create([
                'tutor_request_id'  => $tutorRequest->tutor_request_id,
                'person_id'         => $tutorRequest->person_id,
                'account_id'        => auth()->id(),
                'subject'           => $tutorRequest->subject,
                'grade_level'       => $tutorRequest->grade_level,
                'learning_format'   => $tutorRequest->learning_format,
                'schedule'          => $tutorRequest->schedule,
                'sessions_per_week' => $tutorRequest->sessions_per_week,
                'fee_per_session'   => $validated['fee_per_session'],
                'enrollment_fee'    => $validated['enrollment_fee'],
                'location'          => $validated['location'] ?? null,
                'status'            => TutorClass::STATUS_OPEN,
            ]);
        });

        return redirect()
            ->route('admin.tutor-classes.index')
            ->with('success', 'Tạo lớp học mới thành công và đã đưa lên danh sách tuyển gia sư.');
    }

    public function update(Request $request, $id)
    {
        $tutorClass = TutorClass::findOrFail($id);

        if (!$tutorClass->canEditOrDelete()) {
            return redirect()
                ->back()
                ->with('error', 'Lớp học đã có gia sư giữ chỗ hoặc nhận dạy, không thể chỉnh sửa.');
        }

        $validated = $request->validate([
            'subject'           => 'required|string|max:100',
            'grade_level'       => 'required|string|max:50',
            'learning_format'   => 'required|string|max:50',
            'schedule'          => 'nullable|string',
            'sessions_per_week' => 'required|integer|min:1|max:14',
            'fee_per_session'   => 'required|numeric|min:0',
            'enrollment_fee'    => 'required|numeric|min:0',
            'location'          => 'nullable|string|max:500',
        ]);

        $tutorClass->update($validated);

        return redirect()
            ->route('admin.tutor-classes.index')
            ->with('success', "Cập nhật thông tin lớp CLS-" . str_pad($tutorClass->class_id, 5, '0', STR_PAD_LEFT) . " thành công.");
    }

    public function toggleVisibility($id)
    {
        $tutorClass = TutorClass::findOrFail($id);

        if (!$tutorClass->canEditOrDelete()) {
            return redirect()
                ->back()
                ->with('error', 'Không thể ẩn/hiện lớp đã có gia sư giữ chỗ hoặc nhận dạy.');
        }

        $newStatus = $tutorClass->status === TutorClass::STATUS_HIDDEN
            ? TutorClass::STATUS_OPEN
            : TutorClass::STATUS_HIDDEN;

        $tutorClass->update(['status' => $newStatus]);

        return redirect()
            ->route('admin.tutor-classes.index')
            ->with('success', $newStatus === TutorClass::STATUS_HIDDEN ? 'Đã ẩn lớp học.' : 'Đã hiển thị lại lớp học.');
    }

    public function destroy($id)
    {
        $tutorClass = TutorClass::findOrFail($id);

        if (!$tutorClass->canEditOrDelete()) {
            return redirect()
                ->back()
                ->with('error', 'Không thể hủy lớp đã có gia sư giữ chỗ hoặc nhận dạy.');
        }

        $tutorClass->update(['status' => TutorClass::STATUS_CANCELED]);

        return redirect()
            ->route('admin.tutor-classes.index')
            ->with('success', 'Đã hủy lớp học thành công.');
    }
}
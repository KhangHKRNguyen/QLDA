<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\TutorRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TutorRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = TutorRequest::with(['customer', 'tutorClass']);

        if ($request->filled('status')) {
            match ($request->status) {
                'pending'   => $query->whereNotIn('status', ['confirmed', 'canceled']),
                'confirmed' => $query->where('status', 'confirmed'),
                'canceled'  => $query->where('status', 'canceled'),
                default     => $query->where('status', $request->status),
            };
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $numericId = ltrim($keyword, '#');

            $query->where(function ($q) use ($keyword, $numericId) {
                $q->where('subject', 'like', "%{$keyword}%")
                  ->orWhere('grade_level', 'like', "%{$keyword}%")
                  ->orWhereHas('customer', function ($cq) use ($keyword) {
                      $cq->where('full_name', 'like', "%{$keyword}%");
                      if (Schema::hasColumn('people', 'phone')) {
                          $cq->orWhere('phone', 'like', "%{$keyword}%");
                      }
                      if (Schema::hasColumn('people', 'phone_number')) {
                          $cq->orWhere('phone_number', 'like', "%{$keyword}%");
                      }
                  });

                if ($numericId !== '' && ctype_digit($numericId)) {
                    $q->orWhere('tutor_request_id', (int) $numericId);
                }
            });
        }

        $tutorRequests = $query->orderByDesc('tutor_request_id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'all'       => TutorRequest::count(),
            'pending'   => TutorRequest::whereNotIn('status', ['confirmed', 'canceled'])->count(),
            'confirmed' => TutorRequest::where('status', 'confirmed')->count(),
            'canceled'  => TutorRequest::where('status', 'canceled')->count(),
        ];

        $people = Person::orderByDesc('person_id')->get();

        return view('admin.tutor_requests.index', compact('tutorRequests', 'stats', 'people'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'person_id'           => 'nullable|exists:people,person_id',
            'full_name'           => 'required_without:person_id|nullable|string|max:150',
            'phone'               => 'required_without:person_id|nullable|string|max:20',
            'email'               => 'nullable|email|max:150',
            'address'             => 'nullable|string|max:255',
            'subject'             => 'required|string|max:100',
            'grade_level'         => 'required|string|max:50',
            'learning_format'     => 'required|string|max:50',
            'schedule'            => 'nullable|string',
            'sessions_per_week'   => 'required|integer|min:1|max:14',
            'desired_tuition_fee' => 'nullable|numeric|min:0',
            'notes'               => 'nullable|string',
        ], [
            'full_name.required_without' => 'Vui lòng chọn phụ huynh có sẵn hoặc nhập họ tên phụ huynh mới.',
            'phone.required_without'     => 'Vui lòng nhập số điện thoại phụ huynh.',
        ]);

        DB::transaction(function () use ($validated) {
            $personId = $validated['person_id'] ?? null;

            if (!$personId) {
                $personData = ['full_name' => $validated['full_name']];
                if (Schema::hasColumn('people', 'phone')) {
                    $personData['phone'] = $validated['phone'];
                } elseif (Schema::hasColumn('people', 'phone_number')) {
                    $personData['phone_number'] = $validated['phone'];
                }
                if (Schema::hasColumn('people', 'email') && !empty($validated['email'])) {
                    $personData['email'] = $validated['email'];
                }
                if (Schema::hasColumn('people', 'address') && !empty($validated['address'])) {
                    $personData['address'] = $validated['address'];
                }

                $personId = Person::create($personData)->person_id;
            }

            $requestData = [
                'person_id'           => $personId,
                'subject'             => $validated['subject'],
                'grade_level'         => $validated['grade_level'],
                'learning_format'     => $validated['learning_format'],
                'schedule'            => $validated['schedule'] ?? null,
                'sessions_per_week'   => $validated['sessions_per_week'],
                'desired_tuition_fee' => $validated['desired_tuition_fee'] ?? null,
                'notes'               => $validated['notes'] ?? null,
                'status'              => 'pending',
            ];

            if (Schema::hasColumn('tutor_requests', 'sla_deadline')) {
                $requestData['sla_deadline'] = now()->addHours(4);
            }

            TutorRequest::create($requestData);
        });

        return redirect()
            ->route('admin.tutor-requests.index')
            ->with('success', 'Tiếp nhận yêu cầu tìm gia sư thành công.');
    }

    public function confirm($id)
    {
        $tutorRequest = TutorRequest::findOrFail($id);

        if (in_array($tutorRequest->status, ['confirmed', 'canceled'], true)) {
            return redirect()
                ->back()
                ->with('error', 'Yêu cầu này đã được xác nhận hoặc đã hủy trước đó.');
        }

        $tutorRequest->update(['status' => 'confirmed']);

        return redirect()
            ->route('admin.tutor-requests.index')
            ->with('success', "Đã xác nhận yêu cầu #{$tutorRequest->tutor_request_id}. Bạn có thể tạo lớp học ngay bây giờ.");
    }

    public function update(Request $request, $id)
    {
        $tutorRequest = TutorRequest::with('tutorClass')->findOrFail($id);

        $validated = $request->validate([
            'subject'             => 'required|string|max:100',
            'grade_level'         => 'required|string|max:50',
            'learning_format'     => 'required|string|max:50',
            'schedule'            => 'nullable|string',
            'sessions_per_week'   => 'required|integer|min:1|max:14',
            'desired_tuition_fee' => 'nullable|numeric|min:0',
            'status'              => 'required|in:pending,confirmed,canceled',
            'notes'               => 'nullable|string',
        ]);

        if ($tutorRequest->tutorClass && $validated['status'] === 'canceled') {
            return redirect()
                ->back()
                ->with('error', 'Yêu cầu đã được tạo lớp học, không thể chuyển sang trạng thái Đã hủy.');
        }

        $tutorRequest->update($validated);

        return redirect()
            ->route('admin.tutor-requests.index')
            ->with('success', "Cập nhật yêu cầu #{$tutorRequest->tutor_request_id} thành công.");
    }

    public function destroy(Request $request, $id)
    {
        $tutorRequest = TutorRequest::with('tutorClass')->findOrFail($id);

        if ($tutorRequest->tutorClass) {
            return redirect()
                ->back()
                ->with('error', 'Không thể hủy yêu cầu đã được tạo thành lớp học.');
        }

        $request->validate([
            'cancellation_reason' => 'required|string|min:5',
        ], [
            'cancellation_reason.required' => 'Vui lòng nhập lý do hủy yêu cầu.',
            'cancellation_reason.min'      => 'Lý do hủy cần tối thiểu 5 ký tự.',
        ]);

        $tutorRequest->update([
            'status'              => 'canceled',
            'cancellation_reason' => $request->cancellation_reason,
        ]);

        return redirect()
            ->route('admin.tutor-requests.index')
            ->with('success', "Đã hủy yêu cầu #{$tutorRequest->tutor_request_id}.");
    }
}
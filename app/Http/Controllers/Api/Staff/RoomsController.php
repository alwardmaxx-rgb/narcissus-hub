<?php

namespace App\Http\Controllers\Api\Staff;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
use App\Models\ServiceRequest;
use App\Models\StaffTask;
use App\Models\User;
use App\Services\GuestService;
use App\Services\HousekeepingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Staff app: housekeeping tasks, guests' room requests and the room board. */
class RoomsController extends Controller
{
    public function tasks(Request $request): JsonResponse
    {
        $user = $request->user();
        $day = $request->query('day', 'today');
        $tasks = StaffTask::with('room', 'assignee', 'booking')->visibleTo($user)
            ->when($day === 'today', fn ($q) => $q->active()->whereDate('due_date', '<=', today()))
            ->when($day === 'upcoming', fn ($q) => $q->active()->whereDate('due_date', '>', today()))
            ->when($day === 'done', fn ($q) => $q->where('status', 'done')->whereDate('done_at', today()))
            ->orderBy('due_date')->orderByRaw("case type when 'prepare' then 0 when 'clean' then 1 else 2 end")
            ->limit(200)->get();
        $assigns = $user->hasPermission('tasks.assign');

        return response()->json([
            'tasks' => $tasks->map(fn (StaffTask $task): array => $this->task($task)),
            'workers' => $assigns ? User::whereIn('role', ['housekeeping', 'supervisor'])->orderBy('name')->get(['id', 'name']) : [],
            'rooms' => $assigns ? Room::where('active', true)->orderBy('facility_id')->orderBy('number')->get(['id', 'number']) : [],
        ]);
    }

    public function storeTask(Request $request, HousekeepingService $housekeeping): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'room_id' => 'nullable|exists:rooms,id',
            'assigned_to' => $this->workerRule(),
            'due_date' => 'nullable|date|after_or_equal:today',
        ]);
        $housekeeping->createTask(['type' => 'other', 'due_date' => $data['due_date'] ?? today()] + $data, $request->user());

        return response()->json(['message' => 'أُضيفت المهمة.'], 201);
    }

    public function startTask(Request $request, StaffTask $task, HousekeepingService $housekeeping): JsonResponse
    {
        $this->authorizeTask($request->user(), $task);
        $housekeeping->start($task, $request->user());

        return response()->json(['message' => 'بدأت المهمة.']);
    }

    public function finishTask(Request $request, StaffTask $task, HousekeepingService $housekeeping): JsonResponse
    {
        $this->authorizeTask($request->user(), $task);
        $housekeeping->complete($task, $request->user());

        return response()->json(['message' => 'أُنجزت المهمة'.($task->room ? "، والغرفة {$task->room->number} جاهزة." : '.')]);
    }

    public function assignTask(Request $request, StaffTask $task): JsonResponse
    {
        $task->update($request->validate(['assigned_to' => $this->workerRule()]));

        return response()->json(['message' => 'تم إسناد المهمة.']);
    }

    public function requests(Request $request): JsonResponse
    {
        $show = $request->query('show', 'open');
        $requests = ServiceRequest::with('room', 'booking.facility', 'handler')->visibleTo($request->user())
            ->when($show === 'open', fn ($q) => $q->whereIn('status', ['new', 'in_progress']))
            ->when($show === 'done', fn ($q) => $q->whereNotIn('status', ['new', 'in_progress'])->where('updated_at', '>=', now()->subDays(2)))
            ->orderByRaw("case status when 'new' then 0 when 'in_progress' then 1 else 2 end")->latest('id')->limit(100)->get();

        return response()->json(['requests' => $requests->map(fn (ServiceRequest $r): array => [
            'id' => $r->id, 'type' => $r->type, 'type_label' => ServiceRequest::TYPES[$r->type],
            'status' => $r->status, 'status_label' => $r->statusLabel(), 'desk_only' => $r->isDeskOnly(),
            'room' => $r->room?->number, 'facility' => $r->booking?->facility?->name, 'guest_name' => $r->booking?->guest_name,
            'items' => collect($r->items ?? [])->map(fn (array $i): array => ['name' => $i['name'], 'quantity' => $i['qty'] ?? 1]),
            'total' => (int) $r->total, 'notes' => $r->notes, 'staff_note' => $r->staff_note, 'handler' => $r->handler?->name,
            'at' => $r->created_at?->toIso8601String(),
        ])]);
    }

    public function updateRequest(Request $request, ServiceRequest $serviceRequest, GuestService $guests): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:in_progress,delivered,rejected', 'staff_note' => 'nullable|string|max:150']);
        // Extending a stay or a late checkout is the front desk's decision.
        abort_if($serviceRequest->isDeskOnly() && ! $request->user()->hasPermission('bookings.manage'), 403, 'الموافقة على التمديد من صلاحية الاستقبال.');
        abort_unless(in_array($serviceRequest->status, ['new', 'in_progress'], true), 422, 'الطلب مغلق.');
        $guests->updateRequest($serviceRequest, $data['status'], $request->user(), $data['staff_note'] ?? null);

        return response()->json(['message' => 'تم تحديث الطلب: '.$serviceRequest->fresh()->statusLabel()]);
    }

    public function rooms(): JsonResponse
    {
        $facilities = Facility::whereHas('rooms')->with(['rooms' => fn ($q) => $q->where('active', true)->with(['bookings' => fn ($b) => $b
            ->where('status', BookingStatus::Confirmed)->whereNull('checked_out_at')->whereDate('end_date', '>=', today())->orderBy('start_date')])])->get();

        return response()->json([
            'statuses' => Room::STATUSES,
            'facilities' => $facilities->map(fn (Facility $facility): array => [
                'name' => $facility->name,
                'rooms' => $facility->rooms->sortBy('number', SORT_NATURAL)->values()->map(fn (Room $room): array => [
                    'id' => $room->id, 'number' => $room->number, 'status' => $room->status, 'status_label' => Room::STATUSES[$room->status],
                    'busy_until' => $room->bookings->first(fn ($b) => $b->start_date->lte(today()))?->end_date->toDateString(),
                    'next_arrival' => $room->bookings->first(fn ($b) => $b->start_date->gt(today()))?->start_date->toDateString(),
                ]),
            ]),
        ]);
    }

    public function roomStatus(Request $request, Room $room): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Room::STATUSES))]]);
        $room->update($data);

        return response()->json(['message' => "الغرفة {$room->number}: ".Room::STATUSES[$data['status']]]);
    }

    /** @return array<string, mixed> */
    private function task(StaffTask $task): array
    {
        return [
            'id' => $task->id, 'type' => $task->type, 'type_label' => StaffTask::TYPES[$task->type], 'title' => $task->title, 'notes' => $task->notes,
            'status' => $task->status, 'status_label' => StaffTask::STATUSES[$task->status], 'room' => $task->room?->number,
            'assignee_id' => $task->assigned_to, 'assignee' => $task->assignee?->name, 'due_date' => $task->due_date->toDateString(),
            'arrival' => $task->type === 'prepare' ? $task->booking?->start_date->toDateString() : null, 'guests' => $task->booking?->guests,
            'done_at' => $task->done_at?->toIso8601String(),
        ];
    }

    /** @return array<int, mixed> */
    private function workerRule(): array
    {
        return ['nullable', Rule::exists('users', 'id')->whereIn('role', ['housekeeping', 'supervisor'])];
    }

    private function authorizeTask(User $user, StaffTask $task): void
    {
        abort_if($user->role === 'housekeeping' && $task->assigned_to && $task->assigned_to !== $user->id, 403, 'هذه المهمة مسندة لزميل آخر.');
        abort_unless(in_array($task->status, ['open', 'in_progress'], true), 422, 'المهمة مغلقة.');
    }
}

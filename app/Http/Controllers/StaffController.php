<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Room;
use App\Models\StaffTask;
use App\Models\User;
use App\Services\HousekeepingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Mobile staff app (installable PWA): tasks and the room board. */
class StaffController extends Controller
{
    public function tasks(Request $request)
    {
        $user = $request->user();
        $day = $request->query('day', 'today');
        $query = StaffTask::with('room', 'facility', 'assignee', 'booking')
            ->when($day === 'today', fn ($q) => $q->active()->whereDate('due_date', '<=', today()))
            ->when($day === 'upcoming', fn ($q) => $q->active()->whereDate('due_date', '>', today()))
            ->when($day === 'done', fn ($q) => $q->where('status', 'done')->whereDate('done_at', today()))
            // Workers see their own tasks and the unassigned ones.
            ->when($user->role === 'housekeeping', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $user->id)))
            ->orderBy('due_date')->orderByRaw("case type when 'prepare' then 0 when 'clean' then 1 else 2 end");

        return view('staff.tasks', [
            'tasks' => $query->limit(200)->get(),
            'day' => $day,
            'workers' => $user->hasPermission('tasks.assign') ? User::whereIn('role', ['housekeeping', 'supervisor'])->orderBy('name')->get() : collect(),
            'rooms' => Room::with('facility')->where('active', true)->orderBy('facility_id')->orderBy('number')->get(),
        ]);
    }

    public function rooms()
    {
        $facilities = Facility::whereHas('rooms')->with(['rooms' => fn ($q) => $q->where('active', true)->with(['bookings' => fn ($b) => $b
            ->where('status', 'confirmed')->whereNull('checked_out_at')->whereDate('end_date', '>=', today())->orderBy('start_date')])])->get();

        return view('staff.rooms', compact('facilities'));
    }

    /** Polled by the app every 30 s to raise a notification when new tasks arrive. */
    public function feed(Request $request)
    {
        $user = $request->user();
        $tasks = StaffTask::active()->whereDate('due_date', '<=', today()->addDay())
            ->when($user->role === 'housekeeping', fn ($q) => $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhere('assigned_to', $user->id)));

        return response()->json([
            'open' => (clone $tasks)->count(),
            'latest_id' => (int) (clone $tasks)->max('id'),
            'latest_title' => (clone $tasks)->latest('id')->value('title'),
        ]);
    }

    public function start(Request $request, StaffTask $task, HousekeepingService $hk)
    {
        $this->authorizeTask($request, $task);
        $hk->start($task, $request->user());

        return back()->with('ok', 'بدأت المهمة.');
    }

    public function done(Request $request, StaffTask $task, HousekeepingService $hk)
    {
        $this->authorizeTask($request, $task);
        $hk->complete($task, $request->user());

        return back()->with('ok', 'أُنجزت المهمة'.($task->room ? '، والغرفة '.$task->room->number.' جاهزة.' : '.'));
    }

    public function assign(Request $request, StaffTask $task)
    {
        abort_unless($request->user()->hasPermission('tasks.assign'), 403);
        $data = $request->validate(['assigned_to' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['housekeeping', 'supervisor'])]]);
        $task->update($data);

        return back()->with('ok', 'تم إسناد المهمة.');
    }

    public function store(Request $request, HousekeepingService $hk)
    {
        abort_unless($request->user()->hasPermission('tasks.assign'), 403);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'room_id' => 'nullable|exists:rooms,id',
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['housekeeping', 'supervisor'])],
            'due_date' => 'nullable|date',
        ]);
        $hk->createTask(['type' => 'other', 'due_date' => $data['due_date'] ?? today()] + $data, $request->user());

        return back()->with('ok', 'أُضيفت المهمة.');
    }

    public function roomStatus(Request $request, Room $room)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Room::STATUSES))]]);
        $room->update($data);

        return back()->with('ok', "الغرفة {$room->number}: ".Room::STATUSES[$data['status']]);
    }

    private function authorizeTask(Request $request, StaffTask $task): void
    {
        $user = $request->user();
        abort_if($user->role === 'housekeeping' && $task->assigned_to && $task->assigned_to !== $user->id, 403, 'هذه المهمة مسندة لزميل آخر.');
        abort_unless(in_array($task->status, ['open', 'in_progress'], true), 422, 'المهمة مغلقة.');
    }
}

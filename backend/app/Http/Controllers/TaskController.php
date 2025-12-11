<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Notifications\TaskCreatedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Notification;

class TaskController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Task::class, 'task');
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:planned,in_progress,done'],
            'executor_id' => ['nullable', 'integer', 'exists:users,id'],
            'due_date_from' => ['nullable', 'date_format:Y-m-d'],
            'due_date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = Task::query()->with(['executor', 'creator', 'media']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['executor_id'])) {
            $query->where('executor_id', $filters['executor_id']);
        }

        if (!empty($filters['due_date_from'])) {
            $query->whereDate('due_date', '>=', $filters['due_date_from']);
        }

        if (!empty($filters['due_date_to'])) {
            $query->whereDate('due_date', '<=', $filters['due_date_to']);
        }

        $tasks = $query
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate();

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        $task = Task::create($data);

        $task->load(['executor', 'creator']);

        if ($request->hasFile('attachment')) {
            $task->addMediaFromRequest('attachment')->toMediaCollection('attachment');
            $task->load('media');
        }

        $recipients = collect([$task->creator, $task->executor])
            ->filter()
            ->unique('id');

        Notification::send($recipients, new TaskCreatedNotification($task));

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        $task->load(['executor', 'creator', 'media']);

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task->fill($request->validated());
        $task->save();

        if ($request->hasFile('attachment')) {
            $task->clearMediaCollection('attachment');
            $task->addMediaFromRequest('attachment')->toMediaCollection('attachment');
        }

        $task->load(['executor', 'creator', 'media']);

        return new TaskResource($task);
    }

    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}

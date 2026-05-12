<?php

namespace App\Http\Controllers;

use App\Models\task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function saveItem(Request $request) {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            $newTask = new task;

            $validated = $request->validate([
                'task' => 'required',
            ]);

            $newTask->tasks = $request->task;
            $newTask->is_complete = 0;

            if($request->day === "today") {
                $newTask->date_of_completion = now()->addDay();
            } elseif ($request->day === "tomorrow") {
                $newTask->date_of_completion = now()->addDays(2);
            }

            $newTask->save();

            // Wide event: structured log with business context
            Log::info('task_created', [
                'event' => 'task_created',
                'request_id' => $requestId,
                'method' => 'POST',
                'route' => 'saveItemRoute',
                'task_id' => $newTask->id,
                'task_length' => strlen($request->task),
                'completion_day' => $request->day,
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('task_create_failed', [
                'event' => 'task_create_failed',
                'request_id' => $requestId,
                'method' => 'POST',
                'route' => 'saveItemRoute',
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }

    public function index(/* Task $task */)
    {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            $tasks = task::where('is_complete', 0)->get();
            $completedTasks = task::where('is_complete', 1)->get();

            // Wide event: structured log with query results
            Log::info('tasks_listed', [
                'event' => 'tasks_listed',
                'request_id' => $requestId,
                'method' => 'GET',
                'route' => 'mainRoute',
                'pending_tasks_count' => $tasks->count(),
                'completed_tasks_count' => $completedTasks->count(),
                'total_tasks_count' => $tasks->count() + $completedTasks->count(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return view('mainpage', [
                'currentTime' => Carbon::now(),
                'tasks' => $tasks,
                'completedTasks' => $completedTasks
            ]);
        } catch (\Exception $e) {
            Log::error('tasks_list_failed', [
                'event' => 'tasks_list_failed',
                'request_id' => $requestId,
                'method' => 'GET',
                'route' => 'mainRoute',
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }

    public function markComplete($id)
    {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            $completedTask = task::find($id);

            if (!$completedTask) {
                Log::warning('task_mark_complete_not_found', [
                    'event' => 'task_mark_complete_not_found',
                    'request_id' => $requestId,
                    'method' => 'POST',
                    'route' => 'markCompleteRoute',
                    'task_attempted_id' => $id,
                    'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                    'timestamp' => now()->toISOString(),
                    'outcome' => 'not_found',
                ]);
                return redirect('/')->with('error', 'Task not found');
            }

            $completedTask->is_complete = 1;
            $completedTask->save();

            // Wide event: structured log
            Log::info('task_completed', [
                'event' => 'task_completed',
                'request_id' => $requestId,
                'method' => 'POST',
                'route' => 'markCompleteRoute',
                'task_id' => $id,
                'task_content' => $completedTask->tasks,
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('task_complete_failed', [
                'event' => 'task_complete_failed',
                'request_id' => $requestId,
                'method' => 'POST',
                'route' => 'markCompleteRoute',
                'task_id' => $id,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }

    public function editRoute(Task $task) {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            Log::info('task_edit_viewed', [
                'event' => 'task_edit_viewed',
                'request_id' => $requestId,
                'method' => 'GET',
                'route' => 'editRoute',
                'task_id' => $task->id,
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return view('edit', [
                'task' => $task
            ]);
        } catch (\Exception $e) {
            Log::error('task_edit_view_failed', [
                'event' => 'task_edit_view_failed',
                'request_id' => $requestId,
                'method' => 'GET',
                'route' => 'editRoute',
                'task_id' => $task->id,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }

    public function updateRoute(Request $request, Task $task) {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            $oldContent = $task->tasks;
            $task->tasks = $request->task;
            $task->save();

            Log::info('task_updated', [
                'event' => 'task_updated',
                'request_id' => $requestId,
                'method' => 'PATCH',
                'route' => 'updateRoute',
                'task_id' => $task->id,
                'old_content_length' => strlen($oldContent),
                'new_content_length' => strlen($request->task),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('task_update_failed', [
                'event' => 'task_update_failed',
                'request_id' => $requestId,
                'method' => 'PATCH',
                'route' => 'updateRoute',
                'task_id' => $task->id,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }

    public function deleteRoute(Task $task) {
        $startTime = microtime(true);
        $requestId = uniqid('req_', true);

        try {
            $taskContent = $task->tasks;
            $task->delete();

            Log::info('task_deleted', [
                'event' => 'task_deleted',
                'request_id' => $requestId,
                'method' => 'DELETE',
                'route' => 'deleteRoute',
                'task_id' => $task->id,
                'task_content_length' => strlen($taskContent),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'success',
            ]);

            return redirect('/');
        } catch (\Exception $e) {
            Log::error('task_delete_failed', [
                'event' => 'task_delete_failed',
                'request_id' => $requestId,
                'method' => 'DELETE',
                'route' => 'deleteRoute',
                'task_id' => $task->id,
                'error_type' => get_class($e),
                'error_message' => $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000, 2),
                'timestamp' => now()->toISOString(),
                'outcome' => 'error',
            ]);
            throw $e;
        }
    }
}

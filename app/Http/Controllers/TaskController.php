<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Project;


class TaskController extends Controller
{
    private function normalizeDateTime(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }
    public function index(Request $request)
    {
        $view = $request->get('view', 'month');
        $date = $request->get('date');

        $baseDate = $date
            ? \Carbon\Carbon::parse($date)
            : now();

        if ($view === 'day') {
            $rangeStart = $baseDate->copy()->startOfDay();
            $rangeEnd = $baseDate->copy()->endOfDay();
        } elseif ($view === 'week') {
            $rangeStart = $baseDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
            $rangeEnd = $baseDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
        } else {
            $month = (int) $request->get('month', $baseDate->month);
            $year = (int) $request->get('year', $baseDate->year);

            $baseDate = \Carbon\Carbon::createFromDate($year, $month, 1);

            $rangeStart = $baseDate->copy()->startOfMonth()->startOfDay();
            $rangeEnd = $baseDate->copy()->endOfMonth()->endOfDay();
        }

        $tasks = $request->user()
            ->tasks()
            ->with(['subtasks', 'assignedUser'])
            ->where(function ($query) use ($rangeStart, $rangeEnd) {
                $query
                    ->where(function ($q) use ($rangeStart, $rangeEnd) {
                        $q->whereBetween('start_at', [$rangeStart, $rangeEnd])
                        ->orWhereBetween('end_at', [$rangeStart, $rangeEnd]);
                    })
                    ->orWhere(function ($q) use ($rangeEnd) {
                        $q->where('type', 'task')
                        ->where('is_recurring', true)
                        ->whereNotNull('recurrence_type')
                        ->whereNotNull('recurrence_interval')
                        ->where(function ($r) use ($rangeEnd) {
                            $r->whereDate('recurrence_start_date', '<=', $rangeEnd->toDateString())
                                ->orWhere(function ($fallback) use ($rangeEnd) {
                                    $fallback->whereNull('recurrence_start_date')
                                            ->whereDate('start_at', '<=', $rangeEnd->toDateString());
                                });
                        });
                    });
            })
            ->orderBy('start_at')
            ->get();

        $users = \App\Models\User::select('id', 'name')->get();

        return \Inertia\Inertia::render('Calendar/Index', [
            'tasks' => $tasks,
            'projects' => Project::orderBy('name')->get(),
            'users' => $users,
            'filters' => [
                'view' => $view,
                'month' => $baseDate->month,
                'year' => $baseDate->year,
                'date' => $baseDate->toDateString(),
            ],
            'authUser' => $request->user(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:activity,task'],
            'status' => ['required', 'string', 'max:50'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence_type' => ['nullable', 'in:daily,weekly,monthly,yearly'],
            'recurrence_interval' => ['nullable', 'integer', 'min:1'],
            'recurrence_start_date' => ['nullable', 'date'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated['recurrence_start_date'] = $this->normalizeDate($validated['recurrence_start_date'] ?? null);

        $validated['is_recurring'] = $request->boolean('is_recurring');

        if (!empty($validated['start_at'])) {
            $validated['start_at'] = $this->normalizeDateTime($validated['start_at']);
        }

        if (!empty($validated['end_at'])) {
            $validated['end_at'] = $this->normalizeDateTime($validated['end_at']);
        }

        if ($validated['type'] === 'task') {
            if (empty($validated['start_at'])) {
                return back()->withErrors([
                    'start_at' => 'La tarea debe tener fecha de inicio.',
                ])->withInput();
            }

            if (empty($validated['end_at'])) {
                return back()->withErrors([
                    'end_at' => 'La tarea debe tener fecha de fin.',
                ])->withInput();
            }

            if (strtotime($validated['end_at']) < strtotime($validated['start_at'])) {
                return back()->withErrors([
                    'end_at' => 'La fecha fin no puede ser menor que la fecha inicio.',
                ])->withInput();
            }

            if (!empty($validated['is_recurring'])) {
                if (empty($validated['recurrence_type'])) {
                    return back()->withErrors([
                        'recurrence_type' => 'Debes indicar el tipo de repetición.',
                    ])->withInput();
                }

                if (empty($validated['recurrence_interval'])) {
                    return back()->withErrors([
                        'recurrence_interval' => 'Debes indicar cada cuánto se repite.',
                    ])->withInput();
                }

                if (empty($validated['recurrence_start_date'])) {
                    return back()->withErrors([
                        'recurrence_start_date' => 'Debes indicar desde qué fecha empieza a repetirse.',
                    ])->withInput();
                }
            } else {
                $validated['recurrence_type'] = null;
                $validated['recurrence_interval'] = null;
                $validated['recurrence_start_date'] = null;
            }
        }

        if ($validated['type'] === 'activity') {
            $validated['end_at'] = null;
            $validated['is_recurring'] = false;
            $validated['recurrence_type'] = null;
            $validated['recurrence_interval'] = null;
            $validated['recurrence_start_date'] = null;
        }

        $request->user()->tasks()->create($validated);

        return redirect()->back()->with('success', 'Registro creado correctamente');
    }

    public function update(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:activity,task'],
            'status' => ['required', 'string', 'max:50'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence_type' => ['nullable', 'string', 'max:50'],
            'recurrence_interval' => ['nullable', 'integer', 'min:1'],
            'recurrence_start_date' => ['nullable', 'date'],
            'assigned_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $validated['is_recurring'] = $request->boolean('is_recurring');
        $validated['recurrence_start_date'] = $this->normalizeDate($validated['recurrence_start_date'] ?? null);

        $validated['start_at'] = $validated['start_at']
        ? \Carbon\Carbon::parse($validated['start_at'])
        : null;

        $validated['end_at'] = $validated['end_at']
        ? \Carbon\Carbon::parse($validated['end_at'])
        : null;

        if ($validated['type'] === 'task') {
            if (empty($validated['start_at'])) {
                return back()->withErrors([
                    'start_at' => 'La tarea debe tener fecha de inicio.',
                ])->withInput();
            }

            if (empty($validated['end_at'])) {
                return back()->withErrors([
                    'end_at' => 'La tarea debe tener fecha de fin.',
                ])->withInput();
            }

            if (strtotime($validated['end_at']) < strtotime($validated['start_at'])) {
                return back()->withErrors([
                    'end_at' => 'La fecha fin no puede ser menor que la fecha inicio.',
                ])->withInput();
            }

            if (!empty($validated['is_recurring'])) {
                if (empty($validated['recurrence_type'])) {
                    return back()->withErrors([
                        'recurrence_type' => 'Debes indicar el tipo de repetición.',
                    ])->withInput();
                }

                if (empty($validated['recurrence_interval'])) {
                    return back()->withErrors([
                        'recurrence_interval' => 'Debes indicar cada cuánto se repite.',
                    ])->withInput();
                }

                if (empty($validated['recurrence_start_date'])) {
                    return back()->withErrors([
                        'recurrence_start_date' => 'Debes indicar desde qué fecha empieza a repetirse.',
                    ])->withInput();
                }
            } else {
                $validated['recurrence_type'] = null;
                $validated['recurrence_interval'] = null;
                $validated['recurrence_start_date'] = null;
            }
        }

        if ($validated['type'] === 'activity') {
            $validated['end_at'] = null;
            $validated['is_recurring'] = false;
            $validated['recurrence_type'] = null;
            $validated['recurrence_interval'] = null;
            $validated['recurrence_start_date'] = null;
        }

        $task->update($validated);

        return redirect()->back()->with('success', 'Registro actualizado correctamente');
    }

    public function destroy(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        $task->delete();

        return redirect()->back()->with('success', 'Tarea eliminada correctamente');
    }

    private function normalizeDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return \Carbon\Carbon::parse($value)->format('Y-m-d');
    }
    public function updateStatus(Request $request, Task $task)
    {
        $userId = auth()->id();

        $canMove = $task->user_id === $userId
            || $task->assigned_user_id === $userId;

        if (! $canMove) {
            abort(403, 'Solo el creador o el usuario asignado pueden mover esta tarea.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,done'],
        ]);

        $task->update([
            'status' => $validated['status'],
        ]);

        return redirect()->back();
    }
}

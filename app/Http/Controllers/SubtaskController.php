<?php

namespace App\Http\Controllers;

use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\Request;

class SubtaskController extends Controller
{
    public function store(Request $request, Task $task)
    {
        abort_unless($task->user_id === $request->user()->id, 403);

        if ($task->type !== 'task') {
            return back()->withErrors([
                'subtasks' => 'Solo las tareas pueden tener subtareas.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'end_at' => ['nullable', 'date'],
        ]);

        $task->subtasks()->create([
            'title' => $validated['title'],
            'status' => $validated['status'] ?? 'pending',
            'end_at' => $validated['end_at'] ?? null,
        ]);

        return back()->with('success', 'Subtarea creada correctamente');
    }

    public function update(Request $request, Subtask $subtask)
    {
        abort_unless($subtask->task->user_id === $request->user()->id, 403);

        if ($subtask->task->type !== 'task') {
            return back()->withErrors([
                'subtasks' => 'Solo las tareas pueden tener subtareas.',
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:50'],
            'end_at' => ['nullable', 'date'],
        ]);

        $subtask->update($validated);

        return back()->with('success', 'Subtarea actualizada correctamente');
    }

    public function destroy(Request $request, Subtask $subtask)
    {
        abort_unless($subtask->task->user_id === $request->user()->id, 403);

        $subtask->delete();

        return back()->with('success', 'Subtarea eliminada correctamente');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProjectCalendarController extends Controller
{
    public function show(Project $project)
    {
        $user = auth()->user();

        $isOwner = $project->owner_id === $user->id;

        $isAssigned = $project->users()
            ->where('users.id', $user->id)
            ->exists();

        if (!$isOwner && !$isAssigned) {
            abort(403);
        }

        $project->load([
            'owner',
            'users',
            'tasks.assignedUser',
            'tasks.subtasks',
            'tasks.project',
        ]);

        return Inertia::render('Calendar/ProjectCalendar', [
            'project' => $project,
            'tasks' => $project->tasks,
            'users' => $project->users,
            'filters' => [
                'view' => request('view', 'month'),
                'month' => request('month', now()->month),
                'year' => request('year', now()->year),
                'date' => request('date', now()->toDateString()),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Inertia\Inertia;


class ProjectKanbanController extends Controller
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

        ]);

        $users = $project->users;

        if ($project->owner && !$users->contains('id', $project->owner->id)) {
            $users->push($project->owner);
        }

        return Inertia::render('Kanban/ProjectKanban', [
            'project' => $project,
            'tasks' => $project->tasks,
            'users' => $users,
        ]);
    }
}

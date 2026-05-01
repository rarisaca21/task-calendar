<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\Models\User;

class ProjectController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $ownedProjects = Project::with(['users'])
            ->where('owner_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $assignedProjects = Project::with(['owner', 'users'])
            ->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->where('owner_id', '!=', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $users = User::select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        return Inertia::render('Projects/Index', [
            'ownedProjects' => $ownedProjects,
            'assignedProjects' => $assignedProjects,
            'users' => $users,
        ]);
    }

    public function store(Request $request)
    {

        $this->ensureAdmin();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['exists:users,id'],
        ]);

        $project = Project::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? '#1677ff',
            'owner_id' => auth()->id(),
            'status' => 'active',
        ]);

        // 🔥 ESTA PARTE ES CLAVE
        if (!empty($validated['user_ids'])) {
            $userIds = $validated['user_ids'] ?? [];

            // aseguramos que el owner siempre esté incluido
            $userIds[] = auth()->id();

            // eliminamos duplicados
            $userIds = array_unique($userIds);

            $project->users()->sync($validated['user_ids']);
        }

        return redirect()->route('projects.index');
    }

    public function update(Request $request, Project $project)
    {
        $this->ensureAdmin();
        if ($project->owner_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['exists:users,id'],
        ]);

        $project->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? '#1677ff',
        ]);

        // 🔥 ESTA LÍNEA ES LA CLAVE
        $userIds = $validated['user_ids'] ?? [];

        // aseguramos que el owner siempre esté dentro
        $userIds[] = auth()->id();

        // quitamos duplicados
        $userIds = array_unique($userIds);

        // 🔥 SINCRONIZA
        $project->users()->sync($userIds);

        return redirect()->route('projects.index');
    }

    public function destroy(Project $project)
    {
        $this->ensureAdmin();
        if ($project->owner_id !== Auth::id()) {
            abort(403, 'No puedes eliminar este proyecto.');
        }

        if ($project->tasks()->exists()) {
            return redirect()->back()->withErrors([
                'project' => 'No puedes eliminar un proyecto que tiene tareas.',
            ]);
        }

        $project->delete();

        return redirect()->back();
    }
    private function ensureAdmin(): void
    {
        if (!auth()->user()?->isAdmin()) {
            abort(403, 'Solo un administrador puede realizar esta acción.');
        }
    }
}

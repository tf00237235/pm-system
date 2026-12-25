<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Any authenticated user may see the project list (results are scoped in the controller).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('projects.manage')
            || $project->owner_id === $user->id
            || $project->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('projects.manage');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('projects.manage') || $project->owner_id === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('projects.manage');
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $user->can('projects.manage') || $project->owner_id === $user->id;
    }
}

<?php

namespace App\Services;

use App\Enums\AssignmentType;
use App\Models\Project;
use App\Models\User;
use RuntimeException;

class TicketAssignmentService
{
    /**
     * Resolve the maintainer a ticket should be assigned to.
     *
     * Manual assignment uses the given user as-is (after confirming eligibility);
     * random assignment picks uniformly at random among the project's maintainers.
     */
    public function resolve(Project $project, AssignmentType $type, ?int $manualUserId): ?User
    {
        if ($type === AssignmentType::Manual) {
            if ($manualUserId === null) {
                throw new RuntimeException('指定維護者時必須選擇一位維護人。');
            }

            $maintainer = $project->maintainers()->where('users.id', $manualUserId)->first();

            if (! $maintainer) {
                throw new RuntimeException('所選使用者不是此專案的維護人。');
            }

            return $maintainer;
        }

        return $project->maintainers()->inRandomOrder()->first();
    }
}

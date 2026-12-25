<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Any authenticated user may see the ticket list (results are scoped in the controller).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->can('tickets.assign')
            || $ticket->created_by === $user->id
            || $ticket->assigned_to === $user->id
            || $ticket->project->members()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('tickets.create');
    }

    /**
     * Reassign the maintainer, manually or at random.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->can('tickets.assign') || $ticket->project->owner_id === $user->id;
    }

    /**
     * Move the ticket's workflow status forward (not the sign-off steps).
     */
    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $ticket->assigned_to === $user->id || $user->can('tickets.assign');
    }

    /**
     * The maintainer confirms their work is done, sending the ticket for the creator's review.
     */
    public function signAsMaintainer(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::InProgress
            && $ticket->assigned_to === $user->id;
    }

    /**
     * The creator accepts the completed work and closes the ticket, or rejects it to reopen.
     */
    public function signAsCreator(User $user, Ticket $ticket): bool
    {
        return $ticket->status === TicketStatus::PendingConfirmation
            && $ticket->created_by === $user->id;
    }
}

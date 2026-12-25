<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id', 'title', 'description', 'priority', 'status', 'assignment_type',
    'created_by', 'assigned_to', 'due_date',
    'maintainer_signed_at', 'maintainer_signed_by', 'creator_signed_at', 'creator_signed_by',
])]
class Ticket extends Model
{
    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'assignment_type' => AssignmentType::class,
            'due_date' => 'date',
            'maintainer_signed_at' => 'datetime',
            'creator_signed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function maintainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function maintainerSignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maintainer_signed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creatorSignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_signed_by');
    }

    /**
     * @return HasMany<TicketStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(TicketStatusLog::class)->latest();
    }

    protected static function booted(): void
    {
        static::creating(function (self $ticket): void {
            if (empty($ticket->ticket_no)) {
                $today = now()->format('Ymd');
                $sequence = static::whereDate('created_at', now()->toDateString())->count() + 1;
                $ticket->ticket_no = sprintf('T-%s-%04d', $today, $sequence);
            }
        });
    }
}

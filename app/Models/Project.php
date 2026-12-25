<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name', 'description', 'status', 'owner_id', 'created_by', 'start_date', 'end_date'])]
class Project extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('is_maintainer')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function maintainers(): BelongsToMany
    {
        return $this->members()->wherePivot('is_maintainer', true);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $project): void {
            if (empty($project->code)) {
                $sequence = static::withTrashed()->count() + 1;
                $project->code = sprintf('PRJ-%04d', $sequence);
            }
        });
    }
}

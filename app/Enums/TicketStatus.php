<?php

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case PendingConfirmation = 'pending_confirmation';
    case Closed = 'closed';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Open => '待處理',
            self::InProgress => '處理中',
            self::PendingConfirmation => '待確認結案',
            self::Closed => '已結案',
            self::Reopened => '已退回重開',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Open => 'gray',
            self::InProgress => 'blue',
            self::PendingConfirmation => 'yellow',
            self::Closed => 'green',
            self::Reopened => 'red',
        };
    }

    /**
     * Statuses this status may transition into, keyed by the actor allowed to make the move.
     *
     * @return array<string>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Open => [self::InProgress->value],
            self::InProgress => [self::PendingConfirmation->value],
            self::PendingConfirmation => [self::Closed->value, self::Reopened->value],
            self::Reopened => [self::InProgress->value],
            self::Closed => [],
        };
    }
}

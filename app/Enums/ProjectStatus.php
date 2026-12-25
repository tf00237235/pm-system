<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Planning = 'planning';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planning => '規劃中',
            self::Active => '進行中',
            self::OnHold => '暫停',
            self::Completed => '已完成',
            self::Cancelled => '已取消',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Planning => 'gray',
            self::Active => 'blue',
            self::OnHold => 'yellow',
            self::Completed => 'green',
            self::Cancelled => 'red',
        };
    }
}

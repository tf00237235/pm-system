<?php

namespace App\Enums;

enum AssignmentType: string
{
    case Manual = 'manual';
    case Random = 'random';

    public function label(): string
    {
        return match ($this) {
            self::Manual => '指定維護者',
            self::Random => '隨機分配',
        };
    }
}

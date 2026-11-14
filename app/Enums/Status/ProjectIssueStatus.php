<?php

namespace App\Enums\Status;

use App\Enums\StatusType;

enum ProjectIssueStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';

    public static function type(): StatusType
    {
        return StatusType::ProjectIssue;
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Terbuka',
            self::Resolved => 'Terselesaikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Resolved => 'success',
        };
    }
}

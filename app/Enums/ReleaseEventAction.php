<?php

// app/Enums/ReleaseEventAction.php
declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReleaseEventAction: string implements HasColor, HasLabel
{
    case Publish = 'publish';
    case Rollback = 'rollback';
    case Unlock = 'unlock';

    public function getLabel(): string
    {
        return match ($this) {
            self::Publish => 'Published',
            self::Rollback => 'Rolled back',
            self::Unlock => 'Unlocked',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Publish => 'success',
            self::Rollback => 'danger',
            self::Unlock => 'warning',
        };
    }
}

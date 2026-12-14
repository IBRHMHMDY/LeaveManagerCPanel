<?php

// app/Enums/ReleaseUpdatePolicy.php
declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReleaseUpdatePolicy: string implements HasColor, HasLabel
{
    case Forced = 'forced';
    case Optional = 'optional';

    public function getLabel(): string
    {
        return match ($this) {
            self::Forced => 'Forced',
            self::Optional => 'Optional',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Forced => 'danger',
            self::Optional => 'info',
        };
    }
}

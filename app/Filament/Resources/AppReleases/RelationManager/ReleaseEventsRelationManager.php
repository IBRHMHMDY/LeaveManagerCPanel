<?php

// ReleaseEventsRelationManager.php
declare(strict_types=1);

namespace App\Filament\Resources\AppReleases\RelationManager;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class ReleaseEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'History';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Action')
                    ->badge(),
                TextColumn::make('version')
                    ->label('Version'),
                TextColumn::make('previous_version')
                    ->label('From')
                    ->placeholder('-'),
                TextColumn::make('min_required_version')
                    ->label('Min')
                    ->placeholder('-'),
                TextColumn::make('maintenance_mode')
                    ->label('Maintenance')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
                TextColumn::make('note')
                    ->label('Note')
                    ->wrap(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25]);
    }
}

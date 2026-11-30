<?php

namespace App\Filament\Resources\Medixa\AccessLogs\Tables;

use App\Filament\Support\DateRangeTableFilter;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Participant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class AccessLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['participant', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('participant_name')
                    ->label('Participant')
                    ->state(fn (AccessLog $record): string => $record->participant?->full_name ?? '-'),
                TextColumn::make('user_name')
                    ->label('User')
                    ->state(fn (AccessLog $record): string => $record->user
                        ? $record->user->name
                        : ($record->user_id === null ? 'Public scan' : 'Deleted user'))
                    ->description(fn (AccessLog $record): ?string => $record->user?->email),
                TextColumn::make('action')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Str::headline($state))
                    ->sortable(),
                TextColumn::make('method')
                    ->placeholder('-'),
                TextColumn::make('section_key')
                    ->label('Section')
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.sections.'.$state.'.label', $state))
                    ->placeholder('-'),
                TextColumn::make('ip')
                    ->label('IP')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->options(fn (): array => AccessLog::query()
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action')
                        ->mapWithKeys(fn (string $action): array => [$action => Str::headline($action)])
                        ->all()),
                SelectFilter::make('participant_id')
                    ->label('Participant')
                    ->searchable()
                    ->options(fn (): array => Participant::withTrashed()
                        ->orderBy('last_name')
                        ->orderBy('first_name')
                        ->get(['id', 'first_name', 'last_name'])
                        ->mapWithKeys(fn (Participant $p): array => [$p->id => $p->full_name])
                        ->all()),
                DateRangeTableFilter::make('created_at', 'Date range'),
            ])
            ->recordActions([]);
    }
}

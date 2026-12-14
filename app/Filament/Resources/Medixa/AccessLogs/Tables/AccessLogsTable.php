<?php

namespace App\Filament\Resources\Medixa\AccessLogs\Tables;

use App\Filament\Support\DateRangeTableFilter;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Patient;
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['patient', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('patient_name')
                    ->label('Patient')
                    ->state(fn (AccessLog $record): string => $record->patient?->full_name ?? '-'),
                TextColumn::make('user_name')
                    ->label('User')
                    ->state(fn (AccessLog $record): string => $record->user
                        ? $record->user->name
                        : ($record->user_id === null ? 'Public scan' : 'Deleted user'))
                    ->description(fn (AccessLog $record): ?string => $record->user?->email),
                TextColumn::make('action')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => static::actionLabel($state))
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
                        ->mapWithKeys(fn (string $action): array => [$action => static::actionLabel($action)])
                        ->all()),
                SelectFilter::make('patient_id')
                    ->label('Patient')
                    ->searchable()
                    ->options(fn (): array => Patient::withTrashed()
                        ->orderBy('last_name')
                        ->orderBy('first_name')
                        ->get(['id', 'first_name', 'last_name'])
                        ->mapWithKeys(fn (Patient $p): array => [$p->id => $p->full_name])
                        ->all()),
                DateRangeTableFilter::make('created_at', 'Date range'),
            ])
            ->recordActions([]);
    }

    /** Logged action as words; internal "patient" names read as "patient". */
    public static function actionLabel(string $action): string
    {
        return Str::headline(str_replace('patient', 'patient', $action));
    }
}

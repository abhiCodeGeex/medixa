<?php

namespace App\Filament\Resources\Medixa\Patients;

use App\Filament\Resources\Medixa\Concerns\AuthorizesMedixaAdmin;
use App\Filament\Resources\Medixa\Patients\Pages\EditPatient;
use App\Filament\Resources\Medixa\Patients\Pages\ListPatients;
use App\Filament\Resources\Medixa\Patients\Pages\ViewPatient;
use App\Filament\Resources\Medixa\Patients\Schemas\PatientForm;
use App\Filament\Resources\Medixa\Patients\Schemas\PatientInfolist;
use App\Filament\Resources\Medixa\Patients\Tables\PatientsTable;
use App\Models\Medixa\Patient;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Admin management of patients: owner, assigned users and ID.
 * Deliberately shows no section data and no care notes (health information).
 */
class PatientResource extends Resource
{
    use AuthorizesMedixaAdmin;

    protected static ?string $model = Patient::class;

    protected static ?string $slug = 'medixa/patients';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Patients';

    protected static ?string $modelLabel = 'patient';

    protected static ?string $pluralModelLabel = 'patients';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return PatientForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PatientInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PatientsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPatients::route('/'),
            'view' => ViewPatient::route('/{record}'),
            'edit' => EditPatient::route('/{record}/edit'),
        ];
    }
}

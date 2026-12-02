<?php

namespace App\Filament\Pages\Medixa;

use App\Models\Medixa\TemplateSection;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Template-wide section settings (medixa_template_sections): on/off, order and the default
 * permission matrix every participant starts from. Managers can still override per participant.
 */
class ParticipantTemplate extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Participant template';

    protected static ?string $title = 'Participant template';

    protected static ?string $slug = 'medixa/template';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament-panels::pages.page';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->admin_role?->canWrite() ?? false);
    }

    public function mount(): void
    {
        $this->form->fill(['sections' => $this->currentState()]);
    }

    /** @return array<string, array{is_enabled: bool, sort: int, permissions: array<int, list<string>>}> */
    protected function currentState(): array
    {
        SectionPermissions::flushTemplateCache();
        $rows = SectionPermissions::templateRows();
        $state = [];

        foreach (SectionPermissions::allSectionKeys() as $position => $key) {
            $state[$key] = [
                'is_enabled' => $rows[$key]->is_enabled ?? true,
                'sort' => $rows[$key]->sort ?? $position + 1,
                'permissions' => $this->matrixState(SectionPermissions::defaultsFor($key)),
            ];
        }

        return $state;
    }

    /** Form state keys are strings ("1".."4") so Livewire keeps them stable. */
    protected function matrixState(array $matrix): array
    {
        $out = [];
        foreach ($matrix as $level => $actions) {
            $out[(string) $level] = array_values($actions);
        }

        return $out;
    }

    /** Matrix from config only (section default, else global default), normalised. @return array<int, list<string>> */
    protected static function configDefaults(string $key): array
    {
        $defaults = config('medixa.sections.'.$key.'.default_permissions') ?? config('medixa.default_permissions', []);
        $out = [];
        foreach (array_keys((array) config('medixa.levels', [])) as $level) {
            $out[(int) $level] = SectionPermissions::normalise($defaults[$level] ?? []);
        }

        return $out;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $actionOptions = collect(config('medixa.actions', SectionPermissions::ACTIONS))
            ->mapWithKeys(fn (string $action): array => [$action => ucfirst($action)])
            ->all();

        $sections = [];
        foreach (SectionPermissions::allSectionKeys() as $key) {
            $levels = [];
            foreach ((array) config('medixa.levels', []) as $level => $label) {
                $levels[] = CheckboxList::make("sections.{$key}.permissions.{$level}")
                    ->label($label)
                    ->options($actionOptions)
                    ->columns(2)
                    ->bulkToggleable(false);
            }

            $sections[] = Section::make((string) config('medixa.sections.'.$key.'.label', $key))
                ->description(config('medixa.sections.'.$key.'.emergency') ? 'Shown on the public emergency view' : null)
                ->key('section-'.$key)
                ->collapsible()
                ->headerActions([
                    Action::make('reset_'.$key)
                        ->label('Reset to defaults')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('The template permissions for this section go back to the built-in defaults.')
                        ->action(fn () => $this->resetSection($key)),
                ])
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        Toggle::make("sections.{$key}.is_enabled")
                            ->label('Section enabled')
                            ->helperText('Off = the section is removed for every participant.'),
                        TextInput::make("sections.{$key}.sort")
                            ->label('Sort order')
                            ->helperText('Position of this section on the profile: 1 shows first, then 2, 3 and so on.')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(9999)
                            ->required(),
                    ]),
                    Grid::make(['default' => 1, 'sm' => 2, 'xl' => 4])->schema($levels),
                ]);
        }

        return $schema->components($sections);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('These are the defaults for every participant. Managers can still override per participant. Turning a section off removes it everywhere.'),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save template')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = (array) ($this->form->getState()['sections'] ?? []);
        $changed = [];

        foreach (SectionPermissions::allSectionKeys() as $key) {
            $input = (array) ($state[$key] ?? []);
            $matrix = [];
            foreach (array_keys((array) config('medixa.levels', [])) as $level) {
                $matrix[(int) $level] = SectionPermissions::normalise($input['permissions'][$level] ?? $input['permissions'][(string) $level] ?? []);
            }

            $row = TemplateSection::query()->firstOrNew(['section_key' => $key]);
            $row->is_enabled = (bool) ($input['is_enabled'] ?? true);
            $row->sort = (int) ($input['sort'] ?? 0) ?: null;
            // Same as the config defaults = store nothing, so later config changes still apply.
            $row->permissions = $matrix === static::configDefaults($key) ? null : $matrix;

            if (! $row->exists || $row->isDirty()) {
                $row->updated_by = auth()->id();
                $row->save();
                $changed[] = $key.($row->is_enabled ? '' : ' (off)');
            }
        }

        if ($changed !== []) {
            app(AccessLogger::class)->log(null, 'template_changed', null, 'admin', 'Template saved: '.implode(', ', $changed));
        }

        $this->form->fill(['sections' => $this->currentState()]);

        Notification::make()->title('Template saved')->success()->send();
    }

    public function resetSection(string $key): void
    {
        if (! array_key_exists($key, (array) config('medixa.sections', []))) {
            return;
        }

        $row = TemplateSection::query()->where('section_key', $key)->first();
        if ($row && $row->permissions !== null) {
            $row->forceFill(['permissions' => null, 'updated_by' => auth()->id()])->save();
            app(AccessLogger::class)->log(null, 'template_changed', $key, 'admin', 'Permissions reset to defaults: '.$key);
        }

        SectionPermissions::flushTemplateCache();
        $this->data['sections'][$key]['permissions'] = $this->matrixState(SectionPermissions::defaultsFor($key));

        Notification::make()->title('Permissions reset to defaults')->success()->send();
    }
}

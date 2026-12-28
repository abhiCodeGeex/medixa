<?php

namespace App\Filament\Pages\Mavira;

use App\Models\Mavira\TemplateSection;
use App\Models\User;
use App\Services\Mavira\AccessLogger;
use App\Services\Mavira\SectionPermissions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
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
 * Template settings (mavira_template_sections): the default ticks every patient starts from -
 * Show, Public, Family, Carer, Doctor. Kept simple on purpose: no ordering and no reset here; saving
 * leaves the stored sort order alone. Owners can still change the ticks per patient.
 */
class PatientTemplate extends Page
{
    /** Audience ticks and their labels, in the order of the client screenshot. */
    public const AUDIENCES = ['public' => 'Public', 'family' => 'Family', 'carer' => 'Carer', 'doctor' => 'Doctor'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Mavira Health';

    protected static ?string $navigationLabel = 'Template settings';

    protected static ?string $title = 'Template settings';

    protected static ?string $slug = 'mavira/template';

    protected static ?int $navigationSort = 3;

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

    /** @return array<string, array{visibility: array<string, bool>}> */
    protected function currentState(): array
    {
        SectionPermissions::flushTemplateCache();
        $state = [];

        foreach (SectionPermissions::sectionKeys() as $key) {
            $state[$key] = [
                'visibility' => SectionPermissions::defaultsFor($key),
            ];
        }

        return $state;
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (SectionPermissions::sectionKeys() as $key) {
            $ticks = [
                Toggle::make("sections.{$key}.visibility.show")
                    ->label('Show')
                    ->helperText('Off = hidden from all users (the owner still sees it).'),
            ];
            foreach (self::AUDIENCES as $tick => $label) {
                $ticks[] = Checkbox::make("sections.{$key}.visibility.{$tick}")->label($label);
            }

            $sections[] = Section::make((string) config('mavira.sections.'.$key.'.label', $key))
                ->description((string) config('mavira.sections.'.$key.'.description', ''))
                ->key('section-'.$key)
                ->collapsible()
                ->schema([
                    Grid::make(['default' => 2, 'sm' => 3, 'xl' => 5])->schema($ticks),
                ]);
        }

        return $schema->components($sections);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make('These are the defaults for every patient. Public = on the scan page for anyone. Family / Carer / Doctor = logged-in users with that role. Owners see every section and can change the ticks per patient.'),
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

        // Only the ticks are saved; the stored sort order is left untouched.
        foreach (SectionPermissions::sectionKeys() as $position => $key) {
            $input = (array) ($state[$key] ?? []);

            $row = TemplateSection::query()->firstOrNew(['section_key' => $key]);
            if (! $row->exists) {
                $row->sort = $position + 1; // a new row keeps the order the sections already show in
            }

            $ticks = SectionPermissions::normalise((array) ($input['visibility'] ?? []), array_fill_keys(SectionPermissions::VISIBILITY, false));
            // Same as the config defaults = store nothing, so later config changes still apply.
            $row->visibility = $ticks === SectionPermissions::configDefaults($key) ? null : $ticks;

            if (! $row->exists || $row->isDirty()) {
                $row->updated_by = auth()->id();
                $row->save();
                $changed[] = $key;
            }
        }

        if ($changed !== []) {
            app(AccessLogger::class)->log(null, 'template_changed', null, 'admin', 'Template saved: '.implode(', ', $changed));
        }

        $this->form->fill(['sections' => $this->currentState()]);

        Notification::make()->title('Template saved')->success()->send();
    }
}

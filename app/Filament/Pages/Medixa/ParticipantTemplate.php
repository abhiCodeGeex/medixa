<?php

namespace App\Filament\Pages\Medixa;

use App\Models\Medixa\TemplateSection;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\SectionPermissions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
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
 * Template settings (medixa_template_sections): the default ticks every patient starts from -
 * Show, Public, Family, Carer, Doctor - and the order of the sections. Owners can still change
 * the ticks per patient.
 */
class ParticipantTemplate extends Page
{
    /** Audience ticks and their labels, in the order of the client screenshot. */
    public const AUDIENCES = ['public' => 'Public', 'family' => 'Family', 'carer' => 'Carer', 'doctor' => 'Doctor'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Template settings';

    protected static ?string $title = 'Template settings';

    protected static ?string $slug = 'medixa/template';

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

    /** @return array<string, array{sort: int, visibility: array<string, bool>}> */
    protected function currentState(): array
    {
        SectionPermissions::flushTemplateCache();
        $rows = SectionPermissions::templateRows();
        $state = [];

        foreach (SectionPermissions::sectionKeys() as $position => $key) {
            $state[$key] = [
                'sort' => ($rows[$key]->sort ?? 0) ?: $position + 1,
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

            $sections[] = Section::make((string) config('medixa.sections.'.$key.'.label', $key))
                ->description((string) config('medixa.sections.'.$key.'.description', ''))
                ->key('section-'.$key)
                ->collapsible()
                ->headerActions([
                    Action::make('reset_'.$key)
                        ->label('Reset to defaults')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalDescription('The template ticks for this section go back to the built-in defaults.')
                        ->action(fn () => $this->resetSection($key)),
                ])
                ->schema([
                    Grid::make(['default' => 2, 'sm' => 3, 'xl' => 6])->schema([
                        ...$ticks,
                        TextInput::make("sections.{$key}.sort")
                            ->label('Sort order')
                            ->helperText('1 shows first, then 2, 3 and so on.')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(9999)
                            ->required(),
                    ]),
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

        // Sort order becomes 1..N: by the number entered, ties keep the current order.
        $keys = SectionPermissions::sectionKeys();
        $position = array_flip($keys);
        usort($keys, fn (string $a, string $b): int => [(int) ($state[$a]['sort'] ?? 0) ?: PHP_INT_MAX, $position[$a]]
            <=> [(int) ($state[$b]['sort'] ?? 0) ?: PHP_INT_MAX, $position[$b]]);
        $sorts = array_flip($keys);

        foreach ($keys as $key) {
            $input = (array) ($state[$key] ?? []);

            $row = TemplateSection::query()->firstOrNew(['section_key' => $key]);
            $row->sort = $sorts[$key] + 1;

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

    public function resetSection(string $key): void
    {
        if (! SectionPermissions::exists($key)) {
            return;
        }

        $row = TemplateSection::query()->where('section_key', $key)->first();
        if ($row && $row->visibility !== null) {
            $row->forceFill(['visibility' => null, 'updated_by' => auth()->id()])->save();
            app(AccessLogger::class)->log(null, 'template_changed', $key, 'admin', 'Ticks reset to defaults: '.$key);
        }

        SectionPermissions::flushTemplateCache();
        $this->data['sections'][$key]['visibility'] = SectionPermissions::defaultsFor($key);

        Notification::make()->title('Ticks reset to defaults')->success()->send();
    }
}

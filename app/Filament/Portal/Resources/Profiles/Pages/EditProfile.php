<?php

namespace App\Filament\Portal\Resources\Profiles\Pages;

use App\Filament\Concerns\HandlesDatabaseSaveFailures;
use App\Filament\Portal\Concerns\InteractsWithClientMembership;
use App\Filament\Portal\Resources\Profiles\Pages\Concerns\DropsRemovedVideosFromForm;
use App\Filament\Portal\Resources\Profiles\Pages\Concerns\HasLegacyFormBuilderSidebar;
use App\Filament\Portal\Resources\Profiles\Pages\Concerns\HasLegacyProfileEditorLayout;
use App\Filament\Portal\Resources\Profiles\Pages\Concerns\TracksUnsavedProfileChanges;
use App\Filament\Portal\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Profiles\Pages\Concerns\HasProfileQrActions;
use App\Filament\Resources\Profiles\Pages\Concerns\SyncsProfileAssets;
use App\Services\CodeReleaseService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProfile extends EditRecord
{
    use DropsRemovedVideosFromForm;
    use HandlesDatabaseSaveFailures;
    use HasLegacyFormBuilderSidebar;
    use HasLegacyProfileEditorLayout;
    use HasProfileQrActions;
    use InteractsWithClientMembership;
    use SyncsProfileAssets;
    use TracksUnsavedProfileChanges;

    protected static string $resource = ProfileResource::class;

    /** Legacy edit.php shows a message-only page (no form) for expired codes. */
    public bool $profileIsExpired = false;

    public function getView(): string
    {
        if ($this->profileIsExpired) {
            return 'filament.portal.profiles.expired-profile';
        }

        return 'filament.portal.profiles.legacy-profile-page';
    }

    protected function canDownloadQr(): bool
    {
        return $this->canDownload();
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->record->loadMissing([
            'client',
            'equipmentType',
            'contacts',
            'qrImage',
            'weblinks',
            'logos',
            'pictures',
            'documents',
            'videos',
        ]);

        // Legacy parity: expired codes are not editable (message-only page).
        $this->profileIsExpired = $this->record->isExpired();

        if ($this->profileIsExpired) {
            return;
        }

        // Form Builder is "draft until Save": opening/reloading the editor reverts any
        // element changes that were not committed with the green page SAVE.
        app(\App\Services\FormBuilderDraftService::class)->syncOnOpen((int) $this->record->id);

        $this->consumeFormBuilderOrderSuccess($this->record);
        $this->loadFormBuilderSidebarState($this->record);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $profile = $this->record->loadMissing(['logos', 'logosExtra', 'videos', 'equipmentType']);

        $logo = $profile->logos->first();
        $data['logo_upload'] = $logo?->logo_name;

        $logoExtra = $profile->logosExtra->first();
        $data['logo_extra_upload'] = $logoExtra?->logo_name;
        $data['logo_extra_url'] = $logoExtra?->logo_url;

        $data['video_titles'] = $profile->videos
            ->where('is_extra', false)
            ->map(fn ($video): array => [
                'title' => (string) ($video->title ?? ''),
                'video_name' => (string) ($video->video_name ?? ''),
            ])
            ->values()
            ->all();

        $data['video_extra_titles'] = $profile->videos
            ->where('is_extra', true)
            ->map(fn ($video): array => [
                'title' => (string) ($video->title ?? ''),
                'video_name' => (string) ($video->video_name ?? ''),
            ])
            ->values()
            ->all();

        // Legacy code/index.php defaults destination_url to "http://".
        if (($profile->equipmentType?->slag === 'code') && blank($data['url'] ?? null)) {
            $data['url'] = 'http://';
        }

        // Dirty legacy rows can have form_is_enable=1 without form_active. Never surface
        // Enable as ON until the profile is entitled (purchase or survey/voc free).
        if (! $profile->formBuilderEntitled()) {
            $data['form_is_enable'] = false;

            if ((bool) $profile->form_is_enable) {
                // Persist just the corrected flag with a targeted column update. A full
                // save here is unsafe: the model's `retrieved` hook nulls the sentinel
                // date columns (voc_dob, activation_start_date, activation_end_date) in
                // memory, and saveQuietly() skips the `saving` guard that restores the
                // sentinel — so those NOT NULL columns would be written as NULL and the
                // page would 500 on load.
                $profile->newQuery()->whereKey($profile->getKey())->update(['form_is_enable' => 0]);
                $profile->setAttribute('form_is_enable', false);
                $profile->syncOriginalAttribute('form_is_enable');
            }
        }

        return $data;
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        $type = $this->record->equipmentType?->slag;
        $name = $this->record->equipmentType?->name;

        if ($type === 'code') {
            return 'Edit URL Link Code';
        }

        return $name ? 'Edit '.$name.' Code' : 'Edit Code Profile';
    }

    protected function getHeaderActions(): array
    {
        if ($this->profileIsExpired) {
            return [];
        }

        return [
            ...$this->profileQrHeaderActions(),
            // Legacy code/delete: the row is not removed, it is reset to a blank unused code
            // and lands back on Code Balance. Expired codes cannot be deleted (legacy blocks
            // them too, and the header is empty on an expired profile anyway).
            DeleteAction::make()
                ->label('Delete')
                ->modalHeading('Are you sure you want to delete this code?')
                ->visible(fn (): bool => ProfileResource::canDelete($this->record))
                ->action(function (): void {
                    if ($this->record->isExpired()) {
                        Notification::make()
                            ->title('You can not perform this action on an expired code profile.')
                            ->danger()
                            ->send();

                        return;
                    }

                    app(CodeReleaseService::class)->release($this->record);

                    Notification::make()
                        ->title('Code deleted. It is back in your Code Balance, ready to be set up again.')
                        ->success()
                        ->send();

                    $this->redirect(ProfileResource::getUrl('index', panel: 'portal'));
                }),
        ];
    }

    protected function afterSave(): void
    {
        $this->syncProfileAssets();
        $this->syncFormBuilderSidebarSettings();

        // Commit the current Form Builder elements as the new baseline (they now persist).
        app(\App\Services\FormBuilderDraftService::class)->commit((int) $this->record->id);

        if ($this->record?->exists) {
            // Re-arm the password gate after save so preview/real URL show login again
            // (same browser session may still hold a prior unlock).
            session()->forget('scan_unlock_'.$this->record->id);

            \App\Support\PortalProfilePreview::clearDraft((int) $this->record->id);
            // Ensure weblink-only saves still remount the iframe.
            $this->record->touch();
            $this->record->refresh();
            $this->refreshPhonePreview();
        }

        // What the form holds now is the saved state: SAVE goes back to disabled.
        $this->markProfileStateSaved();
    }

    /**
     * No button at the foot of the form.
     *
     * The page carries its own SAVE above the first card (legacy-profile-page), which follows
     * the page down as you scroll, so the one down here was a second way to do the same thing
     * at the end of a very long form.
     *
     * @return array<\Filament\Actions\Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }
}

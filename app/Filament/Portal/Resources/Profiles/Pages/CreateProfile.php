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
use App\Models\EquipmentType;
use App\Services\ProfileDraftSlotService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

/**
 * "Add a New Code" uses /portal/profiles/create?type=…
 * Implemented as EditRecord on an unused paid slot (still open until Save) so Form
 * Builder has profile_id without bouncing the browser to /profiles/{id}/edit.
 */
class CreateProfile extends EditRecord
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

    protected static ?string $title = 'Add a New Code';

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        $typeSlag = request()->query('type')
            ?: $this->record?->equipmentType?->slag;

        if (filled($typeSlag)) {
            $name = EquipmentType::query()->where('slag', $typeSlag)->value('name')
                ?: $this->record?->equipmentType?->name;

            if ($name) {
                $label = $typeSlag === 'code' ? 'URL Link' : $name;

                return 'Add a New '.$label.' Code';
            }
        }

        return 'Add a New Code';
    }

    /**
     * "Add a New Code" is CREATE, even though it is built on EditRecord. EditRecord would
     * authorise it with canEdit(), so a sub-user granted "Add code" but not "Edit" was
     * refused with a 403 on a page they are entitled to use.
     */
    protected function authorizeAccess(): void
    {
        abort_unless(static::getResource()::canCreate(), 403);
    }

    public function mount(int|string|null $record = null): void
    {
        // Check entitlement before any slot is claimed, so an unentitled user gets a clean
        // 403 rather than falling through to a bail-out that leaves $record uninitialised.
        $this->authorizeAccess();

        // Livewire tests may pass an existing draft id; browser /create has none.
        if (filled($record)) {
            parent::mount($record);
            $this->bootLegacyCreateEditor();

            return;
        }

        $client = $this->currentClient();
        $member = $this->currentClientUser();
        $typeSlag = request()->query('type')
            ?? request()->input('type')
            ?? request()->route('type');

        if (! $client) {
            $this->bailOut(
                'No active client account',
                null,
                ProfileResource::getUrl('index', panel: 'portal'),
            );
        }

        if (blank($typeSlag)) {
            $this->bailOut(
                'Choose a code type first',
                'Use Add a New Code from the Master Code List (e.g. Location).',
                ProfileResource::getUrl('index', panel: 'portal'),
                danger: false,
            );
        }

        // Mavira Health: templates switched off in config cannot be created via a typed URL either.
        abort_unless(\App\Support\LegacyEquipmentTypeLabels::isEnabled((string) $typeSlag), 404);

        $sessionKey = 'portal_create_draft_'.$client->id.'_'.$typeSlag;
        $existingId = (int) session($sessionKey, 0);
        $requestedSlotId = (int) (request()->query('slot') ?? request()->input('slot') ?? 0);
        $slot = null;

        $drafts = app(ProfileDraftSlotService::class);

        if ($requestedSlotId > 0) {
            $slot = $drafts->claimSpecific((int) $client->id, $requestedSlotId, (string) $typeSlag, $member?->id);
        }

        // A specific slot was requested (from Code Balance): only claimSpecific may satisfy it —
        // never silently substitute a session draft or an arbitrary open slot.
        if (! $slot && $existingId > 0 && $requestedSlotId === 0) {
            $slot = \App\Models\Profile::query()
                ->whereKey($existingId)
                ->where('client_id', $client->id)
                ->where('deleted', false)
                ->first();

            // Reuse session draft only while it is still an unsaved open slot for this type.
            if ($slot && ! $slot->update_or_not) {
                $typeId = (int) EquipmentType::query()->where('slag', $typeSlag)->value('id');
                if ((int) $slot->type_id === $typeId) {
                    $slot = $drafts->scrubIfPollutedCreateDraft($slot, $member?->id);
                } else {
                    $slot = $drafts->claimSpecific((int) $client->id, (int) $slot->id, (string) $typeSlag, $member?->id);
                }
            } elseif ($slot && $slot->update_or_not) {
                // Already saved / activated — do not reuse for create.
                $slot = null;
            }
        }

        if (! $slot && $requestedSlotId === 0) {
            $slot = $drafts->claimForCreate((int) $client->id, (string) $typeSlag, $member?->id);
        }

        if (! $slot) {
            $this->bailOut(
                $requestedSlotId > 0
                    ? 'That code slot is not available'
                    : 'No unused codes available',
                $requestedSlotId > 0
                    ? null
                    : 'Purchase codes or activate a code from Code Balance first.',
                $requestedSlotId > 0
                    ? \App\Filament\Portal\Pages\CodeBalance::getUrl(panel: 'portal')
                    : ProfileResource::getUrl('index', panel: 'portal'),
            );
        }

        // Legacy parity: cannot activate/create on an expired code slot.
        if ($slot->isExpired()) {
            $this->bailOut(
                'You can not perform this action on expired profile.',
                null,
                ProfileResource::getUrl('index', panel: 'portal'),
            );
        }

        session([$sessionKey => (int) $slot->getKey()]);

        // Create must open with an empty Form Builder canvas. Reused paid slots often
        // still have form_builder_question rows from a prior profile on the same id.
        app(\App\Services\FormBuilderService::class)->clearFormForCreate($slot);
        $slot = $slot->fresh(['equipmentType', 'client']) ?? $slot;

        parent::mount($slot->getKey());
        $this->bootLegacyCreateEditor();
        $this->formBuilderEmbedNonce++;
    }

    /**
     * Leave the page before anything renders.
     *
     * EditRecord::$record is a typed property, so returning from mount() without one and
     * letting Livewire redirect on dehydrate() is too late: the render pass calls
     * getRecord() first and dies with "must not be accessed before initialization" — a 500
     * where the user should have seen the notification and landed back on the list.
     */
    protected function bailOut(string $title, ?string $body, string $url, bool $danger = true): never
    {
        $notification = Notification::make()->title($title);

        if (filled($body)) {
            $notification->body($body);
        }

        ($danger ? $notification->danger() : $notification->warning())->send();

        // Register the redirect with Livewire (so the flashed notification survives), then
        // abort out before render() can touch the uninitialised $record. A plain
        // RedirectResponse is required: inside the component, redirect() resolves to
        // Livewire's Redirector, which returns itself instead of a Response.
        $this->redirect($url, navigate: false);

        abort(new \Illuminate\Http\RedirectResponse($url));
    }

    protected function bootLegacyCreateEditor(): void
    {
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

        // Form Builder is "draft until Save": reopening/reloading reverts uncommitted elements.
        app(\App\Services\FormBuilderDraftService::class)->syncOnOpen((int) $this->record->id);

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

        // Create form always starts with Form Builder disabled / empty meta.
        $data['form_id'] = 0;
        $data['form_title'] = '';
        $data['form_email_tag'] = '';
        $data['form_is_enable'] = false;
        $data['form_active'] = false;
        $data['enable_form_analytics'] = false;

        return $data;
    }

    public function getView(): string
    {
        return 'filament.portal.profiles.legacy-profile-page';
    }

    protected function canDownloadQr(): bool
    {
        return $this->canDownload();
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->profileQrHeaderActions(),
            Action::make('backToList')
                ->label('Return to list')
                ->url(ProfileResource::getUrl('index', panel: 'portal'))
                ->color('gray'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['update_or_not'] = true;

        return $data;
    }

    protected function afterSave(): void
    {
        app(ProfileDraftSlotService::class)->finalize($this->record);

        // finalize() closes the slot, which ends the open-draft exception in
        // ProfileResource::getRecordRouteBindingEloquentQuery() — without this the sub-user
        // who just created the profile would lose sight of it. No-op for primary users.
        $this->currentClientUser()?->grantProfileVisibility((int) $this->record->id);

        $this->syncProfileAssets();
        $this->syncFormBuilderSidebarSettings();

        // Commit the current Form Builder elements as the new baseline (they now persist).
        app(\App\Services\FormBuilderDraftService::class)->commit((int) $this->record->id);

        // Free the create-session draft so "Add a New Code" claims a fresh slot.
        $clientId = (int) ($this->record->client_id ?? 0);
        $typeSlag = $this->record->equipmentType?->slag
            ?? request()->query('type');

        if ($clientId > 0 && filled($typeSlag)) {
            session()->forget('portal_create_draft_'.$clientId.'_'.$typeSlag);
        }

        if ($this->record?->exists) {
            session()->forget('scan_unlock_'.$this->record->id);
            \App\Support\PortalProfilePreview::clearDraft((int) $this->record->id);
            $this->refreshPhonePreview();
        }

        // What the form holds now is the saved state: SAVE goes back to disabled.
        $this->markProfileStateSaved();
    }

    protected function getRedirectUrl(): ?string
    {
        // After first save, open the edit URL (legacy code/index → edit flow).
        return ProfileResource::getUrl('edit', ['record' => $this->record], panel: 'portal');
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

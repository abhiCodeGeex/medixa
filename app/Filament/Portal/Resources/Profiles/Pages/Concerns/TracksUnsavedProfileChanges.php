<?php

namespace App\Filament\Portal\Resources\Profiles\Pages\Concerns;

use App\Services\FormBuilderDraftService;
use Livewire\Attributes\Locked;

/**
 * Tells the editor's SAVE button, on every request, whether anything SAVE would persist
 * differs from what was last saved.
 *
 * The button used to guess from DOM `input`/`change` events in the left column, which
 * missed everything else SAVE saves: the Form Builder switches and settings, the questions
 * edited inside the Form Builder iframe (drafts that are REVERTED on the next open unless
 * SAVE is pressed), the web link / contact windows, delete buttons, "Use an existing form"
 * and dragging sections. The server knows all of that, so it is the authority here: it
 * fingerprints the form state, the Form Builder recipients and the question set, compares
 * the fingerprint with the one taken at the last save (or on opening), and hands the answer
 * back with every response - full render, partial render or island alike.
 */
trait TracksUnsavedProfileChanges
{
    /** Fingerprint of the last saved state; '' until the first request has taken it. */
    #[Locked]
    public string $savedStateHash = '';

    /** Set by a successful save: re-take the fingerprint at the end of that request. */
    #[Locked]
    public bool $rebaselineStateHash = false;

    /**
     * The answer, as component state: written at the end of every request, so it travels in
     * the snapshot of every response - full render, partial render or island - and the page
     * reads it as $wire.profileIsDirty. (An event dispatched this late is dropped.)
     */
    #[Locked]
    public bool $profileIsDirty = false;

    public function dehydrateTracksUnsavedProfileChanges(): void
    {
        $current = $this->profileStateHash();

        if ($this->savedStateHash === '' || $this->rebaselineStateHash) {
            $this->savedStateHash = $current;
            $this->rebaselineStateHash = false;
        }

        $this->profileIsDirty = $current !== $this->savedStateHash;
    }

    /** Call from afterSave(): whatever the form now holds is the saved state. */
    protected function markProfileStateSaved(): void
    {
        $this->rebaselineStateHash = true;
    }

    public function profileHasUnsavedChanges(): bool
    {
        return $this->savedStateHash !== '' && $this->profileStateHash() !== $this->savedStateHash;
    }

    protected function profileStateHash(): string
    {
        $record = method_exists($this, 'getRecord') ? $this->getRecord() : null;
        $profileId = (int) ($record?->getKey() ?? 0);

        $questions = $profileId > 0
            ? app(FormBuilderDraftService::class)->snapshot($profileId)
            : ['questions' => [], 'options' => []];

        // Row order from the database is not guaranteed; sort so equal sets hash equally.
        foreach (['questions' => 'question_id', 'options' => 'question_option_id'] as $set => $key) {
            usort($questions[$set], fn (array $a, array $b): int => [(int) ($a[$key] ?? 0), json_encode($a)] <=> [(int) ($b[$key] ?? 0), json_encode($b)]);
        }

        $state = [
            'data' => $this->data ?? [],
            'recipients' => property_exists($this, 'formRecipients') ? array_values($this->formRecipients) : [],
            'questions' => $questions,
        ];

        $json = json_encode($state, JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        // json_encode only fails outright on resources; fall back to a structural dump so a
        // change can never collapse into "no change".
        return md5($json !== false ? $json : var_export($state, true));
    }
}

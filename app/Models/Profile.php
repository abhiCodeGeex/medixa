<?php

namespace App\Models;

use App\Casts\LegacyZeroOne;
use App\Enums\ProfileCodeType;
use App\Models\Concerns\FillsLegacyNotNullDefaults;
use App\Services\AnalyticsApiService;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

#[Fillable([
    'client_id', 'user_id', 'type_id', 'name', 'position', 'code_profile_name', 'identification',
    'serial_no', 'address', 'description', 'notes', 'name_company', 'telephone',
    'mobile', 'email', 'name2', 'description2',
    'gps_coordinates', 'shorturl', 'url', 'protect', 'password', 'code_type', 'color_code', 'show_header',
    'show_name', 'show_description', 'show_address', 'show_telephone', 'show_mobile', 'show_email', 'show_url',
    'buttonbackcolor', 'buttonfontcolor', 'enable_data_collection', 'set_up_compulsory',
    'data_collection_mobile', 'data_collection_email', 'data_collection_name',
    'data_collection_surname', 'data_collection_content', 'data_collection_btn_text',
    'data_collection_btn_color', 'display_share_link', 'application', 'activate_bridge_graphic',
    'deleted', 'update_or_not', 'code_purchase_id', 'form_id', 'form_title',
    'form_active', 'form_is_enable', 'form_submission_format', 'form_email_tag',
    'pop_up_formbuilder', 'free_code', 'is_reseller_code', 'enable_form_analytics',
    'expired_at', 'activation_start_date', 'activation_end_date',
    'voc_first_name', 'voc_last_name', 'voc_address', 'voc_town', 'voc_state', 'voc_phone', 'voc_dob',
    'voc_known_allergies', 'voc_blood_type', 'voc_next_of_kin', 'voc_contact_phone',
    'voc_employer', 'voc_emp_address', 'voc_emp_town', 'voc_emp_state', 'voc_emp_phone',
    'voc_email_text', 'voc_email_url', 'voc_email_sign_line1', 'voc_email_sign_line2',
    'voc_title_bar_enable', 'voc_title_bar_text', 'voc_title_bar_colour', 'tiles_order',
])]
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use FillsLegacyNotNullDefaults;

    use HasFactory;

    protected static function booted(): void
    {
        // Live dump uses zero-dates; Carbon date casts reject them.
        static::creating(function (Profile $profile): void {
            // NOT NULL date columns + NO_ZERO_DATE sql_mode: store a sentinel blank date.
            foreach (['activation_start_date', 'activation_end_date', 'voc_dob'] as $column) {
                $raw = $profile->getAttributes()[$column] ?? null;

                if ($raw === null || $raw === '' || $raw === '0000-00-00') {
                    $profile->attributes[$column] = '1970-01-01';
                }
            }
        });

        // A URL profile has no Code Profile Name field - its title is "Application" (name). The
        // dashboard sorts on code_profile_name, so copy the title across or URL profiles sort as
        // blanks.
        static::saving(function (Profile $profile): void {
            if (! $profile->isDirty(['name', 'type_id']) && filled(trim((string) $profile->code_profile_name))) {
                return;
            }

            $slug = EquipmentType::query()->whereKey($profile->type_id)->value('slag');

            if ($slug === 'code') {
                $profile->code_profile_name = trim((string) $profile->name);
            }
        });

        static::retrieved(function (Profile $profile): void {
            foreach (['activation_start_date', 'activation_end_date', 'voc_dob'] as $column) {
                $raw = $profile->getAttributes()[$column] ?? null;

                if (in_array((string) $raw, ['0000-00-00', '1970-01-01'], true)) {
                    $profile->attributes[$column] = null;
                }
            }
        });

        static::saving(function (Profile $profile): void {
            foreach (['activation_start_date', 'activation_end_date', 'voc_dob'] as $column) {
                if (! array_key_exists($column, $profile->getAttributes())) {
                    continue;
                }

                $raw = $profile->getAttributes()[$column];

                if ($raw === null || $raw === '') {
                    $profile->attributes[$column] = '1970-01-01';
                }
            }

            // Live DB: password is NOT NULL with no default. Filament sends null when blank.
            if (array_key_exists('password', $profile->getAttributes())) {
                if ($profile->attributes['password'] === null) {
                    if ($profile->exists) {
                        unset($profile->attributes['password']);
                    } else {
                        $profile->attributes['password'] = '';
                    }
                }
            }

            if (! $profile->protect && array_key_exists('password', $profile->getAttributes())) {
                $profile->attributes['password'] = '';
            }

            // Filament may send null for optional legacy NOT NULL text/int columns.
            foreach (static::legacyNotNullDefaults() as $column => $default) {
                if ($column === 'password') {
                    continue;
                }

                if (
                    array_key_exists($column, $profile->getAttributes())
                    && $profile->attributes[$column] === null
                ) {
                    $profile->attributes[$column] = $default;
                }
            }
        });

        // Legacy parity: archiving a profile (deleted -> true) clears its Galatech
        // analytics item (legacy delete calls item/clearItem?key=analytic_key). Fire
        // only on the false->true transition; never on restore/other updates. A remote
        // failure must not break the archive action.
        static::updated(function (Profile $profile): void {
            if (! $profile->wasChanged('deleted') || ! $profile->deleted) {
                return;
            }

            $key = (string) $profile->analytic_key;

            if ($key === '') {
                return;
            }

            try {
                app(AnalyticsApiService::class)->clearItem($key);
            } catch (\Throwable $exception) {
                Log::warning('Failed to clear analytics on archive', [
                    'profile_id' => $profile->getKey(),
                    'message' => $exception->getMessage(),
                ]);
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected static function legacyNotNullDefaults(): array
    {
        return [
            'code_purchase_id' => 0,
            'form_title' => '',
            'code_profile_name' => '',
            'name' => '',
            'position' => '',
            'identification' => '',
            'serial_no' => '',
            'description' => '',
            'name2' => '',
            'description2' => '',
            'notes' => '',
            'name_company' => '',
            'telephone' => '',
            'address' => '',
            'gps_coordinates' => '',
            'password' => '',
            'show_header' => 0,
            'shorturl' => '',
            'analytic_key' => '',
            'buttonbackcolor' => '',
            'buttonfontcolor' => '',
            'data_collection_mobile' => 0,
            'data_collection_email' => 0,
            'data_collection_name' => '',
            'data_collection_surname' => '',
            'data_collection_content' => '',
            'data_collection_btn_text' => '',
            'data_collection_btn_color' => '',
            'link_button' => 0,
            'link_button_text' => '',
            'link_button_url' => '',
            'link_button_color' => '',
            'url' => '',
            'reseller_client_id' => 0,
            'mobile' => '',
            'email' => '',
            'voc_first_name' => '',
            'voc_last_name' => '',
            'voc_address' => '',
            'voc_town' => '',
            'voc_state' => '',
            'voc_phone' => '',
            'voc_known_allergies' => '',
            'voc_blood_type' => '',
            'voc_next_of_kin' => '',
            'voc_contact_phone' => '',
            'voc_employer' => '',
            'voc_emp_address' => '',
            'voc_emp_town' => '',
            'voc_emp_state' => '',
            'voc_emp_phone' => '',
            'voc_email_text' => '',
            'voc_email_url' => '',
            'voc_email_sign_line1' => '',
            'voc_email_sign_line2' => '',
            'voc_title_bar_text' => '',
            'voc_title_bar_colour' => '',
            'tiles_order' => '',
            'color_code' => '',
        ];
    }

    protected function casts(): array
    {
        return [
            'protect' => LegacyZeroOne::class,
            'show_header' => LegacyZeroOne::class.':true',
            'show_name' => LegacyZeroOne::class.':true',
            'show_description' => LegacyZeroOne::class.':true',
            'show_address' => LegacyZeroOne::class.':true',
            'show_telephone' => LegacyZeroOne::class.':true',
            'show_mobile' => LegacyZeroOne::class.':true',
            'show_email' => LegacyZeroOne::class.':true',
            'show_url' => LegacyZeroOne::class.':true',
            'voc_title_bar_enable' => LegacyZeroOne::class.':true',
            'enable_data_collection' => LegacyZeroOne::class.':true',
            'set_up_compulsory' => LegacyZeroOne::class,
            'data_collection_name' => LegacyZeroOne::class,
            'data_collection_surname' => LegacyZeroOne::class,
            'data_collection_email' => LegacyZeroOne::class.':true',
            'data_collection_mobile' => LegacyZeroOne::class.':true',
            'display_share_link' => LegacyZeroOne::class,
            'activate_bridge_graphic' => LegacyZeroOne::class.':true',
            'link_button' => LegacyZeroOne::class.':true',
            // Live DB uses enum('0','1') — boolean cast sends int 0 which MySQL truncates.
            'deleted' => LegacyZeroOne::class,
            'update_or_not' => LegacyZeroOne::class,
            'form_active' => LegacyZeroOne::class,
            'form_is_enable' => LegacyZeroOne::class,
            'enable_form_analytics' => LegacyZeroOne::class,
            'pop_up_formbuilder' => LegacyZeroOne::class,
            'free_code' => LegacyZeroOne::class,
            'is_reseller_code' => LegacyZeroOne::class,
            'form_submission_format' => 'integer',
            'code_type' => ProfileCodeType::class,
            'expired_at' => 'datetime',
            'activation_start_date' => 'date',
            'activation_end_date' => 'date',
            'voc_dob' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class, 'user_id');
    }

    /**
     * The logo shown in the footer of this card, or null for the "Powered by Mavira Health" default.
     *
     * One logo per account: the account owner's (the role-5 user, set on My Account), on every
     * card the account has, whoever created the card. Legacy took it from the code's owner
     * instead (mobile.php:201), so cards made by a sub-user kept showing whatever old logo that
     * sub-user once had (profile 6754: HIA's new logo on 2,251 cards, an old one on the 10 made
     * by sub-user 145). Only an account with no owner row at all falls back to the card's owner.
     */
    public function footerLogoUrl(): ?string
    {
        $accountOwner = $this->client?->primaryUser;

        if ($accountOwner !== null) {
            return $accountOwner->footerLogoUrl();
        }

        return $this->owner?->footerLogoUrl();
    }

    public function equipmentType(): BelongsTo
    {
        return $this->belongsTo(EquipmentType::class, 'type_id');
    }

    public function codePurchase(): BelongsTo
    {
        return $this->belongsTo(CodePurchase::class, 'code_purchase_id');
    }

    /**
     * Company logos, the one in use first.
     *
     * Legacy never removed the previous row: each upload added one, and every read took the
     * newest row that was not an abandoned draft (classes/model/logo.php: is_temp = 0 ordered by
     * created_at DESC). The rebuild ordered by nothing and filtered nothing, so a migrated
     * profile stacked every logo it had ever had on the scanned card, the editor previewed the
     * oldest, and saving deleted the rest — quietly replacing the live logo with an old one.
     */
    public function logos(): HasMany
    {
        return $this->hasMany(Logo::class)
            ->where('is_temp', '0')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /** The second "extra" logo, same story as logos(). */
    public function logosExtra(): HasMany
    {
        return $this->hasMany(LogoExtra::class)
            ->where('is_temp', '0')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function pictures(): HasMany
    {
        return $this->hasMany(Picture::class);
    }

    public function picturesExtra(): HasMany
    {
        return $this->hasMany(PictureExtra::class);
    }

    /**
     * Legacy-stored VOCC card photos. New uploads land in `pictures`; these are the ones that
     * came across in the import and would otherwise never be displayed.
     */
    public function vocProfileImages(): HasMany
    {
        return $this->hasMany(VocProfileImage::class, 'profile_id')
            ->where('is_temp', '0')
            ->orderByDesc('voc_profile_image_id');
    }

    public function documents(): HasMany
    {
        // Legacy parity: documents display in their saved drag-order (sort_order),
        // falling back to insertion order for rows never reordered.
        return $this->hasMany(Document::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function videosPrimary(): HasMany
    {
        return $this->hasMany(Video::class)->where('is_extra', false);
    }

    public function videosExtra(): HasMany
    {
        return $this->hasMany(Video::class)->where('is_extra', true);
    }

    public function weblinks(): HasMany
    {
        return $this->hasMany(Weblink::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ProfileContact::class);
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class);
    }

    public function formQuestions(): HasMany
    {
        return $this->hasMany(FormBuilderQuestion::class)->orderBy('question_order');
    }

    public function formAnswers(): HasMany
    {
        return $this->hasMany(FormBuilderAnswer::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function vocDocuments(): HasMany
    {
        return $this->hasMany(VocDocument::class);
    }

    public function vocRecipients(): HasMany
    {
        return $this->hasMany(VocRecipient::class);
    }

    public function vocUsers(): HasMany
    {
        return $this->hasMany(VocUser::class);
    }

    public function qrImage(): HasOne
    {
        return $this->hasOne(QrImage::class, 'profile_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('deleted', false);
    }

    /**
     * Unused paid code slots (Code Balance / draft claim).
     * Live column is enum('0','1') — boolean false does not match.
     */
    public function scopeOpenSlot(Builder $query): Builder
    {
        return $query->where('update_or_not', '0');
    }

    /**
     * Activated / claimed profiles.
     */
    public function scopeClaimedSlot(Builder $query): Builder
    {
        return $query->where('update_or_not', '1');
    }

    /**
     * Codes that participate in expiry / renewal handling.
     *
     * Legacy (paging.php / profileexpiry.php): free codes are ignored for expiry &
     * renewal reminders UNLESS they have been flagged renewal_required. Equivalent to
     * (free_code = 0 OR (free_code = 1 AND renewal_required = 1)).
     */
    public function scopeExpiryManaged(Builder $query): Builder
    {
        return $query->where(function (Builder $inner): void {
            $inner->where('free_code', 0)
                ->orWhere('renewal_required', 1);
        });
    }

    /**
     * Filter by Master Code List row colour buckets (expired / expiring / active).
     * Mirrors expiryStatusClass() so legend clicks match painted rows.
     */
    public function scopeWhereExpiryStatus(Builder $query, string $status): Builder
    {
        $now = now();
        $within30 = now()->copy()->addDays(30);

        return match ($status) {
            'expired' => $query
                ->expiryManaged()
                ->whereNotNull('expired_at')
                ->where('expired_at', '<', $now),
            'expiring' => $query
                ->expiryManaged()
                ->whereNotNull('expired_at')
                ->where('expired_at', '>=', $now)
                ->where('expired_at', '<=', $within30),
            'active' => $query->where(function (Builder $q) use ($within30): void {
                $q->whereNull('expired_at')
                    ->orWhere(function (Builder $free): void {
                        // Free codes not flagged for renewal stay "Active" regardless of date.
                        $free->where('free_code', 1)
                            ->where(function (Builder $renewal): void {
                                $renewal->where('renewal_required', 0)
                                    ->orWhereNull('renewal_required');
                            });
                    })
                    ->orWhere('expired_at', '>', $within30);
            }),
            default => $query,
        };
    }

    public function scopeLegacyVisible(Builder $query): Builder
    {
        return $query->where('deleted', false)
            ->where(function (Builder $q): void {
                $q->whereBetween('type_id', [1, 8])
                    ->orWhere(function (Builder $inner): void {
                        $inner->whereHas('equipmentType', fn (Builder $t) => $t->where('slag', 'code'))
                            ->where('update_or_not', '1');
                    });
            });
    }

    /**
     * Human label for selects / tables. Many legacy profiles leave `name` empty.
     */
    public function displayLabel(): string
    {
        $candidates = [
            $this->name,
            $this->code_profile_name,
            $this->identification,
            $this->form_title,
            $this->getAttribute('name2'),
            $this->url,
            $this->shorturl,
            $this->getAttribute('application'),
        ];

        foreach ($candidates as $candidate) {
            $label = trim((string) $candidate);

            if ($label !== '') {
                return $label;
            }
        }

        return 'Profile #'.$this->getKey();
    }

    /**
     * @param  callable(Builder): void|null  $constrain
     * @return Collection<int|string, string>
     */
    public static function selectOptionsForClient(int $clientId, ?callable $constrain = null): Collection
    {
        $query = static::query()
            ->where('client_id', $clientId)
            ->active();

        if ($constrain) {
            $constrain($query);
        }

        return $query
            ->orderByRaw("COALESCE(NULLIF(TRIM(name), ''), NULLIF(TRIM(code_profile_name), ''), NULLIF(TRIM(identification), ''), NULLIF(TRIM(form_title), ''), CONCAT('Profile #', id))")
            ->get(['id', 'name', 'code_profile_name', 'identification', 'form_title', 'name2', 'url', 'shorturl'])
            ->mapWithKeys(fn (self $profile): array => [$profile->id => $profile->displayLabel()]);
    }

    public function isExpired(): bool
    {
        if ($this->expired_at === null) {
            return false;
        }

        if ((bool) $this->free_code) {
            $renewalRequired = (bool) ($this->getAttribute('renewal_required') ?? false);

            if (! $renewalRequired) {
                return false;
            }
        }

        return $this->expired_at->isPast();
    }

    /**
     * Legacy mastercode Select checkbox / renew eligibility:
     * free codes are ignored unless renewal_required=1.
     */
    public function isExpiryManaged(): bool
    {
        if (! (bool) $this->free_code) {
            return true;
        }

        return (bool) ($this->getAttribute('renewal_required') ?? false);
    }

    /**
     * Legacy paging.php: free + not renewal_required → "N/A"; otherwise show date.
     */
    public function expiryDateLabel(): string
    {
        if (! $this->isExpiryManaged()) {
            return 'N/A';
        }

        return $this->expired_at?->format('d/m/Y') ?? '—';
    }

    /**
     * Legacy mastercode row colour class (red / orange / green).
     */
    public function expiryStatusClass(): string
    {
        if ($this->expired_at === null) {
            return 'sl-row-active';
        }

        // Legacy: a free code only counts as active/ignored while it is NOT flagged
        // for renewal. A free code with renewal_required is coloured like any other.
        if ((bool) $this->free_code && ! (bool) ($this->getAttribute('renewal_required') ?? false)) {
            return 'sl-row-active';
        }

        if ($this->expired_at->isPast()) {
            return 'sl-row-expired';
        }

        if ($this->expired_at->lte(now()->addDays(30))) {
            return 'sl-row-expiring';
        }

        return 'sl-row-active';
    }

    public function typeSlug(): ?string
    {
        return $this->equipmentType?->slag;
    }

    /**
     * Whether this profile may use Form Builder (enable form, edit questions).
     *
     * Temporarily free for all profiles. To restore paid activation, revert to:
     *   (bool) $this->form_active || in_array($this->typeSlug(), ['survey', 'voc'], true)
     */
    public function formBuilderEntitled(): bool
    {
        return true;
    }

    /**
     * Legacy parity: exhibit/voc mobile pages render their content tiles in the
     * user-saved order (profiles.tiles_order). Returns the ordered list of tile ids,
     * falling back to the legacy default when unset/invalid.
     *
     * @return array<int, int>
     */
    public function mobileTileOrder(): array
    {
        $labels = self::mobileTileLabels($this->typeSlug());
        $default = array_keys($labels);

        $raw = trim((string) $this->getAttribute('tiles_order'));

        if ($raw === '') {
            return $default;
        }

        // Keep only ids known for this type, in the saved order.
        $ids = array_values(array_filter(
            array_map('intval', explode(',', $raw)),
            fn (int $n): bool => isset($labels[$n]),
        ));

        if ($ids === []) {
            return $default;
        }

        // A tile the saved order does not mention still has to be drawn somewhere - the
        // order was written before that tile existed (Form Builder joined the exhibit
        // list late). Legacy skipped such tiles outright; here they take their default
        // place at the end.
        foreach ($default as $id) {
            if (! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * The Form Builder's tile id in the drag order: 12 on exhibit (legacy exhibit/edit.php),
     * 8 on voc (legacy voc/edit.php). No other type has draggable sections.
     */
    public static function formBuilderTileId(?string $slug): ?int
    {
        return match ($slug) {
            'exhibit' => 12,
            'voc' => 8,
            default => null,
        };
    }

    /**
     * Legacy exhibit/voc edit.php: last in the order (the default) the Form Builder sits in
     * the right column beside the phone; anywhere else it is one of the draggable sections
     * in the left column, and the scanned page draws the form at that same spot. This is
     * the one rule both the editor and the mobile page follow.
     */
    public static function formBuilderTileInSections(?string $tilesOrder, int $tileId = 12): bool
    {
        $ids = array_values(array_filter(
            array_map('intval', explode(',', (string) $tilesOrder)),
            fn (int $n): bool => $n > 0,
        ));

        $position = array_search($tileId, $ids, true);

        return $position !== false && $position < count($ids) - 1;
    }

    /**
     * Legacy parity: the draggable content tiles for exhibit/voc mobile pages, in
     * their default display order. id => human label. Single source for both the
     * scan-page renderer (mobileTileOrder) and the editor "Display Order" control.
     *
     * @return array<int, string>
     */
    public static function mobileTileLabels(string $slug): array
    {
        return match ($slug) {
            // Exactly legacy's `div.sortables`, in legacy's default order
            // (exhibit/edit.php: 1,2,3,4,5,6,11,17,14,15,16,7,8,9,10,12). The settings
            // sections 7-10 are draggable in the editor but draw nothing on the scanned
            // page. The Form Builder is last on purpose: that keeps it in the right column
            // beside the phone until someone drags it in. The phone itself never moves.
            'exhibit' => [
                1 => 'Logo', 2 => 'Videos', 3 => 'Words', 4 => 'Pictures',
                5 => 'Documents', 6 => 'Web Links', 11 => 'Share',
                17 => 'Logo #2', 14 => 'Videos #2', 15 => 'Words #2', 16 => 'Pictures #2',
                7 => 'Data Collection', 8 => 'Set Code Type', 9 => 'Header',
                10 => 'User Access Security',
                12 => 'Form Builder',
            ],
            // voc/edit.php: 1..7 then the Form Builder as 8.
            'voc' => [
                1 => 'Logo', 2 => 'Title Bar', 3 => 'Profile Picture',
                4 => 'Profile Information', 5 => 'Documents',
                6 => 'Set Code Type', 7 => 'User Access Security',
                8 => 'Form Builder',
            ],
            default => [],
        };
    }

    /**
     * Build the reorderable editor items for tiles_order: seeded from a saved order
     * (comma-separated ids), pruned to the type's known tiles, with any missing tiles
     * appended in default order. Empty for types without draggable tiles.
     *
     * @return list<array{id: int, label: string}>
     */
    public static function tileOrderFormItems(?string $slug, ?string $savedOrder): array
    {
        $labels = self::mobileTileLabels((string) $slug);

        if ($labels === []) {
            return [];
        }

        $order = array_values(array_filter(
            array_map('intval', explode(',', (string) $savedOrder)),
            fn (int $n): bool => isset($labels[$n]),
        ));

        foreach (array_keys($labels) as $id) {
            if (! in_array($id, $order, true)) {
                $order[] = $id;
            }
        }

        return array_map(fn (int $id): array => ['id' => $id, 'label' => $labels[$id]], $order);
    }

    /**
     * Map editor "Display Order" repeater state back to the tiles_order string.
     * Returns null when there is nothing orderable (so callers don't overwrite).
     */
    public static function tileOrderToString(mixed $items): ?string
    {
        if (! is_array($items)) {
            return null;
        }

        $ids = array_values(array_filter(
            array_map(fn ($row): int => (int) (is_array($row) ? ($row['id'] ?? 0) : 0), $items),
            fn (int $n): bool => $n > 0,
        ));

        return $ids !== [] ? implode(',', $ids) : null;
    }

    /**
     * Legacy mobile/index.php: the public page blanks its content when scanned outside the
     * activation window. The window is only enforced when BOTH dates are set; a single date
     * (or none) leaves the code always active.
     */
    public function isWithinActivationWindow(): bool
    {
        $start = $this->activation_start_date;
        $end = $this->activation_end_date;

        if ($start === null || $end === null) {
            return true;
        }

        $today = now()->startOfDay();

        return $today->betweenIncluded($start->copy()->startOfDay(), $end->copy()->startOfDay());
    }
}

<?php

namespace App\Services;

use App\Models\Profile;
use App\Support\PublicMediaPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deleting a code in the portal does not delete anything the client paid for.
 *
 * Legacy Model_Profiles::deleteprofile() never removed the profiles row: it emptied every
 * child table, unlinked the files, and wrote the row back to a blank unused code
 * (update_or_not = '0', type_id = 0, code_purchase_id = 0 ...) with its expiry untouched.
 * That is what put the code straight back on Code Balance, ready to be activated as a
 * new profile. The rebuild had been flagging the row `deleted` instead, which hid it from
 * both lists - the client lost a code they still had months of subscription on.
 */
class CodeReleaseService
{
    /**
     * Child tables legacy emptied, keyed by the column that points at the profile.
     * Guarded by Schema::hasTable because live imports do not all carry every table.
     *
     * @var array<string, string>
     */
    private const CHILD_TABLES = [
        'logo' => 'profile_id',
        'logo_extra' => 'profile_id',
        'orders' => 'profile_id',
        'picture' => 'profile_id',
        'picture_extra' => 'profile_id',
        'qrimage' => 'profile_id',
        'documents' => 'profile_id',
        'video' => 'profile_id',
        'contacts' => 'id_profile',
        'weblink' => 'profile_id',
        'profile_contact' => 'profile_id',
        'voc_documents' => 'profile_id',
        'voc_profile_image' => 'profile_id',
        'voc_recipients' => 'profile_id',
        'voc_users' => 'profile_id',
    ];

    /**
     * Files legacy unlinked before dropping the rows: table => filename column.
     *
     * @var array<string, string>
     */
    private const FILE_COLUMNS = [
        'logo' => 'logo_name',
        'logo_extra' => 'logo_name',
        'qrimage' => 'qrimg_name',
        'documents' => 'doc_name',
        'picture' => 'picture_name',
        'picture_extra' => 'picture_name',
        'voc_documents' => 'file_name',
        'voc_profile_image' => 'image_name',
    ];

    public function __construct(private readonly AnalyticsApiService $analytics) {}

    /**
     * Put a code back on the client's balance - as a NEW code number. Returns the replacement.
     *
     * The deleted profile's number is retired for good: emptied, marked deleted, never claimed
     * again. Its URL is what every sticker and TinyURL for it already encodes, so once
     * retired, scanning any of them shows "no longer active" (MobileProfileController::show)
     * instead of whatever profile would next have been set up on the same number - a client's
     * customer had shared a deleted profile's QR and people landed on someone else's form.
     * The client loses nothing: a replacement unused code with the same expiry, purchase and
     * free/renewal flags takes its place on Code Balance.
     */
    public function release(Profile $profile): Profile
    {
        $profileId = (int) $profile->id;

        // Legacy called item/clearItem before touching the database. A remote failure must
        // not keep a client from deleting their own code.
        $key = (string) ($profile->analytic_key ?? '');

        if ($key !== '') {
            try {
                $this->analytics->clearItem($key);
            } catch (\Throwable $exception) {
                Log::warning('Failed to clear analytics while releasing a code', [
                    'profile_id' => $profileId,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return DB::transaction(function () use ($profile, $profileId): Profile {
            $this->deleteFiles($profileId);

            foreach (self::CHILD_TABLES as $table => $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $profileId)->delete();
                }
            }

            $fill = [];

            foreach ($this->blankCode() as $column => $value) {
                if (Schema::hasColumn('profiles', $column)) {
                    $fill[$column] = $value;
                }
            }

            // Legacy marks "no template chosen yet" with type_id = 0. The live schema has no
            // foreign keys (the RDS user cannot create them), so that is what it gets. A
            // schema that does constrain the column would refuse 0, and there the old type
            // simply stays: nothing reads the type of an unused code, and claiming the slot
            // for a new profile assigns the chosen type over it anyway.
            if ($this->typeIsConstrained()) {
                unset($fill['type_id']);
            }

            $profile->forceFill($fill)->save();

            // The replacement: a copy of the now-blank row (so every NOT NULL legacy column is
            // filled exactly as the live schema expects), with a new id. It keeps the client,
            // owner, expiry and free/renewal flags; it is an unused code like any other.
            $replacement = $profile->replicate();
            $replacement->forceFill([
                'update_or_not' => false,
                'deleted' => false,
            ]);
            $replacement->save();

            // Retire the old number. Marked deleted it is out of every list and can never be
            // claimed again; the scan page answers its URL with the "no longer active" page.
            $profile->forceFill(['deleted' => true])->save();

            return $replacement->fresh() ?? $replacement;
        });
    }

    /**
     * The legacy reset, column for column, through the model casts so the enum('0','1')
     * columns get strings and not integer indexes. expired_at, free_code, renewal_required
     * and the client/user ownership are deliberately left alone - the code is still theirs.
     *
     * @return array<string, mixed>
     */
    private function blankCode(): array
    {
        return [
            'code_purchase_id' => 0,
            'type_id' => 0,
            'name' => '',
            'name2' => '',
            'code_profile_name' => '',
            'tiles_order' => '',
            'position' => '',
            'identification' => '',
            'serial_no' => '',
            'description' => '',
            'description2' => '',
            'notes' => '',
            'name_company' => '',
            'telephone' => '',
            'address' => '',
            'gps_coordinates' => '',
            'protect' => false,
            'password' => '',
            'show_header' => false,
            'update_or_not' => false,
            'shorturl' => '',
            'code_type' => '0',
            'analytic_key' => '',
            'buttonbackcolor' => '',
            'buttonfontcolor' => '',
            'enable_data_collection' => false,
            'set_up_compulsory' => false,
            'data_collection_mobile' => false,
            'data_collection_email' => false,
            'data_collection_name' => false,
            'data_collection_surname' => false,
            'data_collection_content' => '',
            'data_collection_btn_text' => '',
            'data_collection_btn_color' => '',
            'link_button' => false,
            'link_button_text' => '',
            'link_button_url' => '',
            'link_button_color' => '',
            'url' => '',
            'display_share_link' => false,
            'mobile' => '',
            'email' => '',
            'form_id' => 0,
            'form_title' => '',
            'form_active' => false,
            'form_is_enable' => false,
            'enable_form_analytics' => false,
            'activation_start_date' => null,
            'activation_end_date' => null,
            'voc_email_url' => '',
            'voc_email_text' => '',
            'voc_email_sign_line1' => '',
            'voc_email_sign1_bold' => false,
            'voc_email_sign1_italic' => false,
            'voc_email_sign1_underline' => false,
            'voc_email_sign_line2' => '',
            'voc_email_sign2_bold' => false,
            'voc_email_sign2_italic' => false,
            'voc_email_sign2_underline' => false,
            'voc_title_bar_enable' => true,
            'voc_title_bar_text' => '',
            'voc_title_bar_colour' => '',
            'voc_first_name' => '',
            'voc_last_name' => '',
            'voc_address' => '',
            'voc_town' => '',
            'voc_state' => '',
            'voc_phone' => '',
            'voc_dob' => null,
            'voc_known_allergies' => '',
            'voc_blood_type' => '',
            'voc_next_of_kin' => '',
            'voc_contact_phone' => '',
            'voc_employer' => '',
            'voc_emp_address' => '',
            'voc_emp_town' => '',
            'voc_emp_state' => '',
            'voc_emp_phone' => '',
            'form_submission_format' => 0,
        ];
    }

    private function typeIsConstrained(): bool
    {
        try {
            foreach (Schema::getForeignKeys('profiles') as $foreignKey) {
                if (in_array('type_id', $foreignKey['columns'] ?? [], true)) {
                    return true;
                }
            }
        } catch (\Throwable) {
            // A driver that cannot list its keys gets legacy's behaviour.
        }

        return false;
    }

    /**
     * Uploads live on the `public` disk. The legacy media tree under public/images is a
     * frozen restore and is never written to, so a name that only resolves there is left.
     */
    private function deleteFiles(int $profileId): void
    {
        $disk = Storage::disk('public');

        foreach (self::FILE_COLUMNS as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $names = DB::table($table)->where('profile_id', $profileId)->pluck($column);

            foreach ($names as $name) {
                $path = PublicMediaPath::normalize((string) $name);

                if ($path === '' || str_contains($path, '..')) {
                    continue;
                }

                try {
                    if ($disk->exists($path)) {
                        $disk->delete($path);
                    }
                } catch (\Throwable $exception) {
                    Log::warning('Could not remove a file while releasing a code', [
                        'profile_id' => $profileId,
                        'path' => $path,
                        'message' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }
}

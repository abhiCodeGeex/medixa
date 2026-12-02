<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "Bracelet" ID type was removed: the requirement only has an ID card or an NFC wristband,
 * and a bracelet worked exactly like an NFC wristband. Existing bracelets become NFC wristbands.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('medixa_participants')->where('id_type', 'bracelet')->update(['id_type' => 'nfc']);
    }

    public function down(): void
    {
        // Not reversible: we can't tell which NFC wristbands used to be labelled "bracelet".
    }
};

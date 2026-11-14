<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Models\VocDocument;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Saving a VOCC document without an expiry date failed on live with
 * "Column 'expiry_date' cannot be null": the expiry date is optional in the forms, but the live
 * table (imported from legacy) is `expiry_date date NOT NULL`, and legacy stored "no expiry" as
 * the zero date. The app's own migration made the column nullable, so the suite never saw it;
 * these tests rebuild the table the way live has it.
 */
class VocDocumentNoExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::drop('voc_documents');
        Schema::create('voc_documents', function (Blueprint $table) {
            $table->unsignedBigInteger('voc_document_id')->primary();
            $table->unsignedBigInteger('profile_id');
            $table->string('name');
            $table->date('expiry_date');            // NOT NULL, as on live
            $table->string('file_name');
        });

        $vocType = EquipmentType::query()->firstOrCreate(['slag' => 'voc'], ['name' => 'VOCC']);

        $this->profile = Profile::factory()->create([
            'client_id' => Client::factory()->create()->id,
            'type_id' => $vocType->id,
            'deleted' => false,
        ]);
    }

    protected function make(mixed $expiry, int $id = 1): VocDocument
    {
        return VocDocument::query()->create([
            'voc_document_id' => $id,
            'profile_id' => $this->profile->id,
            'name' => 'White Card',
            'expiry_date' => $expiry,
            'file_name' => 'profiles/voc-documents/ticket.pdf',
        ]);
    }

    protected function rawExpiry(int $id): ?string
    {
        return DB::table('voc_documents')->where('voc_document_id', $id)->value('expiry_date');
    }

    #[Test]
    public function a_document_without_an_expiry_date_saves_as_the_legacy_zero_date(): void
    {
        foreach ([null, '', '   '] as $i => $blank) {
            $doc = $this->make($blank, $i + 1);

            $this->assertSame(VocDocument::NO_EXPIRY, $this->rawExpiry($i + 1));
            $this->assertNull($doc->fresh()->expiry_date, 'no expiry must still read as no date');
        }
    }

    #[Test]
    public function clearing_the_expiry_date_on_an_existing_document_saves(): void
    {
        $doc = $this->make('2027-03-01');
        $this->assertSame('2027-03-01', $this->rawExpiry(1));

        $doc->update(['expiry_date' => null]);

        $this->assertSame(VocDocument::NO_EXPIRY, $this->rawExpiry(1));
        $this->assertNull($doc->fresh()->expiry_date);
    }

    #[Test]
    public function a_real_expiry_date_is_stored_as_a_plain_date(): void
    {
        $this->make('2027-03-01', 1);
        $this->make(now()->setDate(2028, 1, 15)->setTime(9, 30), 2);

        $this->assertSame('2027-03-01', $this->rawExpiry(1));
        $this->assertSame('2028-01-15', $this->rawExpiry(2));
        $this->assertSame('2027-03-01', VocDocument::find(1)->expiry_date->toDateString());
    }
}

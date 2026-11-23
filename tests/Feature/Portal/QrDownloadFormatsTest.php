<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Profile;
use App\Services\ProfileQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;

/**
 * QR "Download As" (profile editor sidebar): customers could not get TIFF or EPS - the formats
 * printers ask for - because the server had no ImageMagick, which legacy used for both. The
 * image now ships the `magick` CLI. Every format has to come out as a real file of its type.
 *
 * TIFF/EPS are skipped where ImageMagick is not installed (an old local image); on the server
 * image they run.
 */
class QrDownloadFormatsTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        // Not faked: the service writes the PNG straight to storage/app/public (as in
        // ProfileQrServiceTest) and reads it back through the public disk.
        $client = Client::factory()->create(['url' => 'qr-formats']);
        $this->profile = Profile::factory()->create([
            'client_id' => $client->id,
            'deleted' => 0,
            'expired_at' => now()->addYear(),
        ]);
    }

    protected function tearDown(): void
    {
        $path = $this->profile->fresh()?->qrImage?->diskPath();

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        parent::tearDown();
    }

    private function download(string $format): string
    {
        $response = app(ProfileQrService::class)->downloadAs($this->profile->fresh(), $format);

        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }

    #[Test]
    public function pdf_png_and_jpg_are_real_files(): void
    {
        $this->assertStringStartsWith('%PDF', $this->download('pdf'));
        $this->assertStringStartsWith("\x89PNG", $this->download('png'));
        $this->assertStringStartsWith("\xFF\xD8\xFF", $this->download('jpg'));
    }

    #[Test]
    public function tiff_and_eps_are_real_files_when_imagemagick_is_installed(): void
    {
        $finder = new ExecutableFinder;

        if ($finder->find('magick') === null && $finder->find('convert') === null && ! extension_loaded('imagick')) {
            $this->markTestSkipped('ImageMagick is not installed in this environment.');
        }

        $tiff = $this->download('tiff');
        $this->assertContains(substr($tiff, 0, 4), ["II*\0", "MM\0*"], 'not a TIFF file');
        $this->assertGreaterThan(1000, strlen($tiff));

        $eps = $this->download('eps');
        $this->assertStringStartsWith('%!PS-Adobe', $eps, 'not an EPS file');
        $this->assertStringContainsString('EPSF', strtok($eps, "\n"));
        $this->assertStringContainsString('%%BoundingBox', $eps);
    }

    #[Test]
    public function the_download_is_named_after_the_code(): void
    {
        $response = app(ProfileQrService::class)->downloadAs($this->profile->fresh(), 'jpg');

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertStringContainsString('code_'.$this->profile->id.'.jpg', (string) $response->headers->get('Content-Disposition'));
    }
}

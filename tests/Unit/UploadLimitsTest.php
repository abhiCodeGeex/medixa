<?php

namespace Tests\Unit;

use App\Http\Controllers\MobileProfileController;
use PHPUnit\Framework\TestCase;

/**
 * The visitor upload limit lives in four places that have to agree: PHP (per file and per
 * request), nginx (per request), the app's own per-file check and the form's browser-side
 * total. When they drifted, PHP silently threw away anything over its limit and the visitor
 * only saw "exceeds your upload_max_filesize ini directive".
 */
class UploadLimitsTest extends TestCase
{
    private function root(string $path): string
    {
        return dirname(__DIR__, 2).'/'.$path;
    }

    private function iniBytes(string $key): int
    {
        $ini = (string) file_get_contents($this->root('docker/php/conf.d/zz-performance.ini'));
        $this->assertMatchesRegularExpression('/^'.$key.'=\d+M$/m', $ini, $key.' must be set in zz-performance.ini');
        preg_match('/^'.$key.'=(\d+)M$/m', $ini, $m);

        return (int) $m[1] * 1024 * 1024;
    }

    public function test_a_single_file_may_be_50mb(): void
    {
        $this->assertSame(50 * 1024 * 1024, $this->iniBytes('upload_max_filesize'));
        $this->assertSame($this->iniBytes('upload_max_filesize'), MobileProfileController::MAX_UPLOAD_BYTES);
    }

    public function test_one_submission_can_carry_several_large_files(): void
    {
        $perFile = $this->iniBytes('upload_max_filesize');
        $perRequest = $this->iniBytes('post_max_size');

        $this->assertGreaterThanOrEqual(3 * $perFile, $perRequest, 'post_max_size must fit several full-size files');

        $nginx = (string) file_get_contents($this->root('docker/nginx/default.conf'));
        preg_match('/client_max_body_size\s+(\d+)M;/', $nginx, $m);
        $this->assertNotEmpty($m, 'nginx client_max_body_size must be set');
        $this->assertGreaterThanOrEqual($perRequest, (int) $m[1] * 1024 * 1024, 'nginx must accept a full PHP request');
    }

    public function test_the_browser_stops_a_submission_before_php_would_drop_it(): void
    {
        $blade = (string) file_get_contents($this->root('resources/views/scan/partials/form-builder.blade.php'));
        preg_match('/if \(totalBytes > (\d+) \* 1024 \* 1024\)/', $blade, $m);

        $this->assertNotEmpty($m, 'the form must check the total attachment size before sending');
        $this->assertLessThan($this->iniBytes('post_max_size'), (int) $m[1] * 1024 * 1024);
        $this->assertGreaterThanOrEqual($this->iniBytes('upload_max_filesize'), (int) $m[1] * 1024 * 1024);
    }
}

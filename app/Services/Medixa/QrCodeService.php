<?php

namespace App\Services\Medixa;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** SVG QR codes for participant scan URLs (no ImageMagick / GD needed). */
class QrCodeService
{
    public function svg(string $url, int $size = 240): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'drawLightModules' => false,
        ]);

        $svg = (string) (new QRCode($options))->render($url);

        // Fixed display size on the root element (it already carries a viewBox).
        return preg_replace_callback('/<svg\b[^>]*>/', function (array $m) use ($size): string {
            $tag = preg_replace('/\s(width|height)="[^"]*"/', '', $m[0]) ?? $m[0];

            return preg_replace('/^<svg\b/', '<svg width="'.$size.'" height="'.$size.'"', $tag) ?? $tag;
        }, $svg, 1) ?? $svg;
    }
}

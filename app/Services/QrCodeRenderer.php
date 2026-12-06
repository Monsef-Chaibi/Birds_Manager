<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

class QrCodeRenderer
{
    public function png(string $url, int $size = 600): ResultInterface
    {
        return $this->build($url, new PngWriter, $size);
    }

    public function svg(string $url, int $size = 600): ResultInterface
    {
        return $this->build($url, new SvgWriter, $size);
    }

    private function build(string $url, PngWriter|SvgWriter $writer, int $size): ResultInterface
    {
        return new Builder(
            writer: $writer,
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: 20,
        )->build();
    }

    public function pngWithLabel(string $url, array $details, int $size = 600): string
    {
        $qr = $this->png($url, $size);
        $qrImage = imagecreatefromstring($qr->getString());

        if (! $qrImage) {
            throw new \RuntimeException('Could not create QR image.');
        }

        $font = public_path('fonts/PlaypenSans-VariableFont_wght.ttf');

        if (! file_exists($font)) {
            throw new \RuntimeException('QR label font not found.');
        }

        $width = $size + 60;
        $birdNames = $details['birds'] ?? [];
        $hasBirds = is_array($birdNames) && $birdNames !== [];
        $footer = 75 + (! empty($details['ring']) ? 25 : 0) + ($hasBirds ? 35 : 0);
        $height = $size + 60 + $footer;

        $canvas = imagecreatetruecolor($width, $height);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $green = imagecolorallocate($canvas, 27, 94, 32);
        $gray = imagecolorallocate($canvas, 75, 99, 80);

        imagefill($canvas, 0, 0, $white);

        $drawText = function ($text, $fontSize, $y, $color) use ($canvas, $font, $width) {
            $text = (string) $text;

            $box = imagettfbbox($fontSize, 0, $font, $text);
            $textWidth = abs($box[2] - $box[0]);
            $x = max(0, (int) (($width - $textWidth) / 2));

            imagettftext($canvas, $fontSize, 0, $x, $y, $color, $font, $text);
        };

        $drawText($details['siteName'], 25, 42, $green);

        imagecopy($canvas, $qrImage, 30, 60, 0, 0, $size, $size);

        $drawText($details['name'], 23, $size + 95, $green);

        if (! empty($details['ring'])) {
            $drawText('Ring: '.$details['ring'], 17, $size + 130, $gray);
        }

        if ($hasBirds) {
            $y = $size + (! empty($details['ring']) ? 165 : 130);
            $drawText(implode(' · ', $birdNames), 15, $y, $gray);
        }

        ob_start();
        imagepng($canvas);
        $result = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($qrImage);

        return $result;
    }

    public function svgWithLabel(string $url, array $details, int $size = 600): string
    {
        $birdNames = $details['birds'] ?? [];
        $hasBirds = is_array($birdNames) && $birdNames !== [];
        $hasRing = ! empty($details['ring']);
        $footer = 75 + ($hasRing ? 25 : 0) + ($hasBirds ? 35 : 0);
        $width = $size + 60;
        $height = $size + 60 + $footer;
        $namespace = 'http://www.w3.org/2000/svg';

        $qrDocument = new \DOMDocument;
        if (! $qrDocument->loadXML($this->svg($url, $size)->getString(), LIBXML_NONET) || ! $qrDocument->documentElement) {
            throw new \RuntimeException('Could not create QR SVG.');
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $svg = $document->createElementNS($namespace, 'svg');
        $svg->setAttribute('width', (string) $width);
        $svg->setAttribute('height', (string) $height);
        $svg->setAttribute('viewBox', "0 0 {$width} {$height}");
        $document->appendChild($svg);

        $drawText = function (string $text, int $fontSize, int $y, string $color) use ($document, $namespace, $svg, $width): void {
            $textElement = $document->createElementNS($namespace, 'text');
            $textElement->setAttribute('x', (string) ($width / 2));
            $textElement->setAttribute('y', (string) $y);
            $textElement->setAttribute('fill', $color);
            $textElement->setAttribute('font-family', 'sans-serif');
            $textElement->setAttribute('font-size', (string) $fontSize);
            $textElement->setAttribute('font-weight', '700');
            $textElement->setAttribute('text-anchor', 'middle');
            $textElement->appendChild($document->createTextNode($text));
            $svg->appendChild($textElement);
        };

        $drawText((string) $details['siteName'], 25, 42, '#1B5E20');

        $qrSvg = $document->importNode($qrDocument->documentElement, true);
        $qrSvg->setAttribute('x', '30');
        $qrSvg->setAttribute('y', '60');
        $qrSvg->setAttribute('width', (string) $size);
        $qrSvg->setAttribute('height', (string) $size);
        $svg->appendChild($qrSvg);

        $drawText((string) $details['name'], 23, $size + 95, '#1B5E20');

        if ($hasRing) {
            $drawText('Ring: '.$details['ring'], 17, $size + 130, '#4B6350');
        }

        if ($hasBirds) {
            $y = $size + ($hasRing ? 165 : 130);
            $drawText(implode(' · ', $birdNames), 15, $y, '#4B6350');
        }

        $result = $document->saveXML($svg);
        if ($result === false) {
            throw new \RuntimeException('Could not render QR SVG label.');
        }

        return $result;
    }
}

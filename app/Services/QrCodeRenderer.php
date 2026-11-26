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
        $footer = ! empty($details['ring']) ? 100 : 75;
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

        ob_start();
        imagepng($canvas);
        $result = ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($qrImage);

        return $result;
    }
}

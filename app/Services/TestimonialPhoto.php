<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class TestimonialPhoto
{
    public function process(UploadedFile $upload): array
    {
        $source = $this->decode($upload);
        $thumbnail = $this->fit($source, 480);

        return [
            'photo' => base64_encode($this->encode($source, 87)),
            'thumbnail' => base64_encode($this->encode($thumbnail, 80)),
            'photo_width' => imagesx($source),
            'photo_height' => imagesy($source),
        ];
    }

    public function watermark(UploadedFile $upload): string
    {
        return base64_encode($this->encode($this->fit($this->decode($upload), 1200), 94));
    }

    public function response(string $encoded, ?string $watermark = null): Response
    {
        $bytes = base64_decode($encoded, true);
        if ($watermark !== null) {
            $base = imagecreatefromstring($bytes);
            $logo = imagecreatefromstring(base64_decode($watermark, true));
            $scale = min(
                imagesx($base) / imagesx($logo),
                imagesy($base) / imagesy($logo),
            );
            $width = max(1, (int) round(imagesx($logo) * $scale));
            $height = max(1, (int) round(imagesy($logo) * $scale));
            $left = intdiv(imagesx($base) - $width, 2);
            $top = intdiv(imagesy($base) - $height, 2);

            imagealphablending($base, true);
            imagecopyresampled($base, $logo, $left, $top, 0, 0, $width, $height, imagesx($logo), imagesy($logo));
            $bytes = $this->encode($base, 88);
        }

        return $this->webpResponse($bytes);
    }

    public function webpResponse(string $bytes): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function decode(UploadedFile $upload): GdImage
    {
        $source = @imagecreatefromwebp($upload->getPathname());
        if ($source === false) {
            throw ValidationException::withMessages(['photo' => 'Gambar WebP tidak dapat dibaca.']);
        }
        return $source;
    }

    private function fit(GdImage $image, int $maxSize): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSize / max($width, $height));
        $output = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        if ($output === false) {
            throw ValidationException::withMessages(['photo' => 'Ukuran gambar tidak dapat disesuaikan.']);
        }
        imagesavealpha($output, true);

        return $output;
    }

    private function encode(GdImage $image, int $quality): string
    {
        ob_start();
        try {
            $encoded = imagewebp($image, null, $quality);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        if (!$encoded || !$bytes) {
            throw ValidationException::withMessages(['photo' => 'Gambar tidak dapat disimpan sebagai WebP.']);
        }

        return $bytes;
    }
}

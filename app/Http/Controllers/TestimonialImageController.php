<?php

namespace App\Http\Controllers;

use App\Models\TestimonialWatermark;
use App\Services\TestimonialPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TestimonialImageController extends Controller
{
    private const RASTER_FORMATS = [
        'image/heic' => 'HEIC', 'image/heic-sequence' => 'HEIC', 'image/heif' => 'HEIC', 'image/heif-sequence' => 'HEIC',
        'image/tiff' => 'TIFF', 'image/avif' => 'AVIF', 'image/jp2' => 'JP2', 'image/jpx' => 'JP2',
        'image/jxl' => 'JXL', 'image/vnd.adobe.photoshop' => 'PSD', 'image/x-photoshop' => 'PSD',
        'image/x-tga' => 'TGA', 'image/x-dds' => 'DDS', 'image/bmp' => 'BMP',
        'image/x-ms-bmp' => 'BMP', 'image/x-icon' => 'ICO', 'image/vnd.microsoft.icon' => 'ICO',
        'image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/gif' => 'GIF', 'image/webp' => 'WEBP',
    ];

    public function preview(Request $request, TestimonialPhoto $photos)
    {
        $upload = $request->validate(['source' => ['required', 'file', 'max:15360']])['source'];
        $format = self::RASTER_FORMATS[$upload->getMimeType()] ?? null;

        if ($format && class_exists(\Imagick::class) && \Imagick::queryFormats($format)) {
            $raster = new \Imagick;
            try {
                $raster->setResourceLimit(\Imagick::RESOURCETYPE_MEMORY, 128 * 1024 * 1024);
                $raster->setResourceLimit(\Imagick::RESOURCETYPE_MAP, 192 * 1024 * 1024);
                $raster->setResourceLimit(\Imagick::RESOURCETYPE_DISK, 128 * 1024 * 1024);
                $raster->setResourceLimit(\Imagick::RESOURCETYPE_AREA, 36 * 1024 * 1024);
                $raster->setResourceLimit(\Imagick::RESOURCETYPE_TIME, 15);

                $source = $format.':'.$upload->getPathname().'[0]';
                $raster->pingImage($source);
                if (max($raster->getImageWidth(), $raster->getImageHeight()) > 12000
                    || $raster->getImageWidth() * $raster->getImageHeight() > 36000000) {
                    throw ValidationException::withMessages(['source' => 'Resolusi gambar terlalu besar untuk dibuka.']);
                }
                $raster->clear();
                $raster->readImage($source);
                $raster->autoOrient();
                $raster->thumbnailImage(1800, 1800, true, false);
                $raster->stripImage();
                $raster->setImageFormat('WEBP');
                $raster->setImageCompressionQuality(92);

                return $photos->webpResponse($raster->getImageBlob());
            } catch (\ImagickException) {
                // Gunakan pesan validasi yang sama jika codec tidak bisa membaca gambar.
            } finally {
                $raster->clear();
            }
        }

        throw ValidationException::withMessages([
            'source' => 'Format gambar ini tidak dapat dibuka. Coba ekspor ulang sebagai PNG, JPG, atau WebP.',
        ]);
    }

    public function showWatermark(TestimonialPhoto $photos)
    {
        $image = TestimonialWatermark::query()->whereKey(TestimonialWatermark::GLOBAL_ID)->value('image');
        abort_if($image === null, 404);

        return $photos->response($image);
    }

    public function updateWatermark(Request $request, TestimonialPhoto $photos)
    {
        $data = $request->validate([
            'photo' => ['nullable', 'file', 'mimes:webp', 'max:1800', 'dimensions:min_width=1,min_height=1,max_width=1800,max_height=1800'],
            'opacity' => ['required', 'integer', 'between:0,100'],
        ]);
        if (isset($data['photo'])) {
            TestimonialWatermark::query()->upsert([[
                'id' => TestimonialWatermark::GLOBAL_ID,
                'image' => $photos->watermark($data['photo']),
                'opacity' => $data['opacity'],
            ]], ['id'], ['image', 'opacity']);
        } else {
            DB::transaction(function () use ($data): void {
                $watermark = TestimonialWatermark::query()->lockForUpdate()->find(TestimonialWatermark::GLOBAL_ID, ['id', 'opacity']);
                if (!$watermark) {
                    throw ValidationException::withMessages(['photo' => 'Pilih gambar watermark terlebih dahulu.']);
                }
                $watermark->update(['opacity' => $data['opacity']]);
            });
        }

        $request->session()->flash('success', 'Watermark disimpan.');
        return response()->json(['redirect' => route('testimonials.index')]);
    }

    public function destroyWatermark()
    {
        TestimonialWatermark::query()->whereKey(TestimonialWatermark::GLOBAL_ID)->delete();

        return redirect()->route('testimonials.index')->with('success', 'Watermark dihapus dari galeri.');
    }
}

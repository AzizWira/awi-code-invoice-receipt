<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Models\TestimonialWatermark;
use App\Services\TestimonialPhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PublicTestimonialController extends Controller
{
    public function index(Request $request)
    {
        $rawSearch = $request->query('q', '');
        $rawService = $request->query('jasa', '');
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 120) : '';
        $service = is_string($rawService) ? mb_substr(trim($rawService), 0, 255) : '';

        $visible = Testimonial::visible();
        $services = (clone $visible)->distinct()->orderBy('service_label')->pluck('service_label');
        $results = $visible->select('route_key', 'title', 'description', 'service_label', 'amount', 'photo_width', 'photo_height', 'created_at', 'updated_at')
            ->when($service !== '', fn (Builder $query) => $query->where('service_label', $service))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn (Builder $matches) => $matches
                    ->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(service_label) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
            })
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(15)
            ->through(fn (Testimonial $testimonial) => $testimonial->toArray() + ['amount_label' => $testimonial->formattedAmount()]);

        return response()->json([
            'services' => $services,
            'testimonials' => $results->items(),
            'page' => $results->currentPage(),
            'pages' => $results->lastPage(),
            'total' => $results->total(),
        ], 200, ['Cache-Control' => 'no-store']);
    }

    public function photo(string $key, string $size, TestimonialPhoto $photos)
    {
        $column = $size === 'thumb' ? 'thumbnail' : 'photo';
        $image = Testimonial::visible()->where('route_key', $key)->first([$column, 'show_watermark']);
        abort_if($image === null, 404);
        $watermark = $image->show_watermark
            ? TestimonialWatermark::query()->find(TestimonialWatermark::GLOBAL_ID, ['image', 'opacity']) : null;

        return $photos->response($image->$column, $watermark?->image, $watermark?->opacity ?? 100);
    }
}

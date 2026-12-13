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
        $amountOrder = match ($request->query('nominal', 'termahal')) {
            'termurah' => 'asc',
            '', null => null,
            default => 'desc',
        };
        $transactionOrder = match ($request->query('transaksi', 'terbaru')) {
            'terlama' => 'asc',
            '', null => null,
            default => 'desc',
        };
        $updateOrder = match ($request->query('pembaruan')) {
            'terbaru' => 'desc',
            'terlama' => 'asc',
            default => null,
        };
        $search = is_string($rawSearch) ? mb_substr(trim($rawSearch), 0, 120) : '';
        $service = is_string($rawService) ? mb_substr(trim($rawService), 0, 255) : '';

        $visible = Testimonial::visible();
        $services = (clone $visible)->distinct()->orderBy('service_label')->pluck('service_label');
        $query = $visible->join('transactions as source_transaction', 'source_transaction.id', '=', 'testimonials.transaction_id')
            ->select(
                'testimonials.route_key', 'testimonials.title', 'testimonials.description', 'testimonials.service_label',
                'testimonials.amount', 'testimonials.photo_width', 'testimonials.photo_height',
                'testimonials.created_at', 'testimonials.updated_at', 'source_transaction.transaction_date',
            )
            ->withCasts(['transaction_date' => 'date:Y-m-d'])
            ->when($service !== '', fn (Builder $query) => $query->where('testimonials.service_label', $service))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn (Builder $matches) => $matches
                    ->whereRaw("LOWER(testimonials.title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(testimonials.description) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(testimonials.service_label) LIKE LOWER(?) ESCAPE '!'", [$pattern]));
            });

        $orders = [
            'nominal' => ['testimonials.amount', $amountOrder],
            'transaksi' => ['source_transaction.transaction_date', $transactionOrder],
            'pembaruan' => ['testimonials.updated_at', $updateOrder],
        ];
        $priority = $request->query('prioritas');
        if (is_string($priority) && isset($orders[$priority])) {
            $orders = [$priority => $orders[$priority]] + $orders;
        }
        foreach ($orders as $key => [$column, $direction]) {
            if ($direction === null) continue;
            if ($key === 'nominal') $query->orderByRaw('CASE WHEN testimonials.amount IS NULL THEN 1 ELSE 0 END');
            $query->orderBy($column, $direction);
        }

        $results = $query->orderByDesc('testimonials.published_at')->orderByDesc('testimonials.id')->paginate(15)
            ->through(fn (Testimonial $testimonial) => $testimonial->toArray() + ['amount_label' => $testimonial->formattedAmount()]);

        return response()->json([
            'services' => $services,
            'testimonials' => $results->items(),
            'page' => $results->currentPage(),
            'pages' => $results->lastPage(),
            'per_page' => $results->perPage(),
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

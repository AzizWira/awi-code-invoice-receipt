<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Models\TestimonialWatermark;
use App\Models\Transaction;
use App\Services\TestimonialPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestimonialController extends Controller
{
    public function index(Request $request)
    {
        $transactionKey = $request->query('transaksi');
        $testimonials = Testimonial::withoutImages()
            ->with('transaction:id,route_key,project_name,transaction_status,work_status')
            ->when(is_string($transactionKey) && $transactionKey !== '', fn ($query) => $query
                ->whereHas('transaction', fn ($transaction) => $transaction->where('route_key', $transactionKey)))
            ->latest('id')
            ->paginate(18)->withQueryString();

        $watermark = TestimonialWatermark::query()->find(TestimonialWatermark::GLOBAL_ID, ['id', 'opacity']);

        return view('testimonials.index', compact('testimonials', 'watermark'));
    }

    public function store(Request $request, Transaction $transaction, TestimonialPhoto $photos)
    {
        abort_unless($transaction->canAddTestimonial(), 403, 'Transaksi harus berstatus pengerjaan Selesai.');
        $data = $this->validated($request, true);
        $image = $photos->process($data['photo']);

        DB::transaction(function () use ($transaction, $data, $image): void {
            $locked = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);
            abort_unless($locked->canAddTestimonial(), 403, 'Transaksi harus berstatus pengerjaan Selesai.');

            if (!$locked->testimonials()->where('route_key', $data['submission_key'])->exists()) {
                $locked->testimonials()->create(
                    ['route_key' => $data['submission_key']] + $this->attributes($data, $locked) + $image,
                );
            }
        });

        $request->session()->flash('success', 'Testimoni berhasil disimpan.');
        return response()->json(['redirect' => route('transactions.show', $transaction).'#testimoni']);
    }

    public function edit(Testimonial $testimonial)
    {
        return view('testimonials.form', ['testimonial' => $testimonial, 'transaction' => $testimonial->transaction]);
    }

    public function update(Request $request, Testimonial $testimonial, TestimonialPhoto $photos)
    {
        $data = $this->validated($request, false);
        $image = isset($data['photo']) ? $photos->process($data['photo']) : [];

        DB::transaction(function () use ($testimonial, $data, $image): void {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($testimonial->transaction_id);
            $current = Testimonial::withoutImages()->lockForUpdate()->findOrFail($testimonial->id);
            $current->update($this->attributes($data, $transaction, $current) + $image);
        });

        $request->session()->flash('success', 'Testimoni berhasil diperbarui.');
        return response()->json(['redirect' => route('testimonials.index')]);
    }

    public function photo(Testimonial $testimonial, string $size, TestimonialPhoto $photos)
    {
        $column = $size === 'thumb' ? 'thumbnail' : 'photo';

        $image = $testimonial->newQuery()->whereKey($testimonial->id)->first([$column, 'show_watermark']);
        abort_if($image === null, 404);
        $watermark = $size === 'thumb' && $image->show_watermark
            ? TestimonialWatermark::query()->find(TestimonialWatermark::GLOBAL_ID, ['image', 'opacity']) : null;

        return $photos->response($image->$column, $watermark?->image, $watermark?->opacity ?? 100);
    }

    public function destroy(Testimonial $testimonial)
    {
        $testimonial->delete();

        return redirect()->route('testimonials.index')->with('success', 'Testimoni berhasil dihapus.');
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'submission_key' => [$creating ? 'required' : 'prohibited', 'regex:/\A[a-f0-9]{20}\z/'],
            'title' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'use_project_title' => ['required', 'boolean'],
            'use_project_description' => ['required', 'boolean'],
            'use_invoice_amount' => ['sometimes', 'boolean'],
            'amount' => ['exclude_if:use_invoice_amount,1', 'nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'published' => ['required', 'boolean'],
            'show_watermark' => ['required', 'boolean'],
            'photo' => [$creating ? 'required' : 'nullable', 'file', 'mimes:webp', 'max:1800', 'dimensions:min_width=20,min_height=20,max_width=1800,max_height=1800'],
        ], [
            'photo.required' => 'Pilih foto testimoni terlebih dahulu.',
            'photo.mimes' => 'Hasil edit foto harus berformat WebP.',
            'photo.max' => 'Ukuran hasil edit foto melebihi batas.',
            'photo.dimensions' => 'Ukuran hasil edit foto harus antara 20 dan 1.800 piksel per sisi.',
            'amount.decimal' => 'Nominal dapat memakai maksimal dua angka desimal.',
        ]);
    }

    private function attributes(array $data, Transaction $transaction, ?Testimonial $testimonial = null): array
    {
        if ($data['published'] && !$transaction->canAddTestimonial()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'published' => 'Testimoni hanya dapat ditayangkan jika pengerjaan sudah selesai dan transaksi tidak dibatalkan.',
            ]);
        }

        $attributes = [
            'title' => $data['use_project_title'] ? $transaction->project_name : ($data['title'] ?? null),
            'description' => $data['use_project_description'] ? $transaction->description : ($data['description'] ?? null),
            'use_project_title' => $data['use_project_title'],
            'use_project_description' => $data['use_project_description'],
            'show_watermark' => $data['show_watermark'],
            'published_at' => $data['published'] ? ($testimonial?->published_at ?? now()) : null,
            'service_label' => $transaction->serviceLabel(),
        ];

        if (array_key_exists('use_invoice_amount', $data)) {
            $attributes['use_invoice_amount'] = $data['use_invoice_amount'];
            $attributes['amount'] = $data['use_invoice_amount'] ? $transaction->grand_total : ($data['amount'] ?? null);
        }

        return $attributes;
    }
}

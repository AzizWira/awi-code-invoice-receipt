@extends('layouts.app')
@section('title', 'Testimoni')
@section('page_title', 'Testimoni')
@section('top_actions')
    <a class="btn btn-ghost" href="https://testimoni.awicode.com" target="_blank" rel="noopener">Buka Galeri</a>
@endsection
@push('head')
    <link rel="stylesheet" href="{{ asset('assets/testimonials.css') }}?v=4">
@endpush
@push('scripts')
    <script type="module" src="{{ asset('assets/testimonial-images.js') }}?v=4"></script>
@endpush

@section('content')
    <div class="section-title">
        <div><h1>Kelola Testimoni</h1><p>Tambahkan foto dari detail transaksi yang sudah selesai.</p></div>
        @if(request()->filled('transaksi'))
            <a class="btn btn-ghost" href="{{ route('testimonials.index') }}">Tampilkan semua</a>
        @endif
    </div>
    <section class="card card-pad stack-form">
        <div class="section-title"><div><h2>Watermark galeri</h2><p>Dipakai otomatis pada foto yang mengaktifkan watermark.</p></div></div>
        @if($watermark)
            <div class="watermark-sample">
                <img class="watermark-preview" src="{{ route('testimonials.watermark.show') }}" alt="Pratinjau watermark galeri" data-watermark-preview>
            </div>
        @endif
        <form method="POST" action="{{ route('testimonials.watermark.update') }}" class="stack-form" data-watermark-editor data-preview-url="{{ route('testimonials.image-preview') }}">
            @csrf
            <label class="field"><span>{{ $watermark ? 'Ganti watermark' : 'Unggah watermark' }}</span>
                <input type="file" accept="image/*,.heic,.heif,.tif,.tiff,.psd,.jp2,.jxl,.tga,.dds" data-watermark-file @required(!$watermark)>
                <small>Gunakan gambar transparan untuk menampilkan logo saja.</small>
            </label>
            <label class="field watermark-opacity"><span>Opasitas watermark</span>
                <span class="slider-row">
                    <input id="watermark-opacity" name="opacity" type="range" min="0" max="100" step="1" value="{{ $watermark?->opacity ?? \App\Models\TestimonialWatermark::DEFAULT_OPACITY }}">
                    <output class="slider-value" for="watermark-opacity" data-watermark-opacity>{{ $watermark?->opacity ?? \App\Models\TestimonialWatermark::DEFAULT_OPACITY }}%</output>
                </span>
            </label>
            <p class="alert alert-danger" role="alert" data-watermark-error hidden></p>
            <div class="button-row"><button class="btn btn-primary" type="submit" disabled>Simpan Watermark</button></div>
        </form>
        @if($watermark)
            <form method="POST" action="{{ route('testimonials.watermark.destroy') }}" data-submit-lock>
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" data-confirm="Hapus watermark dari seluruh galeri?">Hapus Watermark</button>
            </form>
        @endif
    </section>
    <section class="admin-testimonials" aria-label="Daftar testimoni">
        @forelse($testimonials as $testimonial)
            @php($visible = $testimonial->published_at && $testimonial->transaction->canAddTestimonial())
            <article class="card admin-testimonial">
                <img src="{{ route('testimonials.photo', [$testimonial, 'thumb']) }}" alt="Foto testimoni" loading="lazy">
                <div class="card-pad stack-form">
                    <div>
                        <span class="badge {{ $visible ? 'success' : 'warning' }}">{{ $visible ? 'Tayang' : ($testimonial->published_at ? 'Tersembunyi' : 'Draft') }}</span>
                        <h2>{{ $testimonial->title ?: 'Testimoni tanpa judul' }}</h2>
                        <small class="muted">{{ $testimonial->service_label }}</small>
                        @if($testimonial->amount !== null)
                            <div><strong>{{ $testimonial->formattedAmount() }}</strong></div>
                        @endif
                    </div>
                    <a href="{{ route('transactions.show', $testimonial->transaction) }}">{{ $testimonial->transaction->project_name }}</a>
                    <div class="button-row">
                        <a class="btn btn-ghost" href="{{ route('testimonials.edit', $testimonial) }}">Edit</a>
                        <form method="POST" action="{{ route('testimonials.destroy', $testimonial) }}" data-submit-lock>
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-danger" data-confirm="Hapus foto dan testimoni ini dari galeri secara permanen?">Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="card empty-state"><strong>Belum ada testimoni.</strong><a href="{{ route('transactions.index', ['work_status'=>'selesai']) }}">Lihat transaksi selesai</a></div>
        @endforelse
    </section>
    {{ $testimonials->links('components.pagination') }}
@endsection

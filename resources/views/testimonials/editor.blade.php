@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('assets/testimonials.css') }}?v=6">
    @endpush
    @push('scripts')
        <script type="module" src="{{ asset('assets/testimonials.js') }}?v=6"></script>
    @endpush
@endonce

<form class="stack-form testimonial-editor" data-testimonial-editor method="POST"
    enctype="multipart/form-data" action="{{ $testimonial->exists ? route('testimonials.update', $testimonial) : route('transactions.testimonials.store', $transaction) }}"
    data-existing-photo="{{ $testimonial->exists ? route('testimonials.photo', [$testimonial, 'full']) : '' }}"
    data-preview-url="{{ route('testimonials.image-preview') }}">
    @csrf
    @if($testimonial->exists)
        @method('PATCH')
    @else
        <input type="hidden" name="submission_key" value="{{ bin2hex(random_bytes(10)) }}">
    @endif

    <div class="testimonial-form-columns">
        <div class="stack-form">
            <label class="field">
                <span>{{ $testimonial->exists ? 'Ganti foto' : 'Foto testimoni' }}</span>
                <input type="file" accept="image/*,.heic,.heif,.tif,.tiff,.psd,.jp2,.jxl,.tga,.dds" data-photo-input>
                <small>Unggah gambar hingga 15 MB. Foto akhir disimpan sebagai WebP.</small>
            </label>
            <div class="stack-form" data-photo-tools @if(!$testimonial->exists) hidden @endif>
                <div class="button-row" role="group" aria-label="Alat edit foto">
                    <button class="btn btn-ghost" type="button" data-tool="crop" aria-pressed="false" disabled>Potong sisi</button>
                    <button class="btn btn-ghost" type="button" data-tool="pen" aria-pressed="false" disabled>Coret</button>
                    <button class="btn btn-ghost" type="button" data-tool="blur" aria-pressed="false" disabled>Blur</button>
                    <button class="btn btn-ghost" type="button" data-tool="cover" aria-pressed="false" disabled>Tutup area</button>
                </div>
                <div class="testimonial-canvas-wrap">
                    <canvas aria-label="Pratinjau foto testimoni" hidden></canvas>
                    <p class="testimonial-photo-loading" data-photo-loading role="status" hidden>Memuat foto…</p>
                    @if($testimonial->exists)
                        <button class="btn btn-ghost" type="button" data-photo-retry hidden>Muat ulang foto</button>
                    @endif
                </div>
                <small class="muted" data-photo-help hidden></small>
                <fieldset class="testimonial-crop-sides" data-crop-sides hidden>
                    <legend>Potong dari sisi</legend>
                    @foreach(['top' => 'Atas', 'bottom' => 'Bawah', 'left' => 'Kiri', 'right' => 'Kanan'] as $side => $label)
                        <label class="field"><span>{{ $label }}</span>
                            <span class="slider-row">
                                <input id="testimonial-crop-{{ $side }}" type="range" min="0" max="0" step="1" value="0" data-crop-side="{{ $side }}">
                                <output class="slider-value" for="testimonial-crop-{{ $side }}">0 px</output>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="button-row">
                    <button class="btn btn-primary" type="button" data-photo-crop hidden disabled>Terapkan potongan</button>
                    <button class="btn btn-ghost" type="button" data-photo-undo disabled>Urungkan</button>
                </div>
            </div>
        </div>

        <div class="stack-form">
            <fieldset class="stack-form">
                <legend>Judul <span class="muted">opsional</span></legend>
                <label class="check-row"><input type="checkbox" name="use_project_title" value="1" data-copy="title" @checked($testimonial->use_project_title)> Ambil nama proyek</label>
                <label class="field" data-custom="title"><span>Judul sendiri</span><input name="title" maxlength="180" value="{{ $testimonial->title }}"></label>
                <p class="muted testimonial-source" data-source="title" hidden>{{ $transaction->project_name }}</p>
            </fieldset>
            <fieldset class="stack-form">
                <legend>Deskripsi <span class="muted">opsional</span></legend>
                <label class="check-row"><input type="checkbox" name="use_project_description" value="1" data-copy="description" @checked($testimonial->use_project_description)> Ambil deskripsi pekerjaan</label>
                <label class="field" data-custom="description"><span>Deskripsi sendiri</span><textarea name="description" maxlength="5000" rows="4">{{ $testimonial->description }}</textarea></label>
                <p class="muted testimonial-source" data-source="description" hidden>{{ $transaction->description ?: 'Deskripsi pekerjaan kosong.' }}</p>
            </fieldset>
            <fieldset class="stack-form">
                <legend>Nominal <span class="muted">opsional</span></legend>
                <label class="check-row"><input type="checkbox" name="use_invoice_amount" value="1" data-copy="amount" @checked($testimonial->use_invoice_amount)> Ambil nominal dari invoice</label>
                <label class="field" data-custom="amount"><span>Nominal sendiri (Rp)</span><input name="amount" type="number" min="0" max="9999999999999.99" step="0.01" inputmode="decimal" value="{{ $testimonial->amount }}"></label>
                <p class="muted testimonial-source" data-source="amount" hidden>{{ \App\Support\Money::rupiah($transaction->grand_total, true) }}</p>
            </fieldset>
            <label class="field">
                <span>Penayangan</span>
                <select name="published">
                    <option value="0">Simpan sebagai draft</option>
                    @if($transaction->canAddTestimonial())
                        <option value="1" @selected($testimonial->published_at)>Tayangkan di galeri</option>
                    @endif
                </select>
            </label>
            <label class="check-row"><input type="checkbox" name="show_watermark" value="1" @checked(!$testimonial->exists || $testimonial->show_watermark)> Pakai watermark galeri</label>
        </div>
    </div>
    <p data-editor-message class="alert alert-danger" role="alert" hidden></p>
    <noscript><p class="alert alert-warning">Aktifkan JavaScript untuk mengedit dan menyimpan foto.</p></noscript>
    <div class="button-row"><button class="btn btn-primary" type="submit" disabled>Simpan Testimoni</button></div>
</form>

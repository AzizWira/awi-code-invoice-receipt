<section class="card card-pad stack-form" id="testimoni">
    <div class="section-title">
        <div><h2>Testimoni</h2><p>{{ $transaction->testimonials_count }} testimoni untuk transaksi ini</p></div>
        @if($transaction->testimonials_count)
            <a class="btn btn-ghost" href="{{ route('testimonials.index', ['transaksi' => $transaction->route_key]) }}">Kelola Testimoni</a>
        @endif
    </div>
    @if($transaction->canAddTestimonial())
        <details class="testimonial-add">
            <summary class="btn btn-primary">Tambah Testimoni</summary>
            @include('testimonials.editor', ['testimonial' => new \App\Models\Testimonial])
        </details>
    @else
        <p class="muted">Testimoni bisa ditambahkan setelah status pengerjaan menjadi Selesai.</p>
    @endif
</section>

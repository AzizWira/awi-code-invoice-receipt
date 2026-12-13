@extends('layouts.app')
@section('title', 'Edit Testimoni')
@section('page_title', 'Edit Testimoni')
@section('top_actions')
    <a class="btn btn-ghost" href="{{ route('testimonials.index') }}">Kembali</a>
@endsection

@section('content')
    <section class="card card-pad stack-form">
        <div class="section-title">
            <div><h1>{{ $testimonial->title ?: 'Edit Testimoni' }}</h1>
            <a href="{{ route('transactions.show', $transaction) }}">{{ $transaction->project_name }}</a></div>
        </div>
        <dl class="detail-list">
            <dt>Dibuat</dt>
            <dd><time datetime="{{ $testimonial->created_at->toIso8601String() }}">{{ $testimonial->created_at->translatedFormat('j M Y, H:i') }}</time></dd>
            <dt>Terakhir diperbarui</dt>
            <dd><time datetime="{{ $testimonial->updated_at->toIso8601String() }}">{{ $testimonial->updated_at->translatedFormat('j M Y, H:i') }}</time></dd>
        </dl>
        @include('testimonials.editor')
    </section>
@endsection

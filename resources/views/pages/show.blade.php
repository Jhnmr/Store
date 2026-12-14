@extends('layouts.app')

@section('title', $page->translate('title'))
@section('meta_description', $page->description())

@section('content')
<article class="mx-auto page-content" style="max-width: 760px">
    <h1 class="h3 mb-4">{{ $page->translate('title') }}</h1>
    {{ $page->html() }}
    <p class="small text-body-secondary mt-4">{{ __('Última actualización: :date', ['date' => $page->updated_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y')]) }}</p>
</article>
@endsection

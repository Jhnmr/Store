@extends('layouts.app')

@section('title', $guide['title'])
@section('meta_description', $guide['summary'])

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('help.index') }}">{{ __('Ayuda') }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $guide['title'] }}</li>
    </ol>
</nav>
<div class="row g-4">
    <div class="col-lg-8">
        <h1 class="h3">{{ $guide['title'] }}</h1>
        <div class="guide-content">{{ $guide['html'] }}</div>
        <div class="card card-body bg-body-tertiary mt-4">
            <div class="fw-semibold">{{ __('¿Te quedó alguna duda?') }}</div>
            <div class="mt-2"><a href="{{ route('support.create') }}" class="btn btn-primary btn-sm">{{ __('Escribir a soporte') }}</a></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="list-group">
            @foreach ($guides as $otherSlug => $other)
                <a href="{{ route('help.show', $otherSlug) }}" @class(['list-group-item list-group-item-action', 'active' => $otherSlug === $slug])>{{ $other['title'] }}</a>
            @endforeach
        </div>
    </div>
</div>
@endsection

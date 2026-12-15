@extends('layouts.admin')

@section('title', $guide['title'])

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-body guide-content">{{ $guide['html'] }}</div>
        <p class="small text-body-secondary mt-3">{{ __('¿No encontraste lo que buscabas?') }} <a href="{{ route('admin.help.ask') }}">{{ __('Pedir ayuda') }}</a></p>
    </div>
    <div class="col-lg-4">
        <div class="list-group">
            @foreach ($guides as $otherSlug => $other)
                <a href="{{ route('admin.help.show', $otherSlug) }}" @class(['list-group-item list-group-item-action', 'active' => $otherSlug === $slug])>{{ $other['title'] }}</a>
            @endforeach
        </div>
    </div>
</div>
@endsection

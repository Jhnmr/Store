@extends('layouts.admin')

@section('title', __('Guías del panel'))

@section('actions')
    <a href="{{ route('admin.help.ask') }}" class="btn btn-primary btn-sm">{{ __('Pedir ayuda') }}</a>
@endsection

@section('content')
<p class="text-body-secondary">{{ __('Explicaciones cortas de cada parte del panel. También encuentras el botón ⓘ junto al título de cada sección.') }}</p>
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
    @foreach ($guides as $slug => $guide)
        <div class="col">
            <a href="{{ route('admin.help.show', $slug) }}" class="card h-100 text-decoration-none">
                <div class="card-body">
                    <h2 class="h6 text-body">{{ $guide['title'] }}</h2>
                    <p class="small text-body-secondary mb-0">{{ $guide['summary'] }}</p>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection

@extends('layouts.app')

@section('title', __('Escribir a soporte'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="{{ route('help.index') }}" class="small">← {{ __('Ayuda') }}</a>
        <h1 class="h3 mt-2">{{ __('Escribir a soporte') }}</h1>
        <p class="text-body-secondary">{{ __('Cuéntanos qué pasó y te responderemos por correo. También podrás seguir la conversación desde el enlace que te enviaremos.') }}</p>

        <form method="POST" action="{{ route('support.store') }}" class="card card-body" novalidate>
            @csrf
            @include('services._honeypot')
            @guest
                <div class="row">
                    <div class="col-md-6"><x-field name="name" :label="__('Tu nombre')" required maxlength="120" autocomplete="name" /></div>
                    <div class="col-md-6"><x-field name="email" type="email" :label="__('Correo electrónico')" required maxlength="191" autocomplete="email" /></div>
                </div>
            @endguest

            <div class="mb-3">
                <label for="category" class="form-label">{{ __('¿Sobre qué es?') }}</label>
                <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                    @foreach ($categories as $key => $categoryLabel)
                        @continue($key === 'panel' && ! auth()->user()?->can(\App\Support\Permissions::ADMIN_ACCESS))
                        <option value="{{ $key }}" @selected(old('category', $category) === $key)>{{ __($categoryLabel) }}</option>
                    @endforeach
                </select>
                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @if ($orders->isNotEmpty())
                <div class="mb-3">
                    <label for="order_reference" class="form-label">{{ __('Pedido (opcional)') }}</label>
                    <select id="order_reference" name="order_reference" class="form-select">
                        <option value="">{{ __('Ninguno') }}</option>
                        @foreach ($orders as $reference)
                            <option value="{{ $reference }}" @selected(old('order_reference', $orderReference) === $reference)>{{ $reference }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <x-field name="order_reference" :label="__('Número de pedido (opcional)')" :value="$orderReference" maxlength="30" />
            @endif

            <x-field name="subject" :label="__('Asunto')" required maxlength="150" />

            <div class="mb-3">
                <label for="body" class="form-label">{{ __('Mensaje') }}</label>
                <textarea id="body" name="body" rows="6" maxlength="5000" required class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div><button type="submit" class="btn btn-primary">{{ __('Enviar') }}</button></div>
        </form>
    </div>
</div>
@endsection

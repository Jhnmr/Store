@extends('layouts.app')

@section('content')
@foreach ($blocks as $block)
    @include('home.'.$block['type'], ['data' => $block['data'], 'items' => $block['items']])
@endforeach
@endsection

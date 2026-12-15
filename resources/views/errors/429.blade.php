@extends('errors.layout')

@section('code', '429')
@section('title', __('Demasiados intentos seguidos'))
@section('message', __('Hiciste muchas solicitudes en poco tiempo. Espera un minuto y vuelve a intentarlo.'))


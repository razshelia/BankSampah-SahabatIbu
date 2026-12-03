@extends('layouts.guest', ['title' => 'Terlalu banyak permintaan · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 429,
        'title' => 'Terlalu banyak permintaan',
        'message' => 'Mohon tunggu sebentar sebelum mencoba lagi.',
    ])
@endsection

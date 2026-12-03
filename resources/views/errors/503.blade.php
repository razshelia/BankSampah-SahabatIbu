@extends('layouts.guest', ['title' => 'Layanan sementara tidak tersedia · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 503,
        'title' => 'Layanan sedang beristirahat',
        'message' => 'Kami sedang melakukan perawatan. Silakan kembali beberapa saat lagi.',
    ])
@endsection

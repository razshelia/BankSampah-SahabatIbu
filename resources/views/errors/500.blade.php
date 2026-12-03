@extends('layouts.guest', ['title' => 'Gangguan sementara · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 500,
        'title' => 'Ada gangguan sementara',
        'message' => 'Permintaan Ibu belum bisa diproses. Silakan coba lagi nanti.',
    ])
@endsection

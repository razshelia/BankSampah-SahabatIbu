@extends('layouts.guest', ['title' => 'Sesi berakhir · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 419,
        'title' => 'Sesi Ibu sudah berakhir',
        'message' => 'Muat ulang halaman, lalu kirim kembali formulirnya.',
    ])
@endsection

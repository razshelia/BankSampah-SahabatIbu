@extends('layouts.guest', ['title' => 'Halaman tidak ditemukan · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 404,
        'title' => 'Halaman tidak ditemukan',
        'message' => 'Alamatnya mungkin berubah atau halaman sudah tidak tersedia.',
    ])
@endsection

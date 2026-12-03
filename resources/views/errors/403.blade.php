@extends('layouts.guest', ['title' => 'Akses terbatas · Bank Sampah Sahabat Ibu', 'dataView' => 'error'])

@section('content')
    @include('errors.page', [
        'code' => 403,
        'title' => 'Halaman ini tidak bisa dibuka',
        'message' => 'Akun Ibu belum memiliki izin untuk membuka halaman ini.',
    ])
@endsection

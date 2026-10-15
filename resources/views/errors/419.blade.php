@extends('errors.minimal-toko')
@section('title', 'Halaman kedaluwarsa')
@section('heading', 'Halamannya sudah terlalu lama dibuka')
@section('message', 'Demi keamanan, formulir yang dibuka terlalu lama harus dimuat ulang. Kembali ke halaman sebelumnya, muat ulang, lalu kirim lagi.')
@section('actions')
    <a class="tombol" href="javascript:history.back()">Kembali</a>
    <a class="tombol" href="/">Ke beranda</a>
@endsection

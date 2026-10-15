@php
    // nomor dari Pengaturan kalau database hidup; kalau tidak, nomor toko saat halaman ini dibuat
    try {
        $wa = \App\Support\Phone::waLink(\App\Support\Settings::whatsapp());
    } catch (\Throwable) {
        $wa = 'https://wa.me/6285292812328';
    }
@endphp
@extends('errors.minimal-toko')
@section('title', 'Ada gangguan')
@section('heading', 'Maaf, ada gangguan sebentar')
@section('message', 'Server kami sedang bermasalah. Coba muat ulang beberapa menit lagi. Kalau kamu sedang membayar, pesananmu tetap tercatat dan statusnya bisa dicek lagi nanti.')
@section('actions')
    <a class="tombol" href="/">Ke beranda</a>
    <a class="tombol" href="{{ $wa }}">Chat WhatsApp</a>
@endsection

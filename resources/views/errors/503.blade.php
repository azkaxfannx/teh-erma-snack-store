@php
    try {
        $wa = \App\Support\Phone::waLink(\App\Support\Settings::whatsapp());
    } catch (\Throwable) {
        $wa = 'https://wa.me/6285292812328';
    }
@endphp
@extends('errors.minimal-toko')
@section('title', 'Sedang perawatan')
@section('heading', 'Toko sedang dirapikan')
@section('message', 'Kami sedang memperbarui website, biasanya cuma beberapa menit. Mau pesan sekarang? Chat kami lewat WhatsApp.')
@section('actions')
    <a class="tombol" href="{{ $wa }}">Chat WhatsApp</a>
@endsection

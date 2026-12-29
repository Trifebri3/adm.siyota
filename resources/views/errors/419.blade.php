@extends('errors.layout')

@section('title', 'Sesi Halaman Berakhir')
@section('heading', 'Sesi Formulir Telah Berakhir')
@section('message', 'Halaman terlalu lama tidak aktif sehingga token keamanan sesi sudah kedaluwarsa.')
@section('hint', 'Klik Muat Ulang Halaman di bawah ini lalu ulangi proses Anda.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
@endsection

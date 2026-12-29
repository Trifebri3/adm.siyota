@extends('errors.layout')

@section('title', 'Perlu Masuk Akun')
@section('heading', 'Sesi Login Anda Belum Aktif')
@section('message', 'Halaman administrasi dan persuratan ini hanya dapat diakses setelah Anda masuk ke akun SIYOTA ADM.')
@section('hint', 'Masuk melalui SIYOTA Access atau gunakan alamat Login Khusus Admin di bawah ini.')
@section('actions')
    <a href="{{ url('/admin/login') }}" class="btn btn-primary">Login Khusus Admin</a>
@endsection

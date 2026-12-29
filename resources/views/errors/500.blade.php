@extends('errors.layout')

@section('title', 'Kendala Teknis Sementara')
@section('heading', 'Terjadi Kendala Teknis di Server')
@section('message', 'Sistem mengalami gangguan sementara saat memproses dokumen atau permintaan Anda. Data tersimpan tetap aman.')
@section('hint', 'Silakan muat ulang halaman beberapa saat lagi atau hubungi tim teknis YOTA bila kendala berlanjut.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Coba Lagi</button>
@endsection

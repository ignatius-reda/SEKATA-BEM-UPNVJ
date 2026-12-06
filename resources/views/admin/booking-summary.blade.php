@extends('layouts.app')

@section('title', 'Ringkasan Peminjaman SPPI - SEKATA | BEM UPNVJ')

@section('content')
@php
    $formatMinutes = static function (?float $value): string {
        if ($value === null) {
            return '-';
        }

        $formatted = fmod($value, 1.0) === 0.0
            ? number_format($value, 0, ',', '.')
            : number_format($value, 1, ',', '.');

        return $formatted . ' menit';
    };
@endphp

<h1 class="h3 mb-2">Ringkasan Peminjaman SPPI</h1>
<p class="text-secondary mb-4">
    Cakupan: semua status pengajuan. Angka durasi dihitung dari jam pengajuan, bukan pemakaian selesai.
</p>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="sekata-card p-3 h-100">
            <div class="text-secondary small">Total pengajuan</div>
            <div class="fs-3 fw-semibold mt-1">{{ $totalBookings }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="sekata-card p-3 h-100">
            <div class="text-secondary small">Rata-rata durasi</div>
            <div class="fs-3 fw-semibold mt-1">{{ $formatMinutes($avgMinutes) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="sekata-card p-3 h-100">
            <div class="text-secondary small">Durasi terpendek</div>
            <div class="fs-3 fw-semibold mt-1">{{ $minMinutes !== null ? $minMinutes . ' menit' : '-' }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="sekata-card p-3 h-100">
            <div class="text-secondary small">Durasi terpanjang</div>
            <div class="fs-3 fw-semibold mt-1">{{ $maxMinutes !== null ? $maxMinutes . ' menit' : '-' }}</div>
        </div>
    </div>
</div>

@if ($totalBookings === 0)
    <p class="text-secondary mb-4">Belum ada pengajuan, jadi durasi belum ditampilkan.</p>
@endif

<div class="sekata-card p-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <caption class="caption-top">Jumlah pengajuan per ruangan dari semua status</caption>
            <thead>
                <tr>
                    <th scope="col">Ruangan</th>
                    <th scope="col">Lokasi</th>
                    <th scope="col">Jumlah pengajuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rooms as $room)
                    <tr>
                        <td>{{ $room->name }}</td>
                        <td>{{ $room->location }}</td>
                        <td>{{ $room->bookings_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-secondary">Belum ada data ruangan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
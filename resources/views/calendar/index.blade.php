@extends('layouts.app')

@section('title', 'Jadwal bersama - SEKATA | BEM UPNVJ')

@section('content')
<div class="container-fluid py-4">

    {{-- Calendar heading --}}
    <div class="mb-4">
        <h2 class="fw-bold text-dark">Jadwal bersama</h2>
        <p class="text-muted mb-0">
            Jadwal penggunaan sekretariat oleh seluruh bidang dan biro.
        </p>
    </div>

    {{-- View mode selector --}}
    <div class="d-flex gap-2 mb-4" role="group" aria-label="Mode tampilan jadwal">
        <a href="{{ route('jadwal.index', ['week' => $weekStart->toDateString(), 'view' => 'calendar']) }}"
           class="btn {{ $view === 'calendar' ? 'btn-sekata-primary' : 'btn-outline-secondary' }}"
           @if ($view === 'calendar') aria-current="page" @endif>
            Kalender
        </a>

        <a href="{{ route('jadwal.index', ['week' => $weekStart->toDateString(), 'view' => 'agenda']) }}"
           class="btn {{ $view === 'agenda' ? 'btn-sekata-primary' : 'btn-outline-secondary' }}"
           @if ($view === 'agenda') aria-current="page" @endif>
            Daftar
        </a>
    </div>

    {{-- Week navigation --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">

        <div>
            <h5 class="fw-semibold mb-1">
                {{ $weekStart->copy()->locale('id')->translatedFormat('d F Y') }}
                -
                {{ $weekEnd->copy()->locale('id')->translatedFormat('d F Y') }}
            </h5>
            <small class="text-muted">Senin - Minggu</small>
        </div>

        {{-- Jump to selected week --}}
        <form action="{{ route('jadwal.index') }}"
              method="GET"
              class="d-flex flex-wrap align-items-end gap-2">

            <input type="hidden" name="view" value="{{ $view }}">

            <div>
                <label for="week" class="form-label mb-1">
                    Pilih tanggal
                </label>
                <input type="date"
                       name="week"
                       id="week"
                       class="form-control"
                       value="{{ request('week', $weekStart->toDateString()) }}"
                       required>
            </div>

            <button type="submit" class="btn btn-sekata-primary">
                Buka minggu
            </button>
        </form>

        {{-- Previous, current, and next week --}}
        <div class="d-flex gap-2">
            <a href="{{ route('jadwal.index', ['week' => $weekStart->copy()->subWeek()->toDateString(), 'view' => $view]) }}"
               class="btn btn-sekata-primary d-inline-flex align-items-center justify-content-center"
               aria-label="Minggu sebelumnya" title="Minggu sebelumnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5m7-7-7 7 7 7"></path>
                </svg>
            </a>

            <a href="{{ route('jadwal.index', ['week' => now()->toDateString(), 'view' => $view]) }}"
               class="btn btn-sekata-primary">
                Minggu ini
            </a>

            <a href="{{ route('jadwal.index', ['week' => $weekStart->copy()->addWeek()->toDateString(), 'view' => $view]) }}"
               class="btn btn-sekata-primary d-inline-flex align-items-center justify-content-center"
               aria-label="Minggu berikutnya" title="Minggu berikutnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14m-7-7 7 7-7 7"></path>
                </svg>
            </a>
        </div>

    </div>

    @if ($view === 'agenda')

        {{-- Agenda list --}}
        <div class="d-flex flex-column gap-3">

            @for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay())

                @php
                    $dayBookings = $bookings->filter(function ($booking) use ($day) {
                        return $booking->tanggal->toDateString() === $day->toDateString();
                    });
                @endphp

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light py-3">
                        <h6 class="fw-bold mb-0">
                            {{ $day->copy()->locale('id')->translatedFormat('l, d F Y') }}
                        </h6>
                    </div>

                    <div class="card-body">

                        @forelse ($dayBookings as $booking)

                            <div class="border rounded p-3 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">

                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <div class="fw-semibold mb-1">
                                            {{ substr($booking->start_time, 0, 5) }}
                                            -
                                            {{ substr($booking->end_time, 0, 5) }}
                                        </div>

                                        <div class="mb-2" style="overflow-wrap: anywhere;">
                                            {{ $booking->activity_description }}
                                        </div>

                                        <div class="small text-muted">
                                            {{ $booking->user->unit_name ?? 'Unit tidak diketahui' }}
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge {{ $booking->status === 'Disetujui' ? 'text-bg-success' : 'text-bg-warning' }}">
                                            {{ $booking->status }}
                                        </span>

                                        @if (auth()->check() && (
                                            auth()->user()->isAdmin()
                                            || (int) $booking->user_id === (int) auth()->id()
                                        ))
                                            <a href="{{ route('peminjaman.show', $booking->id) }}"
                                               class="btn btn-sm btn-outline-secondary">
                                                Lihat detail
                                            </a>
                                        @endif
                                    </div>

                                </div>
                            </div>

                        @empty
                            <p class="text-muted mb-0">
                                Belum ada jadwal
                            </p>
                        @endforelse

                    </div>
                </div>

            @endfor

        </div>

    @else

        {{-- Original calendar table --}}
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="p-3" style="min-width: 150px;">
                                    Biro & Bidang
                                </th>

                                @for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay())
                                    <th class="p-3 text-center" style="min-width: 130px;">
                                        <div class="fw-semibold">
                                            {{ $day->copy()->locale('id')->translatedFormat('l') }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $day->copy()->locale('id')->translatedFormat('d M') }}
                                        </small>
                                    </th>
                                @endfor
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($units as $unit)
                                <tr>
                                    <td class="p-3 fw-semibold">
                                        {{ $unit->unit_name }}
                                    </td>

                                    @for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay())
                                        @php
                                            $dayBookings = $bookings->filter(function ($booking) use ($unit, $day) {
                                                return $booking->user
                                                    && $booking->user->unit_name === $unit->unit_name
                                                    && $booking->tanggal->toDateString() === $day->toDateString();
                                            });
                                        @endphp

                                        <td class="p-2 align-top">
                                            @forelse ($dayBookings as $booking)
                                                <div class="rounded p-2 mb-2 border
                                                    {{ $booking->status === 'Disetujui' ? 'bg-success-subtle border-success-subtle' : 'bg-warning-subtle border-warning-subtle' }}">

                                                    <div class="fw-semibold">
                                                        {{ substr($booking->start_time, 0, 5) }}
                                                        -
                                                        {{ substr($booking->end_time, 0, 5) }}
                                                    </div>

                                                    <div class="small mt-1">
                                                        {{ $booking->activity_description }}
                                                    </div>

                                                    <div class="mt-2">
                                                        @if ($booking->status === 'Disetujui')
                                                            <span class="badge text-bg-success">
                                                                {{ $booking->status }}
                                                            </span>
                                                        @else
                                                            <span class="badge text-bg-warning">
                                                                {{ $booking->status }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                </div>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                        </td>
                                    @endfor
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted p-4">
                                        Belum ada data bidang atau biro.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>

                </div>
            </div>
        </div>

    @endif

</div>
@endsection
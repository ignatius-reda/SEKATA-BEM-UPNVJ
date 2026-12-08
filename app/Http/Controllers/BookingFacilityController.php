<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingFacilityController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorizeBookingAccess($request, $booking);
        $this->ensureBookingAllowsFacilityModification($booking);

        $validated = $request->validate([
            'facility_id' => [
                'required',
                'integer',
                'exists:facilities,id',
            ],
        ], [
            'facility_id.required' => 'Pilih fasilitas yang ingin dipinjam.',
            'facility_id.integer' => 'ID fasilitas tidak valid.',
            'facility_id.exists' => 'Fasilitas yang dipilih tidak ditemukan.',
        ]);

        $facilityId = (int) $validated['facility_id'];

        DB::transaction(function () use ($booking, $facilityId): void {
            $lockedBooking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureBookingAllowsFacilityModification($lockedBooking);

            if ($lockedBooking->facilities()->where('facilities.id', $facilityId)->exists()) {
                throw ValidationException::withMessages([
                    'facility_id' => 'Fasilitas tersebut sudah dipinjam pada pengajuan ini.',
                ]);
            }

            try {
                $lockedBooking->facilities()->attach($facilityId);
            } catch (UniqueConstraintViolationException $e) {
                throw ValidationException::withMessages([
                    'facility_id' => 'Fasilitas tersebut sudah dipinjam pada pengajuan ini.',
                ]);
            }
        });

        return redirect()
            ->route('peminjaman.show', $booking->id)
            ->with('success', 'Fasilitas berhasil ditambahkan ke daftar pinjaman.');
    }

    public function destroy(Request $request, Booking $booking, Facility $facility): RedirectResponse
    {
        $this->authorizeBookingAccess($request, $booking);
        $this->ensureBookingAllowsFacilityModification($booking);

        DB::transaction(function () use ($booking, $facility): void {
            $lockedBooking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureBookingAllowsFacilityModification($lockedBooking);

            $lockedBooking->facilities()->detach($facility->id);
        });

        return redirect()
            ->route('peminjaman.show', $booking->id)
            ->with('success', 'Peminjaman fasilitas berhasil dibatalkan.');
    }

    private function authorizeBookingAccess(Request $request, Booking $booking): void
    {
        $currentUser = $request->user();

        if (! $currentUser || ! $currentUser->isUnit() || (int) $booking->user_id !== (int) $currentUser->id) {
            abort(403, 'Hanya akun unit pemilik pengajuan yang dapat mengubah daftar fasilitas.');
        }
    }

    private function ensureBookingAllowsFacilityModification(Booking $booking): void
    {
        if (! $booking->allowsFacilityModification()) {
            abort(422, 'Daftar fasilitas hanya dapat diubah saat peminjaman berstatus Menunggu.');
        }
    }
}
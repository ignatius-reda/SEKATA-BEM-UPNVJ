<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create()
    {
        return view('bookings.create');
    }

    public function edit(Request $request, Booking $booking)
    {
        $this->authorizeManagement($request, $booking);

        return view('bookings.create', ['booking' => $booking]);
    }

    public function update(Request $request, Booking $booking)
    {
        $this->authorizeManagement($request, $booking);
        $data = $this->validateBooking($request);

        DB::transaction(function () use ($request, $booking, $data) {
            Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->authorizeManagement($request, $locked);

            $conflict = Booking::where('room_id', $locked->room_id)
                ->where('id', '!=', $locked->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', ['Menunggu', 'Disetujui'])
                ->where('start_time', '<', $data['end_time'] . ':00')
                ->where('end_time', '>', $data['start_time'] . ':00')
                ->lockForUpdate()->first();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Jadwal tidak tersedia. Pilih tanggal atau jam lain.',
                ]);
            }

            unset($data['responsibility_acknowledgement']);
            $locked->update($data);
        });

        return redirect()->route('peminjaman.show', $booking->id)
            ->with('success', 'Pengajuan berhasil diperbarui.');
    }

    public function destroy(Request $request, Booking $booking)
    {
        $this->authorizeManagement($request, $booking);
        $request->validate(['confirmed' => 'required|accepted']);

        DB::transaction(function () use ($request, $booking) {
            Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $this->authorizeManagement($request, $locked);
            $locked->delete();
        });

        return redirect()->route('peminjaman.index')->with('success', 'Pengajuan berhasil dihapus.');
    }

    private function authorizeManagement(Request $request, Booking $booking): void
    {
        abort_unless($request->user()->isUnit()
            && (int) $request->user()->id === (int) $booking->user_id, 403);
        abort_unless($booking->status === 'Menunggu'
            && $booking->decided_at === null && $booking->decided_by === null
            && $booking->decision_reason === null && ! $booking->proofs()->exists(), 403,
            'Hanya pengajuan Menunggu yang belum diproses dapat diubah atau dihapus.');
    }

    private function validateBooking(Request $request): array
    {
        return $request->validate([
            'pic_name' => 'required|string|max:255',
            'activity_description' => 'required|string',
            'tanggal' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'responsibility_acknowledgement' => 'accepted',
        ], [
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
            'responsibility_acknowledgement.accepted' => 'Pernyataan tanggung jawab harus disetujui.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateBooking($request);

        DB::transaction(function () use ($request, $data) {
            // Semua pengajuan memakai baris sekretariat yang sama sebagai pengunci.
            $room = Room::where('name', 'Sekretariat BEM UPNVJ')->lockForUpdate()->firstOrFail();

            $overlap = Booking::where('room_id', $room->id)
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', ['Menunggu', 'Disetujui'])
                ->where('start_time', '<', $data['end_time'] . ':00')
                ->where('end_time', '>', $data['start_time'] . ':00')
                ->lockForUpdate()
                ->first();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'tanggal' => 'Jadwal tidak tersedia. Pilih tanggal atau jam lain.',
                ]);
            }

            $booking = Booking::create([
                'user_id' => $request->user()->id,
                'room_id' => $room->id,
                'pic_division' => $request->user()->unit_name,
                'pic_name' => $data['pic_name'],
                'activity_description' => $data['activity_description'],
                'tanggal' => $data['tanggal'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => 'Menunggu',
            ]);

            NotificationService::notifyBookingCreated($booking);
        });

        return redirect()->route('peminjaman.index')
            ->with('success', 'Pengajuan peminjaman berhasil dikirim.');
    }
}

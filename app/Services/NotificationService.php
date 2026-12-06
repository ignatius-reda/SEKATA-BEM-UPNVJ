<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\User;
use InvalidArgumentException;

class NotificationService
{
    /**
     * Dipanggil Nabil (F3) di dalam DB::transaction setelah pengajuan Menunggu tersimpan.
     * Mengirim notifikasi ke semua akun admin (Biro SPPI).
     */
    public static function notifyBookingCreated(Booking $booking): void
    {
        if ($booking->status !== 'Menunggu') {
            throw new InvalidArgumentException(
                "Status booking harus 'Menunggu' untuk notifikasi pengajuan baru."
            );
        }

        $booking->loadMissing('user');

        $unitName = $booking->user?->unit_name ?? 'Unit Peminjam';
        $schedule = self::formatSchedule($booking);

        $adminIds = User::query()
            ->where('role', 'admin')
            ->where('id', '!=', $booking->user_id)
            ->pluck('id');

        foreach ($adminIds as $adminId) {
            Notification::create([
                'user_id' => $adminId,
                'booking_id' => $booking->id,
                'type' => Notification::TYPE_BOOKING_CREATED,
                'title' => 'Pengajuan Peminjaman Baru',
                'message' => "{$unitName} mengajukan peminjaman sekretariat untuk {$schedule}.",
            ]);
        }
    }

    /**
     * Dipanggil Reda (F5) di dalam DB::transaction setelah SPPI menyetujui atau menolak.
     * Mengirim notifikasi ke unit pemilik pengajuan.
     */
    public static function notifyBookingDecision(Booking $booking): Notification
    {
        $schedule = self::formatSchedule($booking);
        $reason = trim((string) $booking->decision_reason);
        $reasonSuffix = $reason !== '' ? " Alasan: {$reason}" : '';

        if ($booking->status === 'Disetujui') {
            return Notification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'type' => Notification::TYPE_BOOKING_APPROVED,
                'title' => 'Pengajuan Disetujui',
                'message' => "Pengajuan sekretariat untuk {$schedule} telah disetujui SPPI.{$reasonSuffix}",
            ]);
        }

        if ($booking->status === 'Ditolak') {
            return Notification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'type' => Notification::TYPE_BOOKING_REJECTED,
                'title' => 'Pengajuan Ditolak',
                'message' => "Pengajuan sekretariat untuk {$schedule} ditolak SPPI.{$reasonSuffix}",
            ]);
        }

        throw new InvalidArgumentException(
            "Status booking harus 'Disetujui' atau 'Ditolak' untuk notifikasi keputusan."
        );
    }

    /**
     * Dipanggil Raehansyah (F6) di dalam DB::transaction setelah SPPI memeriksa bukti pengembalian.
     * Mengirim notifikasi ke unit pemilik pengajuan.
     */
    public static function notifyProofReviewed(Booking $booking): Notification
    {
        $schedule = self::formatSchedule($booking);
        $note = trim((string) $booking->inspection_note);
        $noteSuffix = $note !== '' ? " Catatan SPPI: {$note}" : '';

        if ($booking->status === 'Perlu Perbaikan') {
            return Notification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'type' => Notification::TYPE_PROOF_REVISION_REQUESTED,
                'title' => 'Bukti Pengembalian Perlu Perbaikan',
                'message' => "Bukti pengembalian sekretariat untuk {$schedule} perlu diperbaiki.{$noteSuffix}",
            ]);
        }

        if ($booking->status === 'Selesai') {
            return Notification::create([
                'user_id' => $booking->user_id,
                'booking_id' => $booking->id,
                'type' => Notification::TYPE_PROOF_COMPLETED,
                'title' => 'Peminjaman Selesai',
                'message' => "Bukti pengembalian sekretariat untuk {$schedule} telah diterima SPPI. Peminjaman selesai.{$noteSuffix}",
            ]);
        }

        throw new InvalidArgumentException(
            "Status booking harus 'Perlu Perbaikan' atau 'Selesai' untuk notifikasi pemeriksaan bukti."
        );
    }

    private static function formatSchedule(Booking $booking): string
    {
        $tanggal = $booking->tanggal
            ? $booking->tanggal->format('d M Y')
            : '-';

        $start = substr((string) $booking->start_time, 0, 5);
        $end = substr((string) $booking->end_time, 0, 5);

        return "{$tanggal}, {$start}-{$end} WIB";
    }

    public function test_new_booking_submission_via_endpoint_notifies_sppi_with_authorized_detail_link(): void
    {
        $this->createRoom();
        $sppi = $this->createUser('sppi@sekata.test', 'Biro SPPI', 'biro', 'admin');
        $ekraf = $this->createUser('ekraf@sekata.test', 'Bidang Ekraf');
        $pengkeima = $this->createUser('pengkeima@sekata.test', 'Bidang Pengkeima');

        $this->actingAs($ekraf)
            ->post(route('booking.store'), [
                'pic_name' => 'Adis',
                'activity_description' => 'Rapat persiapan kegiatan Ekraf',
                'tanggal' => '2026-12-05',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'responsibility_acknowledgement' => '1',
            ])
            ->assertRedirect(route('peminjaman.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Notification::count());

        $booking = Booking::firstOrFail();
        $notification = Notification::firstOrFail();

        $this->assertSame($sppi->id, $notification->user_id);
        $this->assertSame($booking->id, $notification->booking_id);
        $this->assertSame(Notification::TYPE_BOOKING_CREATED, $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertStringContainsString('05 Dec 2026, 09:00-11:00 WIB', $notification->message);
        $this->assertStringNotContainsString("\u{00E2}", $notification->message);
        $this->assertSame(route('peminjaman.show', $booking->id), $notification->detailUrl());

        // SPPI melihat badge unread dan dapat membuka halaman detail
        $this->actingAs($sppi)
            ->get(route('admin.peminjaman.index'))
            ->assertOk()
            ->assertSee('data-unread-badge', false);

        $this->actingAs($sppi)
            ->get($notification->detailUrl())
            ->assertOk();

        // Unit lain tidak melihat notifikasi SPPI dan ditolak mengakses markAsRead maupun detail
        $this->actingAs($pengkeima)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertDontSee('data-unread-badge', false)
            ->assertDontSee('Pengajuan Peminjaman Baru');

        $this->actingAs($pengkeima)
            ->patch(route('notifikasi.read', $notification))
            ->assertForbidden();

        $this->actingAs($pengkeima)
            ->get($notification->detailUrl())
            ->assertForbidden();
    }

    public function test_invalid_overlapping_and_repeated_booking_submissions_do_not_add_notifications(): void
    {
        $this->createRoom();
        $this->createUser('sppi@sekata.test', 'Biro SPPI', 'biro', 'admin');
        $ekraf = $this->createUser('ekraf@sekata.test', 'Bidang Ekraf');
        $pengkeima = $this->createUser('pengkeima@sekata.test', 'Bidang Pengkeima');

        // 1. Gagal validasi -> 0 booking, 0 notifikasi
        $this->actingAs($ekraf)
            ->post(route('booking.store'), [
                'pic_name' => 'Adis',
                'activity_description' => 'Rapat jam tidak valid',
                'tanggal' => '2026-12-06',
                'start_time' => '11:00',
                'end_time' => '09:00',
            ])
            ->assertSessionHasErrors(['end_time', 'responsibility_acknowledgement']);

        $this->assertSame(0, Booking::count());
        $this->assertSame(0, Notification::count());

        // 2. Pengajuan valid pertama -> 1 booking, 1 notifikasi untuk SPPI
        $validPayload = [
            'pic_name' => 'Adis',
            'activity_description' => 'Rapat rutin Ekraf',
            'tanggal' => '2026-12-06',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'responsibility_acknowledgement' => '1',
        ];

        $this->actingAs($ekraf)
            ->post(route('booking.store'), $validPayload)
            ->assertRedirect(route('peminjaman.index'));

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Notification::count());

        // 3. Pengulangan request identik -> ditolak overlap, notifikasi tetap 1
        $this->actingAs($ekraf)
            ->post(route('booking.store'), $validPayload)
            ->assertSessionHasErrors('tanggal');

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Notification::count());

        // 4. Pengajuan unit lain yang beririsan jam -> ditolak overlap, notifikasi tetap 1
        $this->actingAs($pengkeima)
            ->post(route('booking.store'), [
                'pic_name' => 'Budi',
                'activity_description' => 'Rapat bentrok Pengkeima',
                'tanggal' => '2026-12-06',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'responsibility_acknowledgement' => '1',
            ])
            ->assertSessionHasErrors('tanggal');

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Notification::count());
    }

    public function test_booking_submission_rollback_via_endpoint_leaves_no_booking_or_notification(): void
    {
        $this->createRoom();
        $this->createUser('sppi@sekata.test', 'Biro SPPI', 'biro', 'admin');
        $ekraf = $this->createUser('ekraf@sekata.test', 'Bidang Ekraf');

        $shouldFail = true;
        Notification::creating(function () use (&$shouldFail): void {
            if ($shouldFail) {
                throw new RuntimeException('Simulasi gagal saat menyimpan notifikasi dalam transaksi.');
            }
        });

        try {
            $this->withoutExceptionHandling();
            $this->actingAs($ekraf)->post(route('booking.store'), [
                'pic_name' => 'Adis',
                'activity_description' => 'Rapat simulasi rollback',
                'tanggal' => '2026-12-07',
                'start_time' => '13:00',
                'end_time' => '15:00',
                'responsibility_acknowledgement' => '1',
            ]);
            $this->fail('Seharusnya transaksi melempar RuntimeException dan rollback.');
        } catch (RuntimeException) {
            // Diharapkan rollback otomatis oleh DB::transaction di BookingController::store
        } finally {
            $shouldFail = false;
        }

        $this->assertSame(0, Booking::count());
        $this->assertSame(0, Notification::count());
    }
}
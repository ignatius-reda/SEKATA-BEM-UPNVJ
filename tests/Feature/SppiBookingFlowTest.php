<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SppiBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function sppi(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'unit_name' => 'Biro SPPI',
            'unit_type' => 'biro',
        ]);
    }

    private function payload(): array
    {
        return [
            'pic_name' => 'PIC SPPI',
            'activity_description' => 'Rapat internal SPPI',
            'tanggal' => '2026-12-15',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'responsibility_acknowledgement' => '1',
        ];
    }

    public function test_sppi_can_submit_and_approve_its_own_booking(): void
    {
        $sppi = $this->sppi();
        Room::create(['name' => 'Sekretariat BEM UPNVJ']);

        $this->actingAs($sppi)
            ->post(route('booking.store'), $this->payload())
            ->assertRedirect(route('peminjaman.index'));

        $booking = Booking::sole();

        $this->assertSame($sppi->id, $booking->user_id);
        $this->assertSame('Biro SPPI', $booking->pic_division);
        $this->assertSame('Menunggu', $booking->status);

        // Pengaju tidak menerima notifikasi pengajuan baru miliknya sendiri.
        $this->assertDatabaseCount('notifications', 0);

        $this->get(route('admin.peminjaman.index'))
            ->assertOk()
            ->assertSee('Rapat internal SPPI');

        $this->get(route('peminjaman.show', $booking->id))
            ->assertOk()
            ->assertSee('Simpan keputusan');

        $this->patch(route('admin.peminjaman.decide', $booking->id), [
            'status' => 'Disetujui',
            'decision_reason' => '',
        ])->assertSessionHasErrors('decision_reason');

        $this->assertSame('Menunggu', $booking->fresh()->status);

        $this->patch(route('admin.peminjaman.decide', $booking->id), [
            'status' => 'Disetujui',
            'decision_reason' => 'Jadwal tersedia dan disetujui oleh SPPI.',
        ])->assertRedirect(route('peminjaman.show', $booking->id))
          ->assertSessionHasNoErrors();

        $booking->refresh();

        $this->assertSame('Disetujui', $booking->status);
        $this->assertSame(
            'Jadwal tersedia dan disetujui oleh SPPI.',
            $booking->decision_reason
        );
        $this->assertEquals($sppi->id, $booking->decided_by);
        $this->assertNotNull($booking->decided_at);

        // Pengaju menerima notifikasi setelah pengajuan disetujui.
     $this->assertDatabaseHas('notifications', [
      'user_id' => $sppi->id,
      'booking_id' => $booking->id,
      'type' => \App\Models\Notification::TYPE_BOOKING_APPROVED,
      ]);

        $this->get(route('admin.peminjaman.index'))
            ->assertOk()
            ->assertSee('Belum ada pengajuan yang perlu diperiksa.');
    }

    public function test_sppi_cannot_submit_overlapping_booking(): void
    {
        $sppi = $this->sppi();
        $room = Room::create(['name' => 'Sekretariat BEM UPNVJ']);

        Booking::create([
            'user_id' => $sppi->id,
            'room_id' => $room->id,
            'tanggal' => '2026-12-15',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'activity_description' => 'Agenda yang sudah ada',
            'pic_name' => 'PIC',
            'pic_division' => 'Biro SPPI',
            'status' => 'Menunggu',
        ]);

        $this->actingAs($sppi)
            ->post(route('booking.store'), $this->payload())
            ->assertSessionHasErrors('tanggal');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_biro_sppi_sees_booking_submission_link_in_sidebar(): void
    {
    $sppi = $this->sppi();

    $this->actingAs($sppi)
        ->get(route('booking.create'))
        ->assertOk()
        ->assertSee('Pengajuan Booking')
        ->assertSee(route('booking.create'));
    }
}
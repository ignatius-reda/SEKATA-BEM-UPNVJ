<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_shows_no_duration_when_dataset_is_empty(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.ringkasan.index'));

        $response->assertOk();
        $response->assertViewHas('totalBookings', 0);
        $response->assertViewHas('avgMinutes', null);
        $response->assertViewHas('minMinutes', null);
        $response->assertViewHas('maxMinutes', null);
        $response->assertSee('semua status pengajuan');
        $response->assertDontSee('menit');
    }

    public function test_summary_calculates_aggregates_and_counts_zero_booking_rooms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();
        $unit = User::where('role', 'unit')->firstOrFail();
        $mainRoom = Room::where('name', 'Sekretariat BEM UPNVJ')->firstOrFail();

        $emptyRoom = Room::create([
            'name' => 'Ruang Kosong Uji',
            'location' => 'Gedung Kegiatan Mahasiswa Lt. 2',
            'description' => 'Ruang uji tanpa pengajuan.',
        ]);

        $samples = [
            ['08:00:00', '09:00:00', 'Menunggu'],
            ['10:00:00', '11:30:00', 'Disetujui'],
            ['13:00:00', '16:00:00', 'Ditolak'],
        ];

        foreach ($samples as $index => [$start, $end, $status]) {
            Booking::create([
                'room_id' => $mainRoom->id,
                'user_id' => $unit->id,
                'tanggal' => '2026-12-10',
                'start_time' => $start,
                'end_time' => $end,
                'activity_description' => 'Uji ringkasan #' . ($index + 1),
                'pic_name' => 'PIC Uji',
                'pic_division' => $unit->unit_name,
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.ringkasan.index'));

        $response->assertOk();
        $response->assertViewHas('totalBookings', 3);
        $response->assertViewHas('avgMinutes', 110.0);
        $response->assertViewHas('minMinutes', 60);
        $response->assertViewHas('maxMinutes', 180);
        $response->assertViewHas('rooms', function ($rooms) use ($mainRoom, $emptyRoom) {
            $mainCount = $rooms->firstWhere('id', $mainRoom->id)?->bookings_count;
            $emptyCount = $rooms->firstWhere('id', $emptyRoom->id)?->bookings_count;

            return $mainCount === 3 && $emptyCount === 0;
        });

        $response->assertSee('110 menit');
        $response->assertSee('60 menit');
        $response->assertSee('180 menit');
        $response->assertSee('Ruang Kosong Uji');
    }

    public function test_regular_unit_and_guest_cannot_access_summary(): void
    {
        $this->seed(DatabaseSeeder::class);
        $unit = User::where('role', 'unit')->firstOrFail();

        $this->get(route('admin.ringkasan.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($unit)
            ->get(route('admin.ringkasan.index'))
            ->assertForbidden();
    }
}
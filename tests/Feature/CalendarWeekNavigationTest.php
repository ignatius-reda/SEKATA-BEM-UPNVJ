<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarWeekNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createTestUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'unit_name' => 'BEM Test',
            'unit_type' => 'bidang',
            'role' => 'unit',
        ], $attributes));
    }

    private function createTestBooking(User $owner): Booking
    {
        $room = Room::create([
            'name' => 'Ruang Test',
            'location' => 'Sekretariat',
            'description' => 'Ruang pengujian',
        ]);

        return Booking::create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'tanggal' => '2026-12-16',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'activity_description' => 'Rapat Program Kerja Test',
            'pic_name' => 'Pengurus Test',
            'pic_division' => 'Bidang Test',
            'status' => 'Menunggu',
            'decision_reason' => null,
            'inspection_note' => null,
            'decided_by' => null,
            'decided_at' => null,
        ]);
    }

    public function test_user_can_open_calendar_for_selected_week(): void
    {
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->get(route('jadwal.index', ['week' => '2026-12-16']));

        $response->assertOk()
            ->assertViewHas('weekStart', function ($weekStart) {
                return $weekStart->toDateString() === '2026-12-14';
            })
            ->assertViewHas('weekEnd', function ($weekEnd) {
                return $weekEnd->toDateString() === '2026-12-20';
            });
    }

    public function test_calendar_rejects_invalid_week_date(): void
    {
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->get(route('jadwal.index', ['week' => 'invalid-date']));

        $response->assertBadRequest();
    }

    public function test_agenda_mode_stays_active_when_navigating_between_weeks(): void
    {
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->get(route('jadwal.index', [
                'week' => '2026-12-16',
                'view' => 'agenda',
            ]));

        $response->assertOk()
            ->assertViewHas('view', 'agenda')
            ->assertSee('name="view" value="agenda"', false)
            ->assertSee(e(route('jadwal.index', [
                'week' => '2026-12-07',
                'view' => 'agenda',
            ])), false)
            ->assertSee(e(route('jadwal.index', [
                'week' => '2026-12-21',
                'view' => 'agenda',
            ])), false);
    }

    public function test_agenda_mode_stays_active_when_selecting_another_date(): void
    {
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->get(route('jadwal.index', [
                'week' => '2026-12-23',
                'view' => 'agenda',
            ]));

        $response->assertOk()
            ->assertViewHas('view', 'agenda')
            ->assertViewHas('weekStart', function ($weekStart) {
                return $weekStart->toDateString() === '2026-12-21';
            })
            ->assertSee('name="view" value="agenda"', false)
            ->assertSee('value="2026-12-23"', false);
    }

    public function test_booking_owner_can_see_detail_link_in_agenda_mode(): void
    {
        $owner = $this->createTestUser();
        $booking = $this->createTestBooking($owner);

        $response = $this->actingAs($owner)
            ->get(route('jadwal.index', [
                'week' => '2026-12-16',
                'view' => 'agenda',
            ]));

        $response->assertOk()
            ->assertSee('Lihat detail')
            ->assertSee(route('peminjaman.show', $booking->id), false);
    }

    public function test_admin_can_see_detail_link_for_another_units_booking_in_agenda_mode(): void
    {
        $owner = $this->createTestUser([
            'unit_name' => 'Bidang Pemilik',
        ]);

        $admin = $this->createTestUser([
            'name' => 'Admin SPPI',
            'unit_name' => 'SPPI BEM UPNVJ',
            'role' => 'admin',
        ]);

        $booking = $this->createTestBooking($owner);

        $response = $this->actingAs($admin)
            ->get(route('jadwal.index', [
                'week' => '2026-12-16',
                'view' => 'agenda',
            ]));

        $response->assertOk()
            ->assertSee('Lihat detail')
            ->assertSee(route('peminjaman.show', $booking->id), false);
    }

    public function test_other_unit_cannot_see_detail_link_for_another_units_booking_in_agenda_mode(): void
    {
        $owner = $this->createTestUser([
            'unit_name' => 'Bidang Pemilik',
        ]);

        $otherUser = $this->createTestUser([
            'unit_name' => 'Bidang Lain',
        ]);

        $booking = $this->createTestBooking($owner);

        $response = $this->actingAs($otherUser)
            ->get(route('jadwal.index', [
                'week' => '2026-12-16',
                'view' => 'agenda',
            ]));

        $response->assertOk()
            ->assertSee('Rapat Program Kerja Test')
            ->assertDontSee('Lihat detail')
            ->assertDontSee(route('peminjaman.show', $booking->id), false);
    }
}
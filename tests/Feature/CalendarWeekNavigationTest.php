<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarWeekNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function createTestUser(): User
    {
        return User::factory()->create([
            'unit_name' => 'BEM Test',
            'unit_type' => 'bidang',
            'role' => 'unit',
        ]);
    }

    public function test_user_can_open_calendar_for_selected_week(): void
    {
        $user = $this->createTestUser();

        $response = $this->actingAs($user)
            ->get(route('jadwal.index', ['week' => '2026-12-16']));

        $response->assertOk();

        $response->assertViewHas('weekStart', function ($weekStart) {
            return $weekStart->toDateString() === '2026-12-14';
        });

        $response->assertViewHas('weekEnd', function ($weekEnd) {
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
}
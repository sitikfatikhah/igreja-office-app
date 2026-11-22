<?php

namespace Tests\Feature;

use App\Filament\Resources\Attendances\Pages\CreateAttendance;
use App\Models\Attendance;
use App\Models\User;
use App\Services\SettingsService;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_in_is_saved_before_success_notification_is_sent(): void
    {
        (new SettingsService)->put([
            'attendance' => [
                'office_latitude' => -6.211197166367241,
                'office_longitude' => 106.56546102232565,
                'radius' => 200,
                'check_in_time' => '08:00',
                'working_hours_per_day' => 8,
            ],
        ]);

        $user = User::create([
            'name' => 'Attendance Tester',
            'email' => 'attendance-tester@example.com',
            'password' => bcrypt('password'),
            'nip' => '1234567890',
            'position' => 'Staff',
            'department' => 'IT',
            'compensation_id' => 0,
        ]);

        $this->actingAs($user);

        $page = new TestableCreateAttendance;
        $data = $page->mutateData([
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'latitude' => -6.211300,
            'longitude' => 106.565500,
            'location_name' => 'Office',
            'face_verified' => true,
            'verification_score' => 0.9901,
            'verification_method' => 'face_recognition',
        ]);

        $attendance = Attendance::create($data);
        $page->record = $attendance;
        $page->runAfterCreate();

        $attendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', today())
            ->first();

        $this->assertNotNull($attendance);
        $this->assertSame($user->nip, $attendance->nip);
        $this->assertSame($user->position, $attendance->position);
        $this->assertSame(-6.211300, (float) $attendance->check_in_latitude);
        $this->assertSame(106.565500, (float) $attendance->check_in_longitude);
        $this->assertSame('Office', $attendance->check_in_location_name);
        $this->assertSame(0.9901, $attendance->verification_score);
        $this->assertSame('face_recognition', $attendance->verification_method);
        $this->assertTrue($attendance->face_verified);
        $this->assertSame('present', $attendance->status);
        $this->assertNotNull($attendance->check_in);

        Notification::assertNotified('Check-in berhasil');
    }
}

class TestableCreateAttendance extends CreateAttendance
{
    public function mutateData(array $data): array
    {
        return $this->mutateFormDataBeforeCreate($data);
    }

    public function runAfterCreate(): void
    {
        $this->afterCreate();
    }
}

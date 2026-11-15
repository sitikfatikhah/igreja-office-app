<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_radius_is_200_meters(): void
    {
        $this->configureOfficeSettings();

        $this->assertSame(200.0, Attendance::officeRadius());
    }

    public function test_distance_calculation_returns_zero_for_same_coordinates(): void
    {
        $this->configureOfficeSettings();

        $latitude = Attendance::officeLatitude();
        $longitude = Attendance::officeLongitude();

        $distance = Attendance::calculateDistanceMeters($latitude, $longitude, $latitude, $longitude);

        $this->assertSame(0.0, $distance);
    }

    public function test_is_within_office_radius_returns_true_for_nearby_location(): void
    {
        $this->configureOfficeSettings();

        $this->assertTrue(Attendance::isWithinOfficeRadius(-6.211300, 106.565500));
    }

    public function test_is_within_office_radius_returns_false_for_far_location(): void
    {
        $this->configureOfficeSettings();

        $this->assertFalse(Attendance::isWithinOfficeRadius(-6.215000, 106.56546102232565));
    }

    private function configureOfficeSettings(): void
    {
        (new SettingsService)->put([
            'attendance' => [
                'office_latitude' => -6.211197166367241,
                'office_longitude' => 106.56546102232565,
                'radius' => 200,
            ],
        ]);
    }
}

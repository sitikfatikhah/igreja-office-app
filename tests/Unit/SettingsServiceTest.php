<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_scalar_values_as_json_documents(): void
    {
        $service = new SettingsService;

        $service->put([
            'general' => [
                'company_name' => 'IGreja Office',
            ],
            'attendance' => [
                'radius' => 200,
            ],
            'leave' => [
                'require_approval' => true,
            ],
        ]);

        $radiusSetting = Setting::query()->where('key', 'radius')->where('group', 'attendance')->first();
        $this->assertNotNull($radiusSetting);
        $this->assertSame(200, json_decode($radiusSetting->value, true));

        $approvalSetting = Setting::query()->where('key', 'require_approval')->where('group', 'leave')->first();
        $this->assertNotNull($approvalSetting);
        $this->assertTrue(json_decode($approvalSetting->value, true));
    }

    public function test_it_does_not_return_hardcoded_defaults_for_unconfigured_settings(): void
    {
        $service = new SettingsService;

        $this->assertSame([], $service->all());
    }

    public function test_it_rejects_use_of_a_required_setting_that_has_not_been_configured(): void
    {
        $service = new SettingsService;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Setting [attendance.radius] has not been configured. Configure it from Filament Settings before using this feature.'
        );

        $service->require('attendance.radius');
    }

    public function test_it_rejects_use_of_a_required_setting_saved_as_null(): void
    {
        $service = new SettingsService;

        $service->put([
            'attendance' => [
                'radius' => null,
            ],
        ]);

        $this->expectException(LogicException::class);
        $service->require('attendance.radius');
    }

    public function test_role_settings_are_persisted_with_the_selected_scope(): void
    {
        $service = new SettingsService;

        $service->putForRole('admin', [
            'attendance' => [
                'radius' => 300,
            ],
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'radius',
            'group' => 'attendance',
            'scope' => 'role',
            'role' => 'admin',
            'permission' => null,
            'value' => '300',
        ]);
    }

    public function test_permission_settings_are_persisted_with_the_selected_scope(): void
    {
        $service = new SettingsService;

        $service->putForPermission('manage_attendance', [
            'attendance' => [
                'radius' => 300,
            ],
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'radius',
            'group' => 'attendance',
            'scope' => 'permission',
            'role' => null,
            'permission' => 'manage_attendance',
            'value' => '300',
        ]);
    }
}

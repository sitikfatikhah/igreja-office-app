<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;

class AttendanceService
{
    /**
     * @return array{0: ?float, 1: ?float, 2: ?string}
     */
    public function parseCoordinates(array $data): array
    {
        $latitude = isset($data['latitude']) && $data['latitude'] !== '' && is_numeric($data['latitude'])
            ? (float) $data['latitude']
            : null;

        $longitude = isset($data['longitude']) && $data['longitude'] !== '' && is_numeric($data['longitude'])
            ? (float) $data['longitude']
            : null;

        $locationName = isset($data['location_name']) && $data['location_name'] !== ''
            ? (string) $data['location_name']
            : null;

        return [$latitude, $longitude, $locationName];
    }

    public function isCheckInLocationAllowed(?float $latitude, ?float $longitude): bool
    {
        if ($latitude === null || $longitude === null) {
            return false;
        }

        $distance = Attendance::calculateDistanceMeters(
            $latitude,
            $longitude,
            Attendance::officeLatitude(),
            Attendance::officeLongitude(),
        );

        return $distance <= Attendance::officeRadius();
    }

    public function getAttendanceToday(User $user): ?Attendance
    {
        return Attendance::query()
            ->whereBelongsTo($user)
            ->whereDate('date', today())
            ->first();
    }

    public function handleCheckOut(
        Attendance $attendance,
        ?float $latitude,
        ?float $longitude,
        ?string $locationName,
    ): Attendance {
        $attendance->update([
            'check_out' => now(),
            'check_out_latitude' => $latitude,
            'check_out_longitude' => $longitude,
            'check_out_location_name' => $locationName,
        ]);

        return $attendance->fresh();
    }

    public function prepareCheckInData(
        User $user,
        ?float $latitude,
        ?float $longitude,
        ?string $locationName,
        array $formState = [],
    ): array {
        return array_replace($formState, [
            'user_id' => $user->id,
            'nip' => $user->nip,
            'position' => $user->position,
            'date' => today()->toDateString(),
            'check_in' => now(),
            'check_in_latitude' => $latitude,
            'check_in_longitude' => $longitude,
            'check_in_location_name' => $locationName,
            'status' => 'present',
        ]);
    }
}

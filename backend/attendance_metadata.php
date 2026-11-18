<?php

function getKioskAttendanceMetadata(array $input): ?array
{
    $hasLatitude = array_key_exists('latitude', $input) && $input['latitude'] !== null;
    $hasLongitude = array_key_exists('longitude', $input) && $input['longitude'] !== null;
    $deviceIdentifier = $input['device_identifier'] ?? null;

    if ($hasLatitude !== $hasLongitude) {
        return null;
    }

    $metadata = [];

    if ($hasLatitude) {
        if (!is_numeric($input['latitude']) || !is_finite((float) $input['latitude']) ||
            (float) $input['latitude'] < -90 || (float) $input['latitude'] > 90 ||
            !is_numeric($input['longitude']) || !is_finite((float) $input['longitude']) ||
            (float) $input['longitude'] < -180 || (float) $input['longitude'] > 180) {
            return null;
        }

        $metadata['latitude'] = (float) $input['latitude'];
        $metadata['longitude'] = (float) $input['longitude'];
    }

    if ($deviceIdentifier !== null) {
        if (!is_string($deviceIdentifier) || strlen($deviceIdentifier) > 255) {
            return null;
        }

        $metadata['device_identifier'] = $deviceIdentifier;
    }

    return $metadata;
}

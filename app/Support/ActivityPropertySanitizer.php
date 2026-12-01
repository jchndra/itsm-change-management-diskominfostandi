<?php

namespace App\Support;

class ActivityPropertySanitizer
{
    private const FORBIDDEN = ['password', 'token', 'secret', 'remember'];

    /**
     * Hapus kunci (rekursif) yang namanya mengandung kata terlarang.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function sanitize(array $properties): array
    {
        $result = [];

        foreach ($properties as $key => $value) {
            if (self::isForbidden((string) $key)) {
                continue;
            }

            if (is_array($value)) {
                $result[$key] = self::sanitize($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function isForbidden(string $key): bool
    {
        $lower = strtolower($key);

        foreach (self::FORBIDDEN as $word) {
            if (str_contains($lower, $word)) {
                return true;
            }
        }

        return false;
    }
}

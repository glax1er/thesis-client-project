<?php

namespace App\Support;

class PhoneNumber
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $number = preg_replace('/[\s-]+/', '', $phone);

        if (preg_match('/^(?:0?9\d{9}|639\d{9}|\+639\d{9})$/', $number) !== 1) {
            return null;
        }

        if (str_starts_with($number, '+63')) {
            return $number;
        }

        if (str_starts_with($number, '63')) {
            return '+'.$number;
        }

        return '+63'.substr($number, -10);
    }
}

<?php

namespace App\Helpers;

class PhoneHelper
{
    public static function normalize(string $phone): string
    {
        // Hapus karakter selain angka
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        // Ubah awalan 0 menjadi 62
        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }

        // Jika langsung dimulai dengan 8, tambahkan 62
        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }

        return $cleaned;
    }
}

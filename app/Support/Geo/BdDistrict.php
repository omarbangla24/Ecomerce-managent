<?php
namespace App\Support\Geo;

class BdDistrict
{
    public static array $names = [
        'Dhaka','Chattogram','Cumilla','Gazipur','Narayanganj','Narsingdi','Mymensingh','Rajshahi',
        'Rangpur','Sylhet','Barishal','Khulna','Jashore','Bogura','Tangail','Kishoreganj','Noakhali',
        // ... প্রয়োজনমতো পূরণ করুন
    ];

    public static function detect(?string $address): ?string
    {
        if(!$address) return null;
        $hay = mb_strtolower($address);
        foreach (self::$names as $d) {
            if(str_contains($hay, mb_strtolower($d))) return $d;
        }
        return null;
    }
}

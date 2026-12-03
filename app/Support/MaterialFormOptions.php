<?php

namespace App\Support;

/**
 * Static reference data printed on the Material Registration Form.
 */
class MaterialFormOptions
{
    public const BASIC_UOMS = ['PC', 'PACK', 'CTN', 'L'];

    public const PLANTS = [
        'D100' => 'EMANL Head Office',
        'D110' => 'Agbara Reg. Office',
        'D111' => 'Lagos Depot',
        'D114' => 'Ibadan Depot',
        'D115' => 'Onitsha Depot',
        'D116' => 'Aba Depot',
        'D142' => 'Abuja Depot',
        'D143' => 'Kano Depot',
        'D144' => 'Sokoto Depot',
        'D145' => 'Gombe Depot',
    ];

    public const MATERIAL_TYPES = [
        'ZECO' => 'Ecom Trading Goods',
        'ZEDP' => 'EDP Equipts',
        'ZPUG' => 'Fuel & Gas',
        'ZNOV' => 'Non Valuated',
        'ZOFC' => 'Office Supplies',
        'ZPAC' => 'Packaging materials',
        'ZPAL' => 'Pallets',
        'ZPMO' => 'Promotional Items',
        'ZSPA' => 'Sparepart & Supplies',
        'ZTRA' => 'Trading Goods',
    ];

    public const STORAGE_LOCATIONS = [
        'D9' => 'Direct',
        'MF' => 'MT Food',
        'MN' => 'MT Non-Food',
        'ND' => 'Damage Non Food',
        'DF' => 'Damage Food',
        'PK' => 'Packaging',
        'RE' => 'Return',
        'TF' => 'Tmp Food',
        'TN' => 'Tmp NFood',
        'TR' => 'Trans. Charge',
        'GF' => 'General Food',
        'GN' => 'General Non Food',
        'EM' => 'Employee Charge',
    ];

    public const VENDORS = [
        'Eko Supreme - 200000' => 'Eko Supreme - 200000',
        'Eko Supreme - 206001' => 'Eko Supreme - 206001',
        'Primera Food - 200306' => 'Primera Food - 200306',
        'other' => 'Other (specify)',
    ];

    public const OTHER_VENDOR = 'other';

    public static function labels(array $options, ?array $codes): array
    {
        return collect($codes ?? [])
            ->map(fn ($code) => isset($options[$code]) ? $options[$code].' ('.$code.')' : $code)
            ->values()
            ->all();
    }
}

<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\LaptopModel;
use Illuminate\Database\Seeder;

/**
 * A first list of common laptops, with blank prices for the business team to fill in.
 * Existing models are left alone, but a deleted one is added again: switch models off instead of deleting them.
 */
class LaptopModelSeeder extends Seeder
{
    /** The processor is a separate question, so it is only named where it tells two designs apart. */
    private const MODELS = [
        'Dell' => [
            'Latitude 5400', 'Latitude 5410', 'Latitude 5420', 'Latitude 5430', 'Latitude 7400',
            'Latitude 7410', 'Latitude 7420', 'Latitude 7430', 'XPS 13 9310', 'Inspiron 15 3511',
        ],
        'HP' => [
            'EliteBook 830 G7', 'EliteBook 840 G5', 'EliteBook 840 G6', 'EliteBook 840 G7', 'EliteBook 840 G8',
            'EliteBook x360 1030 G4', 'ProBook 440 G8', 'ProBook 450 G7', 'ProBook 450 G8', 'ZBook Firefly 14 G8',
        ],
        'Lenovo' => [
            'ThinkPad T480', 'ThinkPad T490', 'ThinkPad T14 Gen 1', 'ThinkPad T14 Gen 2', 'ThinkPad X1 Carbon Gen 7',
            'ThinkPad X1 Carbon Gen 8', 'ThinkPad X1 Carbon Gen 9', 'ThinkPad L14 Gen 1', 'ThinkPad E14 Gen 2', 'IdeaPad 3 15ITL6',
        ],
        'Apple' => [
            'MacBook Air 13-inch (2020)', 'MacBook Air 13-inch (M2, 2022)', 'MacBook Air 15-inch (M2, 2023)', 'MacBook Air 13-inch (M3, 2024)',
            'MacBook Pro 13-inch (2020)', 'MacBook Pro 13-inch (M2, 2022)', 'MacBook Pro 14-inch (2021)', 'MacBook Pro 14-inch (2023)',
            'MacBook Pro 16-inch (2019)', 'MacBook Pro 16-inch (2021)',
        ],
    ];

    public function run(): void
    {
        foreach (self::MODELS as $brandName => $names) {
            $brand = Brand::firstOrCreate(['name' => $brandName]);
            foreach ($names as $name) {
                LaptopModel::firstOrCreate(['brand_id' => $brand->id, 'name' => $name]);
            }
        }
    }
}

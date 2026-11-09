<?php

namespace Database\Seeders;

use Botble\Location\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            [
                'name' => 'UAE',
                'code' => 'ae',
                'link' => 'https://ae.ahmedalmaghribi.com',
                'order' => 1,
                'is_default' => 1,
                'status' => 'published',
            ],
            [
                'name' => 'OMAN',
                'code' => 'om',
                'link' => 'https://om.ahmedalmaghribi.com',
                'order' => 2,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'KSA',
                'code' => 'ksa',
                'link' => 'https://ksa.ahmedalmaghribi.com',
                'order' => 3,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'BAHRAIN',
                'code' => 'bh',
                'link' => 'https://bh.ahmedalmaghribi.com',
                'order' => 4,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'KUWAIT',
                'code' => 'kw',
                'link' => 'https://kw.ahmedalmaghribi.com',
                'order' => 5,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'QATAR',
                'code' => 'qa',
                'link' => 'https://qa.ahmedalmaghribi.com',
                'order' => 6,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'INDIA',
                'code' => 'in',
                'link' => 'https://www.ahmedalmaghribi.co.in',
                'order' => 7,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'USA',
                'code' => 'us',
                'link' => 'https://www.ahmedalmaghribi.us',
                'order' => 8,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'UK',
                'code' => 'uk',
                'link' => 'https://www.ahmedalmaghribi.uk',
                'order' => 9,
                'is_default' => 0,
                'status' => 'published',
            ],
            [
                'name' => 'CANADA',
                'code' => 'ca',
                'link' => 'https://ahmedalmaghribi.ca',
                'order' => 10,
                'is_default' => 0,
                'status' => 'published',
            ],
        ];

        foreach ($countries as $country) {
            Country::query()->updateOrCreate(
                ['name' => $country['name']],
                $country
            );
        }
    }
}

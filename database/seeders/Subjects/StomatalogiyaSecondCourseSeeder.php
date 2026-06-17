<?php

namespace Database\Seeders\Subjects;

class StomatalogiyaSecondCourseSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('stomatalogiya', 'Kunduzgi', 2, [
            ['name' => "O'zbekistonning eng yangi tarixi", 'credit' => 4],
            ['name' => 'Lotin tili va tibbiy terminologiya', 'credit' => 2],
            ['name' => 'Malakaviy amaliyot', 'credit' => 2],
            ['name' => 'Stomatologiyaga kirish', 'credit' => 3],
            ['name' => 'Preklinik restavratsion stomatologiya', 'credit' => 5],
            ['name' => 'Odam anatomiyasi', 'credit' => 4],
            ['name' => "O'zbek tilining sohada qo'llanilishi", 'credit' => 2],
            ['name' => "O'zbek (rus) tili", 'credit' => 2],
            ['name' => 'Tibbiy va biologik fizika', 'credit' => 2],
            ['name' => 'Tibbiyotda axborot texnologiyalari', 'credit' => 2],
            ['name' => 'Tibbiy biologiya', 'credit' => 2],
            ['name' => "Fiziologiy-yuz -jag' soxasi fiziologiyasi", 'credit' => 4],
            ['name' => 'Ortopedik stomatologiya propedivtikasi', 'credit' => 4],
            ['name' => 'Tibbiy kimyo. Biologik kimyo', 'credit' => 4],
            ['name' => 'Falsafa', 'credit' => 4],
            ['name' => 'Tibbiyotda xorijiy til', 'credit' => 2],
            ['name' => 'Gistologiya, sitologiya va embriologiy', 'credit' => 3],
        ]);
    }
}

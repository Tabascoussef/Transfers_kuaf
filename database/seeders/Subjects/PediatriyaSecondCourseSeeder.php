<?php

namespace Database\Seeders\Subjects;

class PediatriyaSecondCourseSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('pediatriya', 'Kunduzgi', 2, [
            ['name' => "O'zbekistonning eng yangi tarixi", 'credit' => 4],
            ['name' => 'Falsafa', 'credit' => 4],
            ['name' => 'Tibbiyot kasbiga kirish', 'credit' => 4],
            ['name' => 'Lotin tili va tibbiy terminologiya', 'credit' => 4],
            ['name' => 'Odam anatomiyasi', 'credit' => 4],
            ['name' => "O'zbek (rus) tili", 'credit' => 2],
            ['name' => "O'zbek tilining sohada qo'llanilishi", 'credit' => 2],
            ['name' => 'Tibbiyotda axborot texnologiyalari', 'credit' => 4],
            ['name' => "O'quv tanishuv amaliyoti", 'credit' => 2],
            ['name' => 'Tibbiyotda xorijiy til', 'credit' => 4],
            ['name' => 'Gistologiya, sitologiya, embriologiya', 'credit' => 4],
            ['name' => 'Tibbiy biologiya. Umumiy genetika', 'credit' => 6],
            ['name' => 'Tibbiy kimyo', 'credit' => 6],
            ['name' => 'Tibbiy va biologik fizika', 'credit' => 4],
        ]);
    }
}

<?php

namespace Database\Seeders\Subjects;

class DavolashIshi1KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Davolash ishi', 'Kunduzgi', 2, [
            ['name' => 'O‘zbekistonning eng yangi tarixi', 'credit' => 4],
            ['name' => 'Tibbiyotda xorijiy til', 'credit' => 4],
            ['name' => 'Tibbiy kimyo', 'credit' => 6],
            ['name' => 'Odam anatomiyasi', 'credit' => 4],
            ['name' => 'Tibbiyot kasbiga kirish', 'credit' => 4],
            ['name' => 'Tibbiy biologiya. Umumiy genetika', 'credit' => 6],
            ['name' => 'Malakaviy amaliyot', 'credit' => 2],
            ['name' => 'Falsafa', 'credit' => 4],
            ['name' => 'Tibbiy va biologik fizika', 'credit' => 4],
            ['name' => 'Lotin tili va tibbiy terminologiya', 'credit' => 4],
            ['name' => 'Tibbiyotda axborot texnologiyalari', 'credit' => 4],
            ['name' => 'Gistologiya, sitologiya, embriologiya', 'credit' => 4],
            ['name' => 'O‘zbek (rus tili)', 'credit' => 4],
        ]);
    }
}

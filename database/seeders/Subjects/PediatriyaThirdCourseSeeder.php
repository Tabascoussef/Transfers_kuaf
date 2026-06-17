<?php

namespace Database\Seeders\Subjects;

class PediatriyaThirdCourseSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('pediatriya', 'Kunduzgi', 3, [
            ['name' => "O'zbekistonning eng yangi tarixi", 'credit' => 4],
            ['name' => 'Falsafa', 'credit' => 4],
            ['name' => 'Odam anatomiyasi', 'credit' => 4],
            ['name' => 'Tibbiyot kasbiga kirish', 'credit' => 4],
            ['name' => 'Lotin tili va tibbiy terminologiya', 'credit' => 4],
            ['name' => 'Tibbiy va biologik fizika. Tibbiyotda axborot texnologiyalari', 'credit' => 4],
            ['name' => 'Malakaviy amaliyot', 'credit' => 3],
            ['name' => "O'zbek (rus) tili. Tibbiyotda xorijiy til", 'credit' => 4],
            ['name' => 'Tibbiy kimyo', 'credit' => 6],
            ['name' => 'Tibbiy biologiya. Umumiy genetika', 'credit' => 6],
            ['name' => 'Gistologiya, sitologiya, embriologiya', 'credit' => 4],
            ['name' => 'Biokimyo', 'credit' => 4],
            ['name' => 'Psixologiya', 'credit' => 4],
            ['name' => 'Valeologiya', 'credit' => 3],
            ['name' => 'Normal fiziologiya', 'credit' => 4],
            ['name' => 'Mikrobiologiya, virusologiya, immunologiya', 'credit' => 4],
            ['name' => 'Dinshunoslik', 'credit' => 4],
            ['name' => 'Bioetika', 'credit' => 5],
            ['name' => 'Gigiena, harbiy gigiena. Tibbiy ekologiya', 'credit' => 6],
        ]);
    }
}

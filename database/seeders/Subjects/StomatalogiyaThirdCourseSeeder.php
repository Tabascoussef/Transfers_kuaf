<?php

namespace Database\Seeders\Subjects;

class StomatalogiyaThirdCourseSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('stomatalogiya', 'Kunduzgi', 3, [
            ['name' => "O'zbekistonning eng yangi tarixi", 'credit' => 4],
            ['name' => 'Odam anatomiyasi', 'credit' => 3],
            ['name' => 'Lotin tili va tibbiy terminologiya', 'credit' => 2],
            ['name' => 'Tibbiy va biologik fizika. Tibbiyotda axborot texnologiyalari', 'credit' => 4],
            ['name' => "O'zbek (rus tili)", 'credit' => 4],
            ['name' => 'Malakaviy amaliyot', 'credit' => 2],
            ['name' => 'Tibbiy biologiya. Gistologiya, sitologiya va embriologiya', 'credit' => 3],
            ['name' => 'Stomatologiyaga kirish', 'credit' => 3],
            ['name' => 'Preklinik restavratsion stomatologiya', 'credit' => 5],
            ['name' => 'Falsafa', 'credit' => 4],
            ['name' => "Fiziologiy-yuz -jag' soxasi fiziologiyasi", 'credit' => 4],
            ['name' => 'Ortopedik stomatologiya propedivtikasi', 'credit' => 6],
            ['name' => 'Tibbiy kimyo. Biologik kimyo', 'credit' => 4],
            ['name' => 'Dinshunoslik', 'credit' => 4],
            ['name' => 'Gigiyena. Tibbiy ekologiya', 'credit' => 4],
            ['name' => "Jamoat salomatligi va sog‘liqni tashkil etish.", 'credit' => 4],
            ['name' => 'Klinik restavratsion stomatologiya', 'credit' => 6],
            ['name' => 'Stomatlogik xizmatni tashkillashtirish', 'credit' => 2],
            ['name' => 'Klinik anatomiya', 'credit' => 4],
            ['name' => 'Patologik fiziologiya', 'credit' => 4],
            ['name' => 'Patologik anatomiya', 'credit' => 4],
            ['name' => 'Mikrobiologiya, virusologiya, immunologiya', 'credit' => 4],
            ['name' => 'Stomatologiyada xamshiralik ishi', 'credit' => 2],
        ]);
    }
}

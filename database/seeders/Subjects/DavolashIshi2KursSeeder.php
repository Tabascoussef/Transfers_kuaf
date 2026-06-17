<?php

namespace Database\Seeders\Subjects;

class DavolashIshi2KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Davolash ishi', 'Kunduzgi', 3, [
            ['name' => 'Odam anatomiyasi', 'credit' => 4],
            ['name' => 'Gistologiya, sitologiya, embriologiya', 'credit' => 4],
            ['name' => 'Normal fiziologiya', 'credit' => 4],
            ['name' => 'Biokimyo', 'credit' => 4],
            ['name' => 'Mikrobiologiya, virusologiya immunologiya', 'credit' => 4],
            ['name' => 'Psixologiya', 'credit' => 4],
            ['name' => 'Valeologiya', 'credit' => 3],
            ['name' => 'Ishlab chiqarish amaliyoti', 'credit' => 3],
            ['name' => 'Dinshunoslik', 'credit' => 4],
            ['name' => 'Bioetika', 'credit' => 5],
            ['name' => 'Gigiyena, harbiy gigiyena. Tibbiy ekologiya', 'credit' => 6],
        ]);
    }
}

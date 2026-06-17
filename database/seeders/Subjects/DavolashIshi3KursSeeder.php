<?php

namespace Database\Seeders\Subjects;

class DavolashIshi3KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Davolash ishi', 'Kunduzgi', 4, [
            // 5-semestr
            ['name' => 'Farmakologiya', 'credit' => 3.0, 'semester' => 5],
            ['name' => 'Ishlab chiqarish amaliyoti', 'credit' => 2.0, 'semester' => 5],
            ['name' => 'Klinik anatomiya (Operativ jarrohlik va topografik anatomiya)', 'credit' => 4.0, 'semester' => 5],
            ['name' => 'Patologik anatomiya', 'credit' => 3.0, 'semester' => 5],
            ['name' => 'Patologik fiziologiya', 'credit' => 3.0, 'semester' => 5],
            ['name' => 'Ichki kasalliklar propedevtikasi', 'credit' => 4.0, 'semester' => 5],
            ['name' => 'Bolalar kasalliklari propedevtikasi', 'credit' => 3.0, 'semester' => 5],
            ['name' => 'Umumiy xirurgiya', 'credit' => 3.0, 'semester' => 5],
            ['name' => 'Fitoterapiya va integrativ tibbiyot asoslar', 'credit' => 5.0, 'semester' => 5],

            // 6-semestr
            ['name' => 'Farmakologiya', 'credit' => 3.0, 'semester' => 6],
            ['name' => 'Ishlab chiqarish amaliyoti', 'credit' => 2.0, 'semester' => 6],
            ['name' => 'Patologik anatomiya', 'credit' => 3.0, 'semester' => 6],
            ['name' => 'Patologik fiziologiya', 'credit' => 3.0, 'semester' => 6],
            ['name' => 'Ichki kasalliklar propedevtikasi', 'credit' => 4.0, 'semester' => 6],
            ['name' => 'Bolalar kasalliklari propedevtikasi', 'credit' => 3.0, 'semester' => 6],
            ['name' => 'Umumiy xirurgiya', 'credit' => 3.0, 'semester' => 6],
            ['name' => 'Jamoat salomatligi. Marketing, menejment', 'credit' => 6.0, 'semester' => 6],
            ['name' => 'EKG asoslari', 'credit' => 3.0, 'semester' => 6],
        ]);
    }
}

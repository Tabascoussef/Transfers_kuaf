<?php

namespace Database\Seeders\Subjects;

class Farmatsiya2KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Farmatsiya', 'Kunduzgi', 3, [
            ['name' => 'Malakaviy amaliyot', 'credit' => 3.0],
            ['name' => 'Mikrobiologiya', 'credit' => 4.0],
            ['name' => 'Fizik va kolloid kimyo 1,2', 'credit' => 4.0],
            ['name' => 'Analitik kimyo 1,2', 'credit' => 4.0],
            ['name' => 'Organik kimyo 1,2', 'credit' => 4.0],
            ['name' => 'Farmasevtik botanika', 'credit' => 4.0],
            ['name' => 'Farmasevtika ishini tashkil qilish 1,2', 'credit' => 5.0],
            ['name' => 'Odam fiziologiyasi', 'credit' => 4.0],
            ['name' => 'Patologiya', 'credit' => 4.0],
            ['name' => 'Bioetika', 'credit' => 3.0],
        ]);
    }
}

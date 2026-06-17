<?php

namespace Database\Seeders\Subjects;

class Farmatsiya3KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Farmatsiya', 'Kunduzgi', 4, [
            ['name' => 'Malakaviy amaliyot', 'credit' => 3.0],
            ['name' => 'Biologik kimyo', 'credit' => 3.0],
            ['name' => 'Organik sintez', 'credit' => 3.0],
            ['name' => 'Farmakognoziya', 'credit' => 6.0],
            ['name' => 'Farmasevtik kimyo', 'credit' => 6.0],
            ['name' => 'Farmasevtik texnologiya', 'credit' => 6.0],
            ['name' => 'Farmasevtik bioetika', 'credit' => 4.0],
            ['name' => 'Dorixonada ish yuritish', 'credit' => 3.0],
        ]);
    }
}

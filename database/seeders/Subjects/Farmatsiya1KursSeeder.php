<?php

namespace Database\Seeders\Subjects;

class Farmatsiya1KursSeeder extends BaseSubjectCourseSeeder
{
    public function run(): void
    {
        $this->seedCourse('Farmatsiya', 'Kunduzgi', 2, [
            ['name' => 'O‘zbekistonning eng yangi tarixi', 'credit' => 4.0],
            ['name' => 'O‘zbek (rus) tili.', 'credit' => 4.0],
            ['name' => 'Malakaviy amaliyot', 'credit' => 2.0],
            ['name' => 'Lotin tili va farmasevtik terminologiya asoslari', 'credit' => 4.0],
            ['name' => 'Odam anatomiyasi. Normal fiziologiya', 'credit' => 4.0],
            ['name' => 'Ekologiya va gigiyena', 'credit' => 4.0],
            ['name' => 'Noorganik kimyo 1,2', 'credit' => 4.0],
            ['name' => 'Tibbiyotda axborot texnologiyalari. Jarayonlarni matematik modellashtirish', 'credit' => 4.0],
            ['name' => 'Tibbiyotda xorijiy til', 'credit' => 4.0],
            ['name' => 'Dinshunoslik', 'credit' => 4.0],
            ['name' => 'Matematika va matematik statistika', 'credit' => 4.0],
            ['name' => 'Falsafa', 'credit' => 4.0],
            ['name' => 'Fizika', 'credit' => 4.0],
            ['name' => 'Mutaxassislikka kirish', 'credit' => 4.0],
        ]);
    }
}

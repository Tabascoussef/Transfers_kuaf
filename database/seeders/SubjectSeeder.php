<?php

namespace Database\Seeders;

use App\Models\Subject;
use Database\Seeders\Subjects\DavolashIshi1KursSeeder;
use Database\Seeders\Subjects\DavolashIshi2KursSeeder;
use Database\Seeders\Subjects\DavolashIshi3KursSeeder;
use Database\Seeders\Subjects\Farmatsiya1KursSeeder;
use Database\Seeders\Subjects\Farmatsiya2KursSeeder;
use Database\Seeders\Subjects\Farmatsiya3KursSeeder;
use Database\Seeders\Subjects\PediatriyaFourthCourseSeeder;
use Database\Seeders\Subjects\PediatriyaSecondCourseSeeder;
use Database\Seeders\Subjects\PediatriyaThirdCourseSeeder;
use Database\Seeders\Subjects\StomatalogiyaSecondCourseSeeder;
use Database\Seeders\Subjects\StomatalogiyaThirdCourseSeeder;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Subject::query()->delete();

        $this->call([
            DavolashIshi1KursSeeder::class,
            DavolashIshi2KursSeeder::class,
            DavolashIshi3KursSeeder::class,
            Farmatsiya1KursSeeder::class,
            Farmatsiya2KursSeeder::class,
            Farmatsiya3KursSeeder::class,
            PediatriyaSecondCourseSeeder::class,
            PediatriyaThirdCourseSeeder::class,
            PediatriyaFourthCourseSeeder::class,
            StomatalogiyaSecondCourseSeeder::class,
            StomatalogiyaThirdCourseSeeder::class,
        ]);
    }
}

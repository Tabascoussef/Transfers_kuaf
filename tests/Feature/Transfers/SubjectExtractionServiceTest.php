<?php

use App\Services\Transfers\SubjectExtractionService;

test('it extracts only clean subject names from transcript text', function () {
    $service = app(SubjectExtractionService::class);

    $text = <<<'TEXT'
Qo'qon universiteti Andijon filiali
F.I.Sh.: Valijonov Vali
Fakultet: Tibbiyot
Yo'nalish: Davolash ishi
1-semestr
Fan nomi / Name of course
1 O'zbekistonning eng yangi tarixi / History of Uzbekistan 4 95
2 Tibbiy biologiya / Medical biology 6 95
3 Matematika I / Mathematics I 4 90
2-semestr
4 Odam anatomiyasi / Human anatomy 6 88
5 Odam anatomiyasi / Human anatomy 6 91
GPA: 3.8
Imzo
TEXT;

    expect($service->extractStudentData($text))->toBe([
        'name' => 'Valijonov Vali',
        'faculty' => 'Tibbiyot',
        'major' => 'Davolash ishi',
    ]);

    expect($service->extractSubjectsFromText($text))->toBe([
        "o'zbekistonning eng yangi tarixi",
        'tibbiy biologiya',
        'matematika 1',
        'odam anatomiyasi',
        'odam anatomiyasi',
    ]);
});

test('it extracts student data and subjects from bilingual transcript format', function () {
    $service = app(SubjectExtractionService::class);

    $text = <<<'TEXT'
Qo'qon universiteti Andijon filiali
AKADEMIK MA’LUMOTNOMA
Transcript of Academic Records
Qayd raqami / Reg. Number: O'R 01/01 Berilgan sanasi / Given date: 19.03.2026
Ta’lim oluvchi F.I.Sh. / Full name: BEKMURODOVA NAMUNAXON ULUG‘BEK QIZI
Tug‘ilgan sanasi / Date of birth: 05.02.2005
Akademik daraja / Academic degree: Bakalavr / Bachelor
Fakultet / College: Tibbiyot fakulteti /
Yo‘nalish / Major: 60910200 - Davolash ishi / 60910200 - General medicine
O‘qishga qabul qilingan sana / Date of admission: 2023
Ta’lim oluvchining maqomi / Student status: Talaba / Student
1-semestr
1 O‘zbekistonning eng yangi tarixi / The latest history of Uzbekistan 120 / 4 95 / 5
2 Tibbiyotda xorijiy til / Foreign language in medicine 120 / 4 84 / 4
3 Tibbiy biologiya. Umumiy genetika / Medical biology. General genetics 180 / 6 95 / 5
4 Tibbiy kimyo / Medicinal chemistry 180 / 6 90 / 5
5 Odam anatomiyasi / Human anatomy 120 / 4 71 / 4
2-semestr
10 Tibbiy va biologik fizika / Medical and biological physics 120 / 4 90 / 5
11 Lotin tili va tibbiy terminologiya / Latin and medical terminology 120 / 4 83 / 4
12 Tibbiyotda axborot texnologiyalari / Information technology in medicine 120 / 4 88 / 4
Baholash tizimi / Grading system comparison:
5 = 90.00 - 100.00
Tasdiqlayman
TEXT;

    expect($service->extractStudentData($text))->toBe([
        'name' => "BEKMURODOVA NAMUNAXON ULUG'BEK QIZI",
        'faculty' => 'Tibbiyot fakulteti',
        'major' => '60910200 - Davolash ishi',
    ]);

    expect($service->extractSubjectsFromText($text))->toBe([
        "o'zbekistonning eng yangi tarixi",
        'tibbiyotda xorijiy til',
        'tibbiy biologiya umumiy genetika',
        'tibbiy kimyo',
        'odam anatomiyasi',
        'tibbiy va biologik fizika',
        'lotin tili va tibbiy terminologiya',
        'tibbiyotda axborot texnologiyalari',
    ]);
});

test('it extracts multi line subject rows from detailed medical transcript format', function () {
    $service = app(SubjectExtractionService::class);

    $text = <<<'TEXT'
Ta’lim oluvchi F.I.Sh. / Full name: KARIMOV O‘TKIRBEK RAXIMJON O‘G‘LI
Fakultet / College: Tibbiyot fakulteti /
Yo‘nalish / Major: 60910200 - Davolash ishi / 60910200 - General medicine
1-semestr
1 O‘zbekistonning eng yangi tarixi / The latest history of Uzbekistan 120 / 4 95 / 5
2 Tibbiyotda xorijiy til / Foreign language in medicine 120 / 4 84 / 4
3 Tibbiy biologiya. Umumiy genetika / Medical biology. General genetics 180 / 6 95 / 5
4 Tibbiy kimyo / Medicinal chemistry 180 / 6 90 / 5
5 Odam anatomiyasi / Human anatomy 120 / 4 71 / 4
2-semestr
14 Gistologiya, sitologiya, embriologiya / Histology, cytology, embryology 120 / 4 90 / 5
3-semestr
19 Mikrobiologiya, virusologiya immunologiya / Microbiology, Virology and Immunology 120 / 4 77 / 4
4-semestr
28 Gigiyena, harbiy gigiyena. Tibbiy ekologiya / Hygiene, military hygiene. Medical ecology 180 / 6 80 / 4
5-semestr
31 Klinik anatomiya (Operativ jarrohlik va topografik anatomiya) / Clinical Anatomy (Operative
surgery and topographic anatomy) 120 / 4 84 / 4
39 Ishlab chiqarish amaliyoti / Production practice 60 / 2 0 / 0
Baholash tizimi / Grading system comparison:
TEXT;

    expect($service->extractSubjectsFromText($text))->toBe([
        "o'zbekistonning eng yangi tarixi",
        'tibbiyotda xorijiy til',
        'tibbiy biologiya umumiy genetika',
        'tibbiy kimyo',
        'odam anatomiyasi',
        'gistologiya sitologiya embriologiya',
        'mikrobiologiya virusologiya immunologiya',
        'gigiyena harbiy gigiyena tibbiy ekologiya',
        'klinik anatomiya operativ jarrohlik va topografik anatomiya',
        'ishlab chiqarish amaliyoti',
    ]);
});

test('it extracts transcript rows from every semester in the pdf', function () {
    $service = app(SubjectExtractionService::class);

    $text = <<<'TEXT'
1-semestr
1 O‘zbekistonning eng yangi tarixi / The latest history of Uzbekistan 120 / 4 95 / 5
2 Tibbiyotda xorijiy til / Foreign language in medicine 120 / 4 84 / 4
3 Tibbiy biologiya. Umumiy genetika / Medical biology. General genetics 180 / 6 95 / 5
4 Tibbiy kimyo / Medicinal chemistry 180 / 6 90 / 5
5 Odam anatomiyasi / Human anatomy 120 / 4 71 / 4
6 Tibbiyot kasbiga kirish / Entering the medical profession 120 / 4 91 / 5
7 Malakaviy amaliyot / Professional Practice 60 / 2 95 / 5
2-semestr
8 Falsafa / Philosophy 120 / 4 81 / 4
9 O‘zbek (rus tili) / Uzbek (Russian language) 120 / 4 67 / 3
10 Tibbiy va biologik fizika / Medical and biological physics 120 / 4 90 / 5
11 Lotin tili va tibbiy terminologiya / Latin and medical terminology 120 / 4 83 / 4
12 Tibbiyotda axborot texnologiyalari / Information technology in medicine 120 / 4 88 / 4
13 Odam anatomiyasi / Human anatomy 120 / 4 78 / 4
14 Gistologiya, sitologiya, embriologiya / Histology, cytology, embryology 120 / 4 90 / 5
15 Malakaviy amaliyot / Professional Practice 60 / 2 95 / 5
3-semestr
16 Odam anatomiyasi / Human anatomy 120 / 4 68 / 3
17 Gistologiya, sitologiya, embriologiya / Histology, cytology, embryology 120 / 4 73 / 4
18 Biokimyo / Biochemistry 120 / 4 70 / 4
19 Mikrobiologiya, virusologiya immunologiya / Microbiology, Virology and Immunology 120 / 4 77 / 4
20 Normal fiziologiya / Normal physiology 120 / 4 73 / 4
21 Psixologiya / Psychology 120 / 4 75 / 4
22 Valeologiya / Valeology 90 / 3 86 / 4
23 Ishlab chiqarish amaliyoti / Production practice 90 / 3 90 / 5
4-semestr
24 Dinshunoslik / Religious studies 120 / 4 85 / 4
5-semestr
25 Farmakologiya / Pharmacology 180 / 6 92 / 5
26 Patologik anatomiya / Pathological anatomy 120 / 4 80 / 4
TEXT;

    expect($service->extractSubjectsFromText($text, 2))->toBe([
        "o'zbekistonning eng yangi tarixi",
        'tibbiyotda xorijiy til',
        'tibbiy biologiya umumiy genetika',
        'tibbiy kimyo',
        'odam anatomiyasi',
        'tibbiyot kasbiga kirish',
        'malakaviy amaliyot',
        'falsafa',
        "o'zbek rus tili",
        'tibbiy va biologik fizika',
        'lotin tili va tibbiy terminologiya',
        'tibbiyotda axborot texnologiyalari',
        'odam anatomiyasi',
        'gistologiya sitologiya embriologiya',
        'malakaviy amaliyot',
        'odam anatomiyasi',
        'gistologiya sitologiya embriologiya',
        'biokimyo',
        'mikrobiologiya virusologiya immunologiya',
        'normal fiziologiya',
        'psixologiya',
        'valeologiya',
        'ishlab chiqarish amaliyoti',
        'dinshunoslik',
        'farmakologiya',
        'patologik anatomiya',
    ]);
});

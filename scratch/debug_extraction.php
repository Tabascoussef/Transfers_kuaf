<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\Transfers\SubjectExtractionService;

$text = "
3-semestr
 Odam anatomiyasi / Human anatomy 120 / 4 68 / 3
17 Gistologiya, sitologiya, embriologiya / Histology, cytology, embryology 120 / 4 73 / 4
18 Biokimyo / Biochemistry 120 / 4 70 / 4
19 Mikrobiologiya, virusologiya immunologiya / Microbiology, Virology and Immunology 120 / 4 77 / 4
20 Normal fiziologiya / Normal physiology 120 / 4 73 / 4
21 Psixologiya / Psychology 120 / 4 75 / 4
22 Valeologiya / Valeology 90 / 3 86 / 4
23 Ishlab chiqarish amaliyoti / Production practice 90 / 3 90 / 5
4-semestr
24 Dinshunoslik / Religious studies 120 / 4 85 / 4
N Fan nomi / Name of course Yuklama / Kredit
(Acload/ Credit)
Ball / Baho
(Score/Grade)
25 Biokimyo / Biochemistry 120 / 4 80 / 4
26 Normal fiziologiya / Normal physiology 120 / 4 85 / 4
27 Mikrobiologiya, virusologiya immunologiya / Microbiology, Virology and Immunology 120 / 4 85 / 4
28 Gigiyena, harbiy gigiyena. Tibbiy ekologiya / Hygiene, military hygiene. Medical ecology 180 / 6 80 / 4
29 Bioetika / Bioethics 150 / 5 82 / 4
30 Ishlab chiqarish amaliyoti / Production practice 90 / 3 83 / 4
";

$service = app(SubjectExtractionService::class);
$result = $service->extractSubjectsBySemesterFromText($text);

echo "Extracted by semester:\n";
print_r($result);

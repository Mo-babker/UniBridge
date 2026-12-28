<?php
// Nominal duration excluding language preparation. Local exceptions take priority.
function ubProgramYears(string $name, int $id): int {
    static $stored,$exceptions;
    if ($stored===null && function_exists('baglan')) {
        $stored=baglan()->query('SELECT department_id,years_count FROM program_durations')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    if(isset($stored[$id]))return (int)$stored[$id];
    $exceptions ??= require __DIR__.'/../config/program-years.php';
    if (isset($exceptions[$id]) && in_array($exceptions[$id],[2,3,4,5,6],true)) return $exceptions[$id];
    $name = strtr(trim($name), ['İ'=>'i','ı'=>'i']);
    if (preg_match('/\b(ön\s*lisans|associate degree)\b/iu',$name)) return 2;
    $name = trim(preg_replace('/\s*(?:\([^)]*\)|fakültesi|programi|bölümü)\s*$/iu','',preg_replace('/\s*\([^)]*\)\s*$/u','',$name)));
    if (preg_match('/^(?:tip|medicine|human medicine|faculty of medicine)$/iu',$name)) return 6;
    if (preg_match('/^(?:diş\s*hekimliği|dentistry|dental medicine|eczacilik|pharmacy|veteriner(?:lik| hekimliği)?|veterinary medicine)$/iu',$name)) return 5;
    return 4;
}

function ubCheckYear(array $dept, int $year): void {
    $limit=ubProgramYears($dept['department_name'],(int)$dept['department_id']);
    if ($year<1 || $year>$limit) hataYanit("Bu program için 1 ile $limit arasında bir sınıf seçin.",400,'invalid_year');
}

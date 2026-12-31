<?php

namespace App\Support;

class DiseaseType
{
    public const OPTIONS = [
        'DM',
        'HTN',
        'Cad and Cardiac Diseases',
        'CKD and Renal Diseases',
        'BPH and URO Genital Diseases',
        'Cancer',
        'Surgical Diseases',
        'Ortho Cases',
        'Gyn Disease',
        'Resp Disease',
        'Infectious Disease',
        'Eye Diseases',
        'Psychiatric Disorders',
        'SHT',
        'Neurology',
        'Pediatrics',
        'Skin',
        'ENT',
        'Others',
        'Covid-19',
        'TB',
    ];

    public static function isValid(?string $value): bool
    {
        return $value !== null && in_array($value, self::OPTIONS, true);
    }
}

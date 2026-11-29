<?php

namespace App\Support;

/**
 * Groups the 16 issue categories by who they most plausibly concern, so a
 * doctor's low ratings can be read against the right context.
 *
 * - doctor: wording is about the doctor's own conduct or presence.
 * - mixed:  could be about the doctor or about front-desk/other staff; the
 *           comment must be read to tell.
 * - clinic: operations, facilities, billing or systems that no single doctor
 *           controls.
 *
 * This is a reading aid, not a verdict. Edit the lists here to change it.
 */
class IssueCategoryScope
{
    public const DOCTOR = ['doctor_expertise', 'doctor_availability'];

    public const MIXED = [
        'communication_information', 'staff_attitude', 'staff_attentiveness', 'medical_certificate',
    ];

    public static function of(string $category): string
    {
        if (in_array($category, self::DOCTOR, true)) return 'doctor';
        if (in_array($category, self::MIXED, true)) return 'mixed';
        return 'clinic';
    }

    public static function label(string $category): string
    {
        return ucwords(str_replace('_', ' ', $category));
    }

    public static function scopeLabel(string $scope): string
    {
        return ['doctor' => 'Doctor-related', 'mixed' => 'Doctor or staff', 'clinic' => 'Clinic-level'][$scope] ?? $scope;
    }
}
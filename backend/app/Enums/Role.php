<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Technician = 'technician';
    case FacilityServiceManager = 'facility_service_manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Service Requester',
            self::Technician => 'Support Technician',
            self::FacilityServiceManager => 'Facility Service Manager',
            self::Admin => 'System Administrator',
        };
    }

    public function requiresDepartment(): bool
    {
        return match ($this) {
            self::Technician, self::FacilityServiceManager => true,
            self::Student, self::Admin => false,
        };
    }

    public function isStaff(): bool
    {
        return $this !== self::Student;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

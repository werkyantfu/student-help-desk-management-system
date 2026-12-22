<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Technician = 'technician';
    case Supervisor = 'supervisor';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Technician => 'Technician',
            self::Supervisor => 'Supervisor',
            self::Admin => 'Administrator',
        };
    }

    public function requiresDepartment(): bool
    {
        return match ($this) {
            self::Technician, self::Supervisor => true,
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

<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Principal = 'principal';
    case Counselor = 'counselor';
    case Adviser = 'adviser';
    case Student = 'student';

    /**
     * Human-readable display label aligned with RA 12080 / SDO Cotabato roles.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Division Administrator',
            self::Principal => 'School Principal',
            self::Counselor => 'School Guidance Associate',
            self::Adviser => 'Class Adviser',
            self::Student => 'Learner',
        };
    }

    /**
     * Whether users with this role must belong to a school campus tenant.
     */
    public function isCampusScoped(): bool
    {
        return $this !== self::Admin;
    }

    /**
     * Whether users with this role are school personnel requiring an employee ID.
     */
    public function isEmployee(): bool
    {
        return in_array($this, [self::Principal, self::Counselor, self::Adviser], true);
    }

    /**
     * All role string values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }

    /**
     * Roles that a school campus principal is allowed to manage and assign.
     *
     * @return list<self>
     */
    public static function principalManageable(): array
    {
        return [
            self::Counselor,
            self::Adviser,
            self::Student,
        ];
    }

    /**
     * Role values that a school campus principal is allowed to manage and assign.
     *
     * @return list<string>
     */
    public static function principalManageableValues(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::principalManageable(),
        );
    }

    /**
     * Options array formatted for frontend select controls.
     *
     * @param  list<self>|null  $roles
     * @return list<array{value: string, label: string, campus_scoped: bool, is_employee: bool}>
     */
    public static function options(?array $roles = null): array
    {
        $cases = $roles ?? self::cases();

        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'campus_scoped' => $role->isCampusScoped(),
                'is_employee' => $role->isEmployee(),
            ],
            $cases,
        );
    }
}

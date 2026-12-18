<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Spatie\Permission\Models\Role;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Validate and create a newly registered student (learner) account.
     *
     * Self-registration requires a valid Campus Enrollment Code, is strictly
     * limited to the Student role, and creates the account in a Pending Approval
     * state until approved by the campus Principal or Registrar.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $enrollmentCode = strtoupper(trim((string) ($input['enrollment_code'] ?? '')));

        $campus = $enrollmentCode !== ''
            ? Tenant::query()
                ->active()
                ->where('allow_student_registration', true)
                ->whereRaw('UPPER(enrollment_code) = ?', [$enrollmentCode])
                ->first()
            : null;

        $tenantId = $campus?->getKey();
        $gradeLevelId = is_numeric($input['grade_level_id'] ?? null) ? (int) $input['grade_level_id'] : null;
        $sectionId = is_numeric($input['section_id'] ?? null) ? (int) $input['section_id'] : null;

        $normalized = [
            'enrollment_code' => $enrollmentCode,
            'name' => trim((string) ($input['name'] ?? '')),
            'email' => strtolower(trim((string) ($input['email'] ?? ''))),
            'student_id_number' => trim((string) ($input['student_id_number'] ?? '')),
            'grade_level_id' => $gradeLevelId,
            'section_id' => $sectionId,
            'password' => (string) ($input['password'] ?? ''),
            'password_confirmation' => (string) ($input['password_confirmation'] ?? ''),
        ];

        $validator = Validator::make(
            $normalized,
            [
                'enrollment_code' => ['required', 'string', 'max:32'],
                ...$this->profileRules(),
                'student_id_number' => [
                    'required',
                    'string',
                    'max:64',
                    Rule::unique(User::class, 'student_id_number')->where('tenant_id', $tenantId),
                ],
                'grade_level_id' => [
                    'required',
                    'integer',
                    Rule::exists(GradeLevel::class, 'id')->where('tenant_id', $tenantId),
                ],
                'section_id' => [
                    'required',
                    'integer',
                    Rule::exists(Section::class, 'id')
                        ->where('tenant_id', $tenantId)
                        ->where('grade_level_id', $gradeLevelId),
                ],
                'password' => $this->passwordRules(),
            ],
            [],
            [
                'enrollment_code' => 'campus enrollment code',
                'student_id_number' => 'student ID',
                'grade_level_id' => 'grade level',
                'section_id' => 'section',
            ],
        );

        $validator->after(function ($validator) use ($enrollmentCode, $campus): void {
            if ($enrollmentCode !== '' && $campus === null) {
                $validator->errors()->add(
                    'enrollment_code',
                    __('The campus enrollment code is invalid or student registration is currently closed for that school.'),
                );
            }
        });

        $validator->validate();

        $gradeLevel = GradeLevel::query()->find($gradeLevelId);
        $section = Section::query()->find($sectionId);

        $user = DB::transaction(function () use ($normalized, $tenantId, $gradeLevel, $section): User {
            $user = User::query()->create([
                'tenant_id' => $tenantId,
                'name' => $normalized['name'],
                'email' => $normalized['email'],
                'student_id_number' => $normalized['student_id_number'],
                'grade_level_id' => $gradeLevel?->getKey(),
                'section_id' => $section?->getKey(),
                'grade_level' => $gradeLevel?->name,
                'section' => $section?->name,
                'is_approved' => false,
                'password' => $normalized['password'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            $studentRole = Role::query()
                ->where('name', UserRole::Student->value)
                ->where('guard_name', 'web')
                ->first();

            if ($studentRole !== null) {
                $user->syncRoles([$studentRole]);
            }

            return $user;
        });

        $this->auditLog->logCreated(
            model: $user,
            description: sprintf('Learner "%s" (%s) self-registered via campus code (pending approval).', $user->name, $user->email),
            metadata: [
                'role' => UserRole::Student->value,
                'self_registered' => true,
                'is_approved' => false,
            ],
            actor: $user,
            tenantId: $user->tenant_id,
        );

        return $user;
    }
}

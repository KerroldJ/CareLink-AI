<?php

use App\Enums\UserRole;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\TenantAccountSeeder;

test('tenant account seeder creates a campus with verified principal, guidance counselor, and student accounts', function () {
    $this->seed(TenantAccountSeeder::class);

    $tenant = Tenant::query()->where('slug', 'carelink-main-campus')->first();

    expect($tenant)->not->toBeNull();
    expect($tenant->code)->toBe('CL-MAIN');
    expect($tenant->is_active)->toBeTrue();

    expect(GradeLevel::query()->where('tenant_id', $tenant->id)->count())->toBe(2);
    expect(Section::query()->where('tenant_id', $tenant->id)->count())->toBe(3);

    $principal = User::query()->where('email', 'principal@carelink.edu')->first();
    $counselor = User::query()->where('email', 'counselor@carelink.edu')->first();
    $adviser = User::query()->where('email', 'adviser@carelink.edu')->first();
    $student = User::query()->where('email', 'student@carelink.edu')->first();

    expect($principal)->not->toBeNull();
    expect($principal->tenant_id)->toBe($tenant->id);
    expect($principal->hasVerifiedEmail())->toBeTrue();
    expect($principal->hasRole(UserRole::Principal->value))->toBeTrue();
    expect($principal->can('notes.confidential.view'))->toBeFalse();

    expect($counselor)->not->toBeNull();
    expect($counselor->tenant_id)->toBe($tenant->id);
    expect($counselor->hasVerifiedEmail())->toBeTrue();
    expect($counselor->hasRole(UserRole::Counselor->value))->toBeTrue();
    expect($counselor->can('notes.confidential.view'))->toBeTrue();

    expect($adviser)->not->toBeNull();
    expect($adviser->tenant_id)->toBe($tenant->id);
    expect($adviser->hasVerifiedEmail())->toBeTrue();
    expect($adviser->hasRole(UserRole::Adviser->value))->toBeTrue();
    expect($adviser->can('notes.confidential.view'))->toBeFalse();
    expect($adviser->can('excuses.view'))->toBeTrue();
    expect($adviser->can('referrals.create'))->toBeTrue();
    expect($adviser->advisorySections()->where('name', 'Narra')->exists())->toBeTrue();

    expect($student)->not->toBeNull();
    expect($student->tenant_id)->toBe($tenant->id);
    expect($student->hasVerifiedEmail())->toBeTrue();
    expect($student->hasRole(UserRole::Student->value))->toBeTrue();
    expect($student->can('notes.confidential.view'))->toBeFalse();
    expect($student->can('screenings.take'))->toBeTrue();
    expect($student->grade_level)->toBe('Grade 10');
    expect($student->section)->toBe('Narra');

    $response = $this->post(route('login.store'), [
        'email' => 'principal@carelink.edu',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($principal);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('tenant account seeder is idempotent when run multiple times', function () {
    $this->seed(TenantAccountSeeder::class);
    $this->seed(TenantAccountSeeder::class);

    expect(Tenant::query()->where('slug', 'carelink-main-campus')->count())->toBe(1);
    expect(User::query()->where('email', 'principal@carelink.edu')->count())->toBe(1);
    expect(User::query()->where('email', 'counselor@carelink.edu')->count())->toBe(1);
    expect(User::query()->where('email', 'adviser@carelink.edu')->count())->toBe(1);
    expect(User::query()->where('email', 'student@carelink.edu')->count())->toBe(1);
});

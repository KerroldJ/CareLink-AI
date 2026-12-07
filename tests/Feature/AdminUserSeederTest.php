<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Spatie\Permission\Models\Role;

test('admin seeder creates a verified admin account with the admin role', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::query()->where('email', 'admin@carelink.edu')->first();

    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('CareLink Admin');
    expect($admin->hasVerifiedEmail())->toBeTrue();
    expect($admin->hasRole('admin'))->toBeTrue();

    $response = $this->post(route('login.store'), [
        'email' => 'admin@carelink.edu',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('admin seeder is idempotent when run multiple times', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('email', 'admin@carelink.edu')->count())->toBe(1);
    expect(Role::query()->where('name', 'admin')->count())->toBe(1);
});

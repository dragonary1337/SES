<?php

use App\Models\User;

test('administrators can add an account that appears in the switcher', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('users.store'), [
            'first_name' => 'Jordan',
            'last_name' => 'Viewer',
            'username' => 'Jordan_V',
            'email' => 'Jordan@Example.test',
            'role' => 'User',
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('success', 'Account jordan_v added.');

    $this->assertDatabaseHas('users', [
        'name' => 'Jordan Viewer',
        'username' => 'jordan_v',
        'email' => 'jordan@example.test',
        'role' => 'User',
        'status' => 'Active',
    ]);

    $this->actingAs($admin)->get(route('dashboard'))->assertSee('Jordan Viewer (User)');
});

test('adding an account requires its fields', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [])
        ->assertSessionHasErrors(['first_name', 'last_name', 'username', 'email', 'role']);
});

test('adding an account rejects a duplicate username or email', function () {
    $existing = User::factory()->readOnly()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'first_name' => 'Dup',
            'last_name' => 'Licate',
            'username' => $existing->username,
            'email' => $existing->email,
            'role' => 'User',
        ])
        ->assertSessionHasErrors(['username', 'email']);
});

test('adding an account rejects an unknown role', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'first_name' => 'Old',
            'last_name' => 'Role',
            'username' => 'old_role',
            'email' => 'old.role@example.test',
            'role' => 'Operator',
        ])
        ->assertSessionHasErrors('role');
});

test('administrators can add a staff account', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'first_name' => 'Riley',
            'last_name' => 'Registrar',
            'username' => 'riley',
            'email' => 'riley@example.test',
            'role' => 'Staff',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['username' => 'riley', 'role' => 'Staff']);
});

test('administrators can change an account role and status', function () {
    $viewer = User::factory()->readOnly()->create();

    $this->actingAs(User::factory()->create())
        ->patch(route('users.update', $viewer), ['role' => 'Admin', 'status' => 'Inactive'])
        ->assertSessionHasNoErrors();

    expect($viewer->fresh())->role->toBe('Admin')->status->toBe('Inactive');
});

test('the last active administrator cannot be demoted or deactivated', function (array $change) {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('users.update', $admin), $change)
        ->assertSessionHasErrors(['status' => 'The system must retain at least one active administrator.']);

    expect($admin->fresh())->role->toBe('Admin')->status->toBe('Active');
})->with([
    'demoted' => [['role' => 'User', 'status' => 'Active']],
    'deactivated' => [['role' => 'Admin', 'status' => 'Inactive']],
]);

test('administrators can delete another account', function () {
    $viewer = User::factory()->readOnly()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('users.destroy', $viewer))
        ->assertSessionHas('success', "Account {$viewer->username} deleted.");

    $this->assertModelMissing($viewer);
});

test('administrators cannot delete the account they are using', function () {
    $admin = User::factory()->create();
    User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('users.destroy', $admin))
        ->assertSessionHasErrors(['user' => 'Switch to another account before deleting the account you are using.']);

    $this->assertModelExists($admin);
});

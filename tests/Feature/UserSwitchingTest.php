<?php

use App\Models\User;

test('a first visit uses the read-only account before any administrator', function () {
    User::factory()->create(['name' => 'First Admin']);
    $viewer = User::factory()->readOnly()->create();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('User · view only');

    $this->assertAuthenticatedAs($viewer);
});

test('a first visit uses an administrator when no read-only account exists', function () {
    User::factory()->readOnly()->inactive()->create();
    $admin = User::factory()->create();

    $this->get(route('dashboard'))->assertOk();

    $this->assertAuthenticatedAs($admin);
});

test('pages still render as a guest when no active account exists', function () {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('No active accounts.');

    $this->assertGuest();
});

test('the switcher changes the account used by the session', function () {
    $viewer = User::factory()->readOnly()->create();
    $admin = User::factory()->create(['name' => 'Avery Admin']);

    $this->actingAs($viewer)
        ->from(route('students.index'))
        ->post(route('switch-user'), ['user_id' => $admin->id])
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('success', 'Now using SES as Avery Admin (Admin).');

    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->last_login)->not->toBeNull();
});

test('switching to a read-only account from an admin-only page returns to the dashboard', function () {
    $admin = User::factory()->create();
    $viewer = User::factory()->readOnly()->create();

    $this->actingAs($admin)
        ->from(route('students.create'))
        ->post(route('switch-user'), ['user_id' => $viewer->id])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($viewer);
});

test('inactive accounts cannot be selected', function () {
    $viewer = User::factory()->readOnly()->create();
    $inactiveAdmin = User::factory()->inactive()->create();

    $this->actingAs($viewer)
        ->post(route('switch-user'), ['user_id' => $inactiveAdmin->id])
        ->assertSessionHasErrors(['user_id' => 'The selected account is not active.']);

    $this->assertAuthenticatedAs($viewer);
});

test('a session using a deactivated account falls back to an active account', function () {
    $deactivatedAdmin = User::factory()->inactive()->create();
    $viewer = User::factory()->readOnly()->create();

    $this->actingAs($deactivatedAdmin)->get(route('dashboard'))->assertOk();

    $this->assertAuthenticatedAs($viewer);
});

test('read-only users can view school data without write controls', function () {
    $this->actingAs(User::factory()->readOnly()->create());

    $this->get(route('students.index'))
        ->assertOk()
        ->assertSee('View students records.')
        ->assertDontSee('Add Student');
    $this->get(route('enrollments.index'))->assertOk()->assertDontSee('Enroll student');
    $this->get(route('payments.index'))->assertOk()->assertDontSee('Record payment');
    $this->get(route('reports.index'))->assertOk();
});

test('administrators see write controls', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('students.index'))->assertOk()->assertSee('Add Student');
    $this->get(route('enrollments.index'))->assertOk()->assertSee('Enroll student');
});

test('read-only users are refused on every write route', function (string $method, string $uri) {
    $this->actingAs(User::factory()->readOnly()->create())
        ->call($method, $uri)
        ->assertForbidden();
})->with([
    'student create form' => ['GET', '/students/create'],
    'student store' => ['POST', '/students'],
    'student edit form' => ['GET', '/students/1/edit'],
    'student update' => ['PUT', '/students/1'],
    'student delete' => ['DELETE', '/students/1'],
    'department store' => ['POST', '/departments'],
    'section update' => ['PUT', '/sections/1'],
    'payment method delete' => ['DELETE', '/payment-methods/1'],
    'enrollment form' => ['GET', '/enrollments/create'],
    'enrollment store' => ['POST', '/enrollments'],
    'enrollment drop' => ['POST', '/enrollments/1/drop'],
    'payment form' => ['GET', '/payments/create'],
    'payment store' => ['POST', '/payments'],
    'user accounts list' => ['GET', '/users'],
    'user store' => ['POST', '/users'],
    'user update' => ['PATCH', '/users/1'],
    'user delete' => ['DELETE', '/users/1'],
]);

test('a first visit uses a staff account before an administrator', function () {
    User::factory()->create();
    $staff = User::factory()->staff()->create();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Staff · manage records');

    $this->assertAuthenticatedAs($staff);
});

test('staff accounts see write controls but not account management', function () {
    $this->actingAs(User::factory()->staff()->create());

    $this->get(route('students.index'))
        ->assertOk()
        ->assertSee('Add Student')
        ->assertDontSee(route('users.index'));
    $this->get(route('payments.index'))->assertOk()->assertSee('Record payment');
});

test('staff accounts can create student records', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->post(route('students.store'), [
            'student_no' => 'S-5001',
            'first_name' => 'Morgan',
            'last_name' => 'Lee',
            'year_level' => 1,
            'status' => 'Active',
        ])
        ->assertRedirect(route('students.index'));

    $this->assertDatabaseHas('students', ['student_no' => 'S-5001']);
});

test('staff accounts are refused on account management routes', function (string $method, string $uri) {
    $this->actingAs(User::factory()->staff()->create())
        ->call($method, $uri)
        ->assertForbidden();
})->with([
    'user accounts list' => ['GET', '/users'],
    'user store' => ['POST', '/users'],
    'user update' => ['PATCH', '/users/1'],
    'user delete' => ['DELETE', '/users/1'],
]);

test('switching from an account page to a staff account returns to the dashboard', function () {
    $admin = User::factory()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->from(route('users.index'))
        ->post(route('switch-user'), ['user_id' => $staff->id])
        ->assertRedirect(route('dashboard'));
});

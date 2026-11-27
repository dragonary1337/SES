<?php

use Illuminate\Support\Facades\Route;

test('login, logout, and registration routes are not registered', function (string $routeName) {
    expect(Route::has($routeName))->toBeFalse();
})->with([
    'login screen' => 'login',
    'login submission' => 'login.store',
    'logout' => 'logout',
    'registration screen' => 'register',
    'registration submission' => 'register.store',
]);

test('the login url is not available', function () {
    $this->get('/login')->assertNotFound();
});

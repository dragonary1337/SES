<?php

test('the dashboard is public', function () {
    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

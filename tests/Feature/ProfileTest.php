<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile name can be updated', function () {
    $user = User::factory()->create();

    $originalLoginId = $user->login_id;

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame(
        $originalLoginId,
        $user->login_id
    );
});
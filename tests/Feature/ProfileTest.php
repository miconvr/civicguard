<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile settings links are concise and limited to the user role', function () {
    $tanod = User::factory()->create(['role' => 'tanod']);

    $this->actingAs($tanod)
        ->get('/profile')
        ->assertOk()
        ->assertSee(__('Settings'))
        ->assertSee('href="#profile-information"', false)
        ->assertSee('href="#sms-alerts"', false)
        ->assertSee('href="#security"', false)
        ->assertSee('id="settings-sections-mobile"', false)
        ->assertDontSee('href="#account-deletion"', false);

    $resident = User::factory()->create(['role' => 'resident']);

    $this->actingAs($resident)
        ->get('/profile')
        ->assertOk()
        ->assertSee('href="#residence-verification"', false)
        ->assertSee('href="#account-deletion"', false)
        ->assertDontSee('href="#sms-alerts"', false);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/profile')
        ->assertOk()
        ->assertSee('href="#admin-data-reset"', false)
        ->assertSee('href="#sms-alerts"', false)
        ->assertDontSee('href="#account-deletion"', false);
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create(['role' => 'resident']);

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create(['role' => 'resident']);

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

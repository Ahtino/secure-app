<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('waits 15 seconds after five failures and rejects correct credentials until the wait ends', function () {
    $this->freezeTime();
    $user = User::factory()->create();

    $wrongCredentials = ['email' => $user->email, 'password' => 'incorrect'];
    for ($remaining = 4; $remaining > 0; $remaining--) {
        $this->post(route('login.attempt'), $wrongCredentials)
            ->assertSessionHasErrors(['email' => "Invalid credentials. Attempts left before the wait starts: {$remaining}."]);
        $this->get(route('login'))->assertDontSee('id="countdown"', false);
    }
    $this->post(route('login.attempt'), $wrongCredentials)->assertRedirect(route('login'));
    $this->get(route('login'))->assertSee('id="countdown">0:15</span>', false);

    $this->travel(5)->seconds();
    $correctCredentials = ['email' => $user->email, 'password' => 'password'];
    $this->post(route('login.attempt'), $correctCredentials)->assertRedirect(route('login'));
    $this->assertGuest();
    $this->get(route('login'))->assertSee('id="countdown">0:10</span>', false);

    $this->travel(10)->seconds();
    $this->post(route('login.attempt'), $correctCredentials)->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('increases the wait after each group of five failures and temporarily suspends sign-in on the fifth lockout', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $wrongCredentials = ['email' => $user->email, 'password' => 'incorrect'];
    $correctCredentials = ['email' => $user->email, 'password' => 'password'];

    foreach ([15 => '0:15', 30 => '0:30', 60 => '1:00', 120 => '2:00', 1800 => '30:00'] as $seconds => $countdown) {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.attempt'), $wrongCredentials)->assertRedirect(route('login'));
        }
        $this->get(route('login'))
            ->assertSee('id="countdown">'.$countdown.'</span>', false)
            ->assertSeeText($seconds === 1800 ? 'Sign-in temporarily suspended.' : 'Locked.');

        $this->post(route('login.attempt'), $correctCredentials)->assertRedirect(route('login'));
        $this->assertGuest();

        $this->travel($seconds)->seconds();
    }

    $this->get(route('login'))->assertDontSeeText('Sign-in temporarily suspended.');
    $this->post(route('login.attempt'), $correctCredentials)->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('successful sign-in resets an escalated wait back to 15 seconds', function () {
    $this->freezeTime();
    $user = User::factory()->create();
    $wrongCredentials = ['email' => $user->email, 'password' => 'incorrect'];

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.attempt'), $wrongCredentials);
    }
    $this->travel(15)->seconds();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.attempt'), $wrongCredentials);
    }
    $this->get(route('login'))->assertSee('id="countdown">0:30</span>', false);
    $this->travel(30)->seconds();

    $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->post(route('logout'))->assertRedirect(route('dashboard'));

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.attempt'), $wrongCredentials);
    }
    $this->get(route('login'))->assertSee('id="countdown">0:15</span>', false);
});

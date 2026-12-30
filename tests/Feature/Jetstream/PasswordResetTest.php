<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('password reset requests require the configured production host', function (string $host): void {
    Notification::fake();
    $user  = User::factory()->create();
    $token = fake()->uuid();
    config(['app.url' => 'https://family.example']);

    // Laravel skips trusted host validation in the testing environment.
    app()->instance('env', 'production');

    try {
        test()->withSession(['_token' => $token]);
        $response = test()->post('https://' . $host . route('password.email', absolute: false), [
            '_token' => $token,
            'email'  => $user->email,
        ]);

        if ($host === 'family.example') {
            $response->assertRedirect();
            Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $notification): bool => str_starts_with($notification->toMail($user)->actionUrl, config('app.url') . '/'));

            return;
        }

        $response->assertBadRequest();
        Notification::assertNothingSent();
    } finally {
        Request::setTrustedHosts([]);
        app()->instance('env', 'testing');
    }
})->with(['family.example', 'unrelated.example', 'other.family.example']);

test('reset password link screen can be rendered', function (): void {
    if (! Features::enabled(Features::resetPasswords())) {
        $this->markTestSkipped('Password updates are not enabled.');
    }

    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function (): void {
    if (! Features::enabled(Features::resetPasswords())) {
        $this->markTestSkipped('Password updates are not enabled.');
    }

    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function (): void {
    if (! Features::enabled(Features::resetPasswords())) {
        $this->markTestSkipped('Password updates are not enabled.');
    }

    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo($user, ResetPassword::class, function (object $notification): bool {
        $response = $this->get('/reset-password/' . $notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function (): void {
    if (! Features::enabled(Features::resetPasswords())) {
        $this->markTestSkipped('Password updates are not enabled.');
    }

    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo($user, ResetPassword::class, function (object $notification) use ($user): bool {
        $response = $this->post('/reset-password', [
            'token'                 => $notification->token,
            'email'                 => $user->email,
            'password'              => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors();

        return true;
    });
});

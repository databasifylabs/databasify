<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

function runResetPasswordCommand(string $email, string $password): array
{
    $stdin = fopen('php://memory', 'r+');
    fwrite($stdin, $password."\n");
    rewind($stdin);
    $input = new ArrayInput(['command' => 'user:reset-password', 'email' => $email]);
    $input->setStream($stdin);
    $input->setInteractive(false);
    $output = new BufferedOutput;

    $exitCode = Artisan::handle($input, $output);

    return [$exitCode, $output->fetch()];
}

test('passwords cannot be reset over the web', function (string $method, string $uri) {
    $this->call($method, $uri)->assertNotFound();
})->with([
    'forgot password screen' => ['GET', '/forgot-password'],
    'reset link request' => ['POST', '/forgot-password'],
    'reset password screen' => ['GET', '/reset-password/reset-token'],
    'password reset' => ['POST', '/reset-password'],
]);

test('a user password is reset with the password read from standard input', function () {
    $user = User::factory()->create();

    [$exitCode, $output] = runResetPasswordCommand($user->email, 'new-password');

    expect($exitCode)->toBe(0)
        ->and($output)->toContain("Password for {$user->email} changed.")
        ->and(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
});

test('an unknown email is refused', function () {
    [$exitCode, $output] = runResetPasswordCommand('nobody@example.com', 'new-password');

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('No user has this email address.');
});

test('a password that breaks the password rules is refused', function () {
    $user = User::factory()->create();

    [$exitCode, $output] = runResetPasswordCommand($user->email, 'short');

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('The password field must be at least 8 characters.')
        ->and(Hash::check('short', $user->fresh()->password))->toBeFalse();
});

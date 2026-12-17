<?php

declare(strict_types=1);

namespace App\Console\Commands\Users;

use App\Actions\Settings\UpdatePassword;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ReadsPasswordInput;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

#[Signature('user:reset-password {email : The user\'s email address}')]
#[Description('Set a new password for a user; the password is read from standard input, or asked for on a terminal')]
final class ResetUserPasswordCommand extends Command
{
    use PasswordValidationRules, ReadsPasswordInput;

    public function handle(UpdatePassword $updatePassword): int
    {
        $password = $this->passwordFromInput('New password');

        try {
            $input = Validator::make([
                'email' => $this->argument('email'),
                'password' => $password,
                'password_confirmation' => $password,
            ], [
                'email' => ['required', 'string', Rule::exists(User::class, 'email')],
                'password' => $this->passwordRules(),
            ], ['email.exists' => 'No user has this email address.'])->safe();
        } catch (ValidationException $exception) {
            collect($exception->validator->errors()->all())->each(fn (string $message) => $this->components->error($message));

            return self::FAILURE;
        }

        $user = User::query()->where('email', $input->string('email')->value())->sole();
        $updatePassword->handle($user, $password);

        $this->components->info("Password for {$user->email} changed.");

        return self::SUCCESS;
    }
}

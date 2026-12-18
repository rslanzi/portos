<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Attributes\Description;
use App\Domain\Workspaces\Actions\CreateWorkspaceAction;

#[Description('Create a workspace and its first administrator')]
#[Signature('support:create-workspace {name} {slug} {email : Administrator email}')]
final class CreateWorkspaceCommand extends Command
{
    public function handle(CreateWorkspaceAction $create): int
    {
        $input = [
            'name' => $this->argument('name'),
            'slug' => $this->argument('slug'),
            'email' => $this->argument('email'),
            'admin' => $this->ask('Administrator name'),
            // Asked, never an argument: it must not end up in the shell history.
            'password' => $this->secret('Password'),
        ];
        $isNewAccount = User::query()->where('email', $input['email'])->doesntExist();

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'alpha_dash:ascii', 'max:100', 'unique:workspaces,slug'],
            'email' => ['required', 'email', 'max:255'],
            'admin' => ['required', 'string', 'max:255'],
            'password' => $isNewAccount ? ['required', Password::defaults()] : ['nullable'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        /** @var array{name: string, slug: string, email: string, admin: string, password: string|null} $data */
        $data = $validator->validated();
        $create->execute($data['name'], $data['slug'], $data['admin'], $data['email'], (string) $data['password']);
        $this->info('Workspace created.');

        return self::SUCCESS;
    }
}

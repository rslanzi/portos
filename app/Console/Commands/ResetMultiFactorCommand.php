<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Attributes\Description;
use App\Domain\Workspaces\Actions\ResetMultiFactorAction;

#[Description('Remove the second factor of an operator who lost the device')]
#[Signature('support:reset-mfa {email}')]
final class ResetMultiFactorCommand extends Command
{
    public function handle(ResetMultiFactorAction $reset): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No operator with this email.');

            return self::FAILURE;
        }

        $reset->execute($user);
        $this->info('Second factor removed.');

        return self::SUCCESS;
    }
}

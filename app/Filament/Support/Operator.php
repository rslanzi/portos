<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Closure;
use App\Models\User;
use Filament\Support\Exceptions\Halt;
use Filament\Notifications\Notification;
use App\Domain\Shared\Exceptions\DomainException;

/** Glue shared by the panel: who is signed in, and how a business rule violation is shown. */
final class Operator
{
    public static function current(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public static function attempt(Closure $work): mixed
    {
        try {
            return $work();
        } catch (DomainException $domainException) {
            Notification::make()->danger()->title($domainException->getMessage())->send();

            throw new Halt($domainException->getMessage(), $domainException->getCode(), $domainException);
        }
    }
}

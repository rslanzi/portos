<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Concerns;

use App\Domain\Customers\DTO\Requester;
use App\Domain\Shared\DTO\InstallationScope;

trait ReadsRequester
{
    public function requester(): Requester
    {
        $requester = $this->attributes->get('requester');
        abort_unless($requester instanceof Requester, 500);

        return $requester;
    }

    public function scope(): InstallationScope
    {
        $scope = $this->attributes->get('installationScope');
        abort_unless($scope instanceof InstallationScope, 500);

        return $scope;
    }

    /** @return list<string> */
    private function uploadIds(): array
    {
        return array_values(array_filter($this->array('upload_ids'), is_string(...)));
    }
}

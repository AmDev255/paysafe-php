<?php

declare(strict_types=1);

namespace PaySafe\Exception;

class RateLimitException extends ApiException
{
    public function scope(): ?string
    {
        $scope = $this->details['scope'] ?? null;

        return \is_string($scope) ? $scope : null;
    }
}

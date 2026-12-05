<?php

declare(strict_types=1);

namespace PaySafe\Exception;

class PermissionException extends ApiException
{
    public function isIpNotAllowed(): bool
    {
        return \in_array($this->details['code'] ?? null, ['ip_not_allowed', 'ip_allowlist_empty'], true);
    }

    public function observedIp(): ?string
    {
        $ip = $this->details['ip'] ?? null;

        return \is_string($ip) ? $ip : null;
    }
}

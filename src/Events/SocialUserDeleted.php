<?php

declare(strict_types=1);

namespace Cable8mm\LaravelSocialAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Carries the key instead of the model: the row is gone, so a queued listener could not restore it.
 */
class SocialUserDeleted
{
    use Dispatchable;

    /**
     * @param  array<string, bool>  $remoteRevoked  provider => whether the provider confirmed the revoke
     */
    public function __construct(
        public readonly int|string $userId,
        public readonly array $remoteRevoked = [],
    ) {}
}

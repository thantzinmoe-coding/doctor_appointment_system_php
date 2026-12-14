<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

/**
 * Dispatched when a verified user successfully updates their account email address.
 */
final class UserEmailChangedEvent implements DomainEventInterface
{
    public function __construct(
        public readonly string $oldEmail,
        public readonly string $newEmail
    ) {
    }
}

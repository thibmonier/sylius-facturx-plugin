<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Repository;

/** Channels with Factur-X enabled, and among them those whose seller data is incomplete. */
final readonly class SellerSettingsCount
{
    public function __construct(
        public int $enabled,
        public int $incomplete,
    ) {
    }
}

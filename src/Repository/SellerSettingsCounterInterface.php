<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Repository;

interface SellerSettingsCounterInterface
{
    /**
     * Read-only: counts the channels with Factur-X enabled and those among them without a legal name, or without any of
     * the SIREN, the SIRET and the VAT number. One row per channel, no entity is loaded.
     */
    public function count(): SellerSettingsCount;
}

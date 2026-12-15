<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Repository;

final readonly class DbalSellerSettingsCounter implements SellerSettingsCounterInterface
{
    public function count(): SellerSettingsCount
    {
        return new SellerSettingsCount(0, 0);
    }
}

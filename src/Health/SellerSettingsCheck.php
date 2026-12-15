<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Health;

use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthResult;

/**
 * Loaded only when the health plugin is installed: this class implements its interface.
 */
final readonly class SellerSettingsCheck implements HealthCheckInterface
{
    public function __construct(
        private SellerSettingsCounterInterface $counter,
        private bool $enabled,
    ) {
    }

    public function identifier(): string
    {
        return 'facturx.seller_settings';
    }

    public function category(): HealthCategory
    {
        return HealthCategory::Plugins;
    }

    public function run(): HealthResult
    {
        // No effect yet: the counter and the switch are only read, the rules are not applied.
        return HealthResult::ok(new TranslatableMessage('tmonier_facturx.health.seller_settings.ok', [
            '%enabled%' => (string) $this->counter->count()->enabled,
            '%global%' => $this->enabled ? '1' : '0',
        ]));
    }
}

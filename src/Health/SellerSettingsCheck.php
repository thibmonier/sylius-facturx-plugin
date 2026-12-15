<?php

declare(strict_types=1);

namespace Tmonier\SyliusFacturXPlugin\Health;

use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthActionLink;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthResult;

/**
 * Are the invoices still Factur-X? A channel enabled without legal name, or without any of SIREN, SIRET and VAT number,
 * makes every invoice of the channel fall back to a plain PDF; the summary gives counts of channels only, never seller data.
 * Critical wins over the warning of the global switch (the worse of the two). Loaded only when the health plugin is installed: this class implements its interface.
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
        $count = $this->counter->count();
        $action = new HealthActionLink('sylius_admin_channel_index');
        if ($count->incomplete > 0) {
            $summary = new TranslatableMessage('tmonier_facturx.health.seller_settings.incomplete', ['%incomplete%' => (string) $count->incomplete, '%enabled%' => (string) $count->enabled]);

            return HealthResult::critical($summary, action: $action);
        }

        $parameters = ['%enabled%' => (string) $count->enabled];
        if (!$this->enabled && $count->enabled > 0) {
            return HealthResult::warning(new TranslatableMessage('tmonier_facturx.health.seller_settings.disabled', $parameters), action: $action);
        }

        return HealthResult::ok(new TranslatableMessage('tmonier_facturx.health.seller_settings.ok', $parameters));
    }
}

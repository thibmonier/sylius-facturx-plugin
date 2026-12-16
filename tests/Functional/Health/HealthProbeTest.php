<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusFacturXPlugin\Functional\Health;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckReport;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

/**
 * The probe as the health page runs it: through the runner of the health plugin, against the test application.
 */
final class HealthProbeTest extends KernelTestCase
{
    use SellerSettingsTestTrait;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->emptyTheSettingsInATransaction();
    }

    protected function tearDown(): void
    {
        $this->rollBackTheSettings();
        parent::tearDown();
    }

    public function testTheProbeIsOkWhenNoChannelIsEnabled(): void
    {
        $this->settings(false);

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testTheProbeIsOkWhenTheSettingsAreComplete(): void
    {
        $this->settings(true, 'Sylius Test SAS', siren: '732829320');

        self::assertSame(HealthStatus::Ok, $this->probeStatus());
    }

    public function testAnEnabledChannelWithoutSirenSiretNorVatNumberMakesTheProbeCritical(): void
    {
        $this->settings(true, 'Sylius Test SAS');

        self::assertSame(HealthStatus::Critical, $this->probeStatus());
    }

    private function probeStatus(): ?HealthStatus
    {
        $runner = self::getContainer()->get('tmonier_sylius_platform_health.runner');
        self::assertInstanceOf(HealthCheckRunner::class, $runner);

        foreach ($runner->run() as $report) {
            self::assertInstanceOf(HealthCheckReport::class, $report);
            if ('facturx.seller_settings' === $report->identifier) {
                return $report->result->status;
            }
        }

        return null;
    }
}

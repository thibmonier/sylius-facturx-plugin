<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusFacturXPlugin\Unit\Health;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Translation\TranslatableMessage;
use Tmonier\SyliusFacturXPlugin\Health\SellerSettingsCheck;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCount;
use Tmonier\SyliusFacturXPlugin\Repository\SellerSettingsCounterInterface;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCategory;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthCheckRunner;
use Tmonier\SyliusPlatformHealthPlugin\Health\HealthStatus;

final class SellerSettingsCheckTest extends TestCase
{
    /**
     * One row per row of the table of cases of US-305: the global switch, the channels enabled, those among them incomplete.
     *
     * @return iterable<string, array{bool, int, int, HealthStatus}>
     */
    public static function cases(): iterable
    {
        yield 'no channel enabled' => [true, 0, 0, HealthStatus::Ok];
        yield 'one complete channel' => [true, 1, 0, HealthStatus::Ok];
        yield 'two complete channels' => [true, 2, 0, HealthStatus::Ok];
        yield 'switch off and no channel enabled' => [false, 0, 0, HealthStatus::Ok];
        yield 'switch off and one channel enabled' => [false, 1, 0, HealthStatus::Warning];
        yield 'one incomplete channel' => [true, 1, 1, HealthStatus::Critical];
        yield 'one incomplete channel of two' => [true, 2, 1, HealthStatus::Critical];
        yield 'two incomplete channels of two' => [true, 2, 2, HealthStatus::Critical];
        yield 'switch off and one incomplete channel (critical wins)' => [false, 1, 1, HealthStatus::Critical];
    }

    #[DataProvider('cases')]
    public function testTheStatusFollowsTheSwitchAndTheChannels(bool $enabled, int $channels, int $incomplete, HealthStatus $expected): void
    {
        self::assertSame($expected, $this->check($enabled, $channels, $incomplete)->run()->status);
    }

    public function testTheIncompleteSummaryGivesTheCountsOfChannelsAndNothingElse(): void
    {
        $summary = $this->check(true, 3, 2)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_facturx.health.seller_settings.incomplete', $summary->getMessage());
        self::assertSame(['%incomplete%' => '2', '%enabled%' => '3'], $summary->getParameters());
    }

    public function testTheSwitchOffSummaryGivesTheCountOfEnabledChannels(): void
    {
        $summary = $this->check(false, 2, 0)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_facturx.health.seller_settings.disabled', $summary->getMessage());
        self::assertSame(['%enabled%' => '2'], $summary->getParameters());
    }

    public function testAHealthySummaryGivesTheCountOfEnabledChannels(): void
    {
        $summary = $this->check(true, 2, 0)->run()->summary;

        self::assertInstanceOf(TranslatableMessage::class, $summary);
        self::assertSame('tmonier_facturx.health.seller_settings.ok', $summary->getMessage());
        self::assertSame(['%enabled%' => '2'], $summary->getParameters());
    }

    public function testAnIncompleteResultLinksToTheChannelList(): void
    {
        $result = $this->check(true, 1, 1)->run();

        self::assertNotNull($result->action);
        self::assertSame('sylius_admin_channel_index', $result->action->route);
    }

    public function testAHealthyResultHasNoLink(): void
    {
        self::assertNull($this->check(true, 1, 0)->run()->action);
    }

    public function testTheProbeBelongsToThePluginsCategoryWithAFixedIdentifier(): void
    {
        $check = $this->check(true, 0, 0);

        self::assertSame('facturx.seller_settings', $check->identifier());
        self::assertSame(HealthCategory::Plugins, $check->category());
    }

    public function testAFailingQueryMakesTheProbeUnknownWithoutTheCause(): void
    {
        $counter = $this->createStub(SellerSettingsCounterInterface::class);
        $counter->method('count')->willThrowException(new \RuntimeException('Connection refused to db.internal:3306'));

        $reports = (new HealthCheckRunner([new SellerSettingsCheck($counter, true)], new NullLogger()))->run();

        self::assertSame(HealthStatus::Unknown, $reports[0]->result->status);
    }

    private function check(bool $enabled, int $channels, int $incomplete): SellerSettingsCheck
    {
        $counter = $this->createStub(SellerSettingsCounterInterface::class);
        $counter->method('count')->willReturn(new SellerSettingsCount($channels, $incomplete));

        return new SellerSettingsCheck($counter, $enabled);
    }
}

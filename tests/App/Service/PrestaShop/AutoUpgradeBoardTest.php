<?php

use Console\App\Service\PrestaShop\AutoUpgradeBoard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AutoUpgradeBoardTest extends TestCase
{
    #[DataProvider('getCases')]
    public function testGetLines(array $reports, array $lines)
    {
        $this->assertSame($lines, AutoUpgradeBoard::getLines($reports));
    }

    public static function getCases(): iterable
    {
        yield 'no report' => [[], []];
        yield 'versions with and without channel, in natural order' => [
            [
                self::report('9.0.0', 80, 0),
                self::report('8.1.7 (Channel: online PHP: 8.1)', 80, 0),
                self::report('8.1.7', 80, 0),
                self::report('1.7.8.11 (Channel: online PHP: 7.3)', 85, 0),
                self::report('1.7.8.9 (Channel: online PHP: 7.3)', 85, 0),
            ],
            [
                ' • Campaign `1.7.8` : 2 :greenlight:',
                ' • Campaign `8.1` : 2 :greenlight:',
                ' • Campaign `9.0` : 1 :greenlight:',
            ],
        ];
        yield 'passed, failed, unreadable and empty reports' => [
            [
                self::report('8.2.1', 80, 0),
                self::report('8.2.2', 80, 0),
                self::report('8.2.3', 79, 1),
                self::report('8.2.4 (Channel:  PHP: 8.1)', 0, 0),
                self::report('8.2.5', null, 0),
            ],
            [' • Campaign `8.2` : 2 :greenlight: - 1 :redlight: - 1 :warning: (unreadable result, to check) - 1 :warning: (no test run)'],
        ];
        yield 'report without results' => [
            [['version' => '8.2.1']],
            [' • Campaign `8.2` : 1 :redlight:'],
        ];
        yield 'unknown version format' => [
            [self::report('nightly', 80, 0)],
            [' • Campaign `nightly` : 1 :greenlight:'],
        ];
    }

    private static function report(string $version, ?int $passed, ?int $failed): array
    {
        return ['version' => $version, 'tests' => ['passed' => $passed, 'failed' => $failed]];
    }
}

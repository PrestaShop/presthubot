<?php

namespace Console\App\Service\PrestaShop;

final class AutoUpgradeBoard
{
    private const STATUS_NO_TEST = ':warning: (no test run)';
    private const STATUS_UNREADABLE = ':warning: (unreadable result, to check)';

    /**
     * One line per minor version, with the number of its reports that passed, failed, could not be read or ran no test.
     *
     * @param array<array<string, mixed>> $reports
     *
     * @return string[]
     */
    public static function getLines(array $reports): array
    {
        $reports = array_column($reports, null, 'version');
        ksort($reports, SORT_NATURAL);

        $counts = [];
        $noCount = array_fill_keys(
            [':greenlight:', ':redlight:', self::STATUS_UNREADABLE, self::STATUS_NO_TEST],
            0
        );
        foreach ($reports as $version => $report) {
            $minorVersion = self::getMinorVersion((string) $version);
            $counts[$minorVersion] ??= $noCount;
            ++$counts[$minorVersion][self::getStatus($report['tests'] ?? [])];
        }

        $lines = [];
        foreach ($counts as $minorVersion => $statuses) {
            $results = [];
            foreach (array_filter($statuses) as $status => $count) {
                $results[] = $count . ' ' . $status;
            }
            $lines[] = ' • Campaign `' . $minorVersion . '` : ' . implode(' - ', $results);
        }

        return $lines;
    }

    /**
     * The version of a report is either "8.1.7 (Channel: online PHP: 8.1)" or "8.1.7" alone.
     */
    private static function getMinorVersion(string $version): string
    {
        return preg_match('/^(?:1\.\d+|\d+)\.\d+/', $version, $matches) ? $matches[0] : $version;
    }

    /**
     * The nightly API gives "failed: 0" and no other count for a run whose results it could not read,
     * which happens for runs with failed tests.
     *
     * @param array<string, int|null> $tests
     */
    private static function getStatus(array $tests): string
    {
        if (!isset($tests['failed']) || $tests['failed'] > 0) {
            return ':redlight:';
        }

        if (!isset($tests['passed'])) {
            return self::STATUS_UNREADABLE;
        }

        return 0 === $tests['passed'] ? self::STATUS_NO_TEST : ':greenlight:';
    }
}

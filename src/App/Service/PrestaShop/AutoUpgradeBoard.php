<?php

namespace Console\App\Service\PrestaShop;

final class AutoUpgradeBoard
{
    /**
     * One line per minor version, with the number of its reports that passed, failed or ran no test.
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
        foreach ($reports as $version => $report) {
            $minorVersion = self::getMinorVersion((string) $version);
            $counts[$minorVersion] ??= [':greenlight:' => 0, ':redlight:' => 0, ':warning: (no test run)' => 0];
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
     * @param array<string, int|null> $tests
     */
    private static function getStatus(array $tests): string
    {
        if (!isset($tests['failed']) || $tests['failed'] > 0) {
            return ':redlight:';
        }

        return empty($tests['passed']) ? ':warning: (no test run)' : ':greenlight:';
    }
}

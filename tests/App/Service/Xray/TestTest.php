<?php

use Console\App\Service\Xray\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TestTest extends TestCase
{
    #[DataProvider('getCases')]
    public function testFromJiraFields(array $fields, string $key, string $summary, bool $isAutomated, ?string $githubPath)
    {
        $test = Test::fromJiraFields($fields, 'customfield_10521');

        $this->assertSame($key, $test->key);
        $this->assertSame($summary, $test->summary);
        $this->assertSame($isAutomated, $test->isAutomated());
        $this->assertSame($githubPath, $test->githubPath);
    }

    public static function getCases(): iterable
    {
        yield 'automated with a path' => [
            [
                'key' => 'TEST-8477',
                'summary' => 'GET /admin-api/categories',
                'status' => ['name' => '[Test] Automated'],
                'customfield_10521' => 'tests/UI/campaigns/functional/API/02_endpoints/category/03_getCategories',
            ],
            'TEST-8477',
            'GET /admin-api/categories',
            true,
            'tests/UI/campaigns/functional/API/02_endpoints/category/03_getCategories',
        ];
        yield 'path surrounded by spaces, summary kept as is' => [
            ['key' => 'TEST-8460', 'summary' => 'BO - Discount - Set period ', 'status' => ['name' => '[Test] Automated'], 'customfield_10521' => ' tests/UI/campaigns/a '],
            'TEST-8460',
            'BO - Discount - Set period ',
            true,
            'tests/UI/campaigns/a',
        ];
        yield 'automated, empty path' => [
            ['key' => 'TEST-8547', 'summary' => 'BO - Hall of Fame - Top contributors', 'status' => ['name' => '[Test] Automated'], 'customfield_10521' => '  '],
            'TEST-8547',
            'BO - Hall of Fame - Top contributors',
            true,
            null,
        ];
        yield 'not automated, no path field' => [
            ['key' => 'TEST-8570', 'summary' => 'BO - Import categories', 'status' => ['name' => 'À faire']],
            'TEST-8570',
            'BO - Import categories',
            false,
            null,
        ];
        yield 'no status' => [
            ['key' => 'TEST-1'],
            'TEST-1',
            '',
            false,
            null,
        ];
    }
}

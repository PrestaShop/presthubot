<?php

use Console\App\Service\Xray\ScenarioTitle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScenarioTitleTest extends TestCase
{
    #[DataProvider('getCases')]
    public function testFromFile(string $content, ?string $title)
    {
        $this->assertSame($title, ScenarioTitle::fromFile($content));
    }

    public static function getCases(): iterable
    {
        yield 'first describe' => [
            "describe('BO - International', async () => {\n  describe('Go to the page', async () => {",
            'BO - International',
        ];
        yield 'skipped scenario' => [
            "describe.skip('API : GET /categories', async () => {\n  describe('API : Fetch the access token', async () => {",
            'API : GET /categories',
        ];
        yield 'escaped quotes, as the runner shows them' => [
            "describe('BO - Orders - Invoices : Update \\'Invoice number\\' and \\'Footer\\'', async () => {",
            "BO - Orders - Invoices : Update 'Invoice number' and 'Footer'",
        ];
        yield 'escaped backslash' => [
            "describe('Path a\\\\b', async () => {",
            'Path a\\b',
        ];
        yield 'no describe' => [
            "it('should login', async () => {",
            null,
        ];
    }
}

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
        yield 'title on its own line, no async' => [
            "describe(\n  'Regression - Currencies: Change currency precision',\n  async () => {",
            'Regression - Currencies: Change currency precision',
        ];
        yield 'concatenated strings' => [
            "describe('BO - Shop Parameters - Product Settings : Update Number of days for which '\n  + 'the product is considered \\'new\\'', async () => {",
            "BO - Shop Parameters - Product Settings : Update Number of days for which the product is considered 'new'",
        ];
        yield 'arrow function without async' => [
            "describe('BO - Orders - Orders : Filter the Orders table', () => {",
            'BO - Orders - Orders : Filter the Orders table',
        ];
        yield 'describe of the Playwright runner' => [
            "test.describe('BO - Login : Check links', () => {\n  test.describe.configure({mode: 'serial'});",
            'BO - Login : Check links',
        ];
        yield 'skipped describe of the Playwright runner' => [
            "test.describe.skip('BO - Login : Check links', () => {",
            'BO - Login : Check links',
        ];
        yield 'describe with a variable as title' => [
            "const title = 'x';\ndescribe(title, async () => {",
            null,
        ];
        yield 'no describe' => [
            "it('should login', async () => {",
            null,
        ];
    }
}

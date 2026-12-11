<?php

namespace Console\App\Service;

use Console\App\Service\Xray\Test;
use GuzzleHttp\Client;

class Xray
{
    public const JIRA_BROWSE_URL = 'https://prestashop-jira.atlassian.net/browse/';

    protected const API_URL = 'https://xray.cloud.getxray.app/api/v2/';

    protected const GITHUB_PATH_FIELD = 'customfield_10521';

    protected const NUM_PER_PAGE = 100;

    // Project TEST on Jira Cloud
    protected const PROJECT_ID = '10504';

    // Test repository folders holding the tests of the PrestaShop repository
    protected const FOLDERS = ['/Core', '/Modules'];

    protected Client $client;

    protected ?string $token = null;

    /**
     * @var array<string, Test>|null
     */
    protected ?array $automatedTests = null;

    public function __construct(
        protected ?string $clientId = null,
        protected ?string $clientSecret = null,
    ) {
        $this->client = new Client(['base_uri' => self::API_URL, 'timeout' => 30]);
    }

    /**
     * Automated tests of the Core and Modules folders, with or without a Github Path.
     *
     * @return array<Test>
     */
    public function findScenarios(?int $maxResults, bool $hasGithubPath): array
    {
        $tests = array_filter(
            $this->getAutomatedTests(),
            fn (Test $test): bool => $hasGithubPath === (null !== $test->githubPath)
        );

        return array_slice(array_values($tests), 0, $maxResults);
    }

    /**
     * @return array<Test>
     */
    protected function getAutomatedTests(): array
    {
        if (null === $this->automatedTests) {
            $this->automatedTests = [];
            foreach (self::FOLDERS as $folder) {
                foreach ($this->getFolderTests($folder) as $test) {
                    if ($test->isAutomated()) {
                        $this->automatedTests[$test->key] = $test;
                    }
                }
            }
        }

        return $this->automatedTests;
    }

    /**
     * Xray rejects a JQL matching more than 100 tests, so the folder is read page by page and filtered here.
     *
     * @return array<Test>
     */
    protected function getFolderTests(string $folder): array
    {
        $query = <<<'GRAPHQL'
            query ($projectId: String, $folder: FolderSearchInput, $limit: Int!, $start: Int) {
                getTests(projectId: $projectId, folder: $folder, limit: $limit, start: $start) {
                    total
                    results {
                        jira(fields: ["key", "summary", "status", "%s"])
                    }
                }
            }
            GRAPHQL;
        $query = sprintf($query, self::GITHUB_PATH_FIELD);

        $tests = [];
        $start = 0;
        do {
            $data = $this->graphQL($query, [
                'projectId' => self::PROJECT_ID,
                'folder' => ['path' => $folder, 'includeDescendants' => true],
                'limit' => self::NUM_PER_PAGE,
                'start' => $start,
            ]);
            $results = $data['getTests']['results'] ?? [];
            foreach ($results as $result) {
                $tests[] = Test::fromJiraFields($result['jira'] ?? [], self::GITHUB_PATH_FIELD);
            }
            $start += self::NUM_PER_PAGE;
        } while (!empty($results) && $start < ($data['getTests']['total'] ?? 0));

        return $tests;
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    protected function graphQL(string $query, array $variables): array
    {
        $response = $this->client->post('graphql', [
            'headers' => ['Authorization' => 'Bearer ' . $this->getToken()],
            'json' => ['query' => $query, 'variables' => $variables],
        ]);
        $body = json_decode((string) $response->getBody(), true);
        if (!empty($body['errors'])) {
            throw new \RuntimeException('Xray GraphQL error: ' . json_encode($body['errors']));
        }

        return $body['data'] ?? [];
    }

    protected function getToken(): string
    {
        if (null === $this->token) {
            if (empty($this->clientId) || empty($this->clientSecret)) {
                throw new \RuntimeException('XRAY_CLIENT_ID and XRAY_CLIENT_SECRET are required to query Xray Cloud');
            }
            $response = $this->client->post('authenticate', [
                'json' => ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret],
            ]);
            $this->token = (string) json_decode((string) $response->getBody());
        }

        return $this->token;
    }
}

<?php

namespace Snowcap\Emarsys\Tests\Integration;

use DateTimeImmutable;
use GuzzleHttp\Client as GuzzleClient;
use Http\Factory\Guzzle\RequestFactory;
use Http\Factory\Guzzle\StreamFactory;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\TestCase;
use Snowcap\Emarsys\Client;
use Snowcap\Emarsys\ClientInterface;
use Snowcap\Emarsys\Exception\AuthenticationException;
use Snowcap\Emarsys\Exception\ClientException;
use Snowcap\Emarsys\Exception\ServerException;

/**
 * Runs against the WSSE sandbox on v2. EmarsysOidcTest runs the same tests against v3 with a bearer token.
 */
class EmarsysTest extends TestCase
{
    protected Client $client;

    /**
     * @throws ClientException
     * @throws ServerException
     */
    protected function setUp(): void
    {
        $this->client = $this->createClient();

        try {
            // Same call as MentionMe's EmarsysService::testAuthentication
            $connectionTestResponse = $this->client->getFields();
        } catch (AuthenticationException) {
            $this->markTestSkipped('Emarsys rejected the credentials (401). Check them in your env or GitHub secrets');
        }

        if (0 !== $connectionTestResponse->getReplyCode()) {
            $this->markTestSkipped(
                'Problem connecting to Emarsys. Check credentials in phpunit.xml.dist or in github secrets'
            );
        }
    }

    protected function createClient(): Client
    {
        $username = getenv('EMARSYS_API_USERNAME');
        $secret = getenv('EMARSYS_API_SECRET');
        if (! $username || ! $secret) {
            $this->markTestSkipped('No Emarsys credentials are specified');
        }

        return new Client(
            new GuzzleClient(),
            new RequestFactory(),
            new StreamFactory(),
            $username,
            $secret,
            'https://suite0.emarsys.net/api/v2/'
        );
    }

    /**
     * @throws ServerException
     * @throws ClientException
     * @throws Exception
     */
    public function testItShouldGetAvailableLanguages(): void
    {
        $response = $this->client->getLanguages();

        // The language string values used to be all lowercase, but now they are capitalized
        $expectation = [
            'id'       => 'en',
            'language' => 'English',
        ];

        $this->assertContains($expectation, $response->getData());
    }

    /**
     * @throws ServerException
     * @throws ClientException
     * @throws Exception
     */
    public function testItShouldGetAvailableFields(): void
    {
        $response = $this->client->getFields();
        $expectation =
            [
                'id'               => 1,
                'name'             => 'First Name',
                'application_type' => 'shorttext',
                'string_id'        => 'first_name',
            ];

        $this->assertContains($expectation, $response->getData());
    }

    /**
     * Same request shape as MentionMe's EmarsysService::getSettings.
     *
     * @throws ServerException
     * @throws ClientException
     */
    public function testItShouldGetSettings(): void
    {
        $response = $this->client->getSettings();

        $this->assertSame(ClientInterface::API_REPLY_CODE_SUCCESS, $response->getReplyCode());
        $this->assertArrayHasKey('id', $response->getData());
        $this->assertArrayHasKey('environment', $response->getData());
    }

    /**
     * Same request shape as MentionMe's EmarsysService::getContactData. The contact doesn't exist, so this checks
     * the envelope rather than any contact's data.
     *
     * @throws ServerException
     * @throws ClientException
     */
    public function testItShouldGetContactData(): void
    {
        $response = $this->client->getContactData([
            'keyId'     => 'email',
            'keyValues' => ['integration-test-does-not-exist@example.com'],
            'fields'    => ['1', '2', '3', '31'],
        ]);

        $this->assertSame(ClientInterface::API_REPLY_CODE_SUCCESS, $response->getReplyCode());
        $this->assertArrayHasKey('result', $response->getData());
        $this->assertArrayHasKey('errors', $response->getData());
    }

    /**
     * Covers EmarsysService::getAllEmailCampaigns, getEmailCampaign and getEmailResponseSummary in one test, as the
     * last two need the id of a launched email from the first.
     *
     * @throws ServerException
     * @throws ClientException
     */
    public function testItShouldGetLaunchedEmailsAndTheirResponseSummary(): void
    {
        $response = $this->client->getEmails(ClientInterface::EMAIL_STATUS_CODE_LAUNCHED);

        $this->assertSame(ClientInterface::API_REPLY_CODE_SUCCESS, $response->getReplyCode());
        $this->assertIsArray($response->getData());

        if ($response->getData() === []) {
            $this->markTestIncomplete('No launched emails in the sandbox, so getEmail and the summary went unchecked');
        }

        $emailId = (string) $response->getData()[0]['id'];

        $email = $this->client->getEmail($emailId, []);
        $this->assertSame(ClientInterface::API_REPLY_CODE_SUCCESS, $email->getReplyCode());
        $this->assertEquals($emailId, $email->getData()['id']);

        $this->assertEmailResponseSummary($emailId);
    }

    /**
     * @throws ServerException
     * @throws ClientException
     */
    protected function assertEmailResponseSummary(string $emailId): void
    {
        $response = $this->client->getEmailResponseSummary(
            $emailId,
            (new DateTimeImmutable('-30 days'))->format('Y-m-d'),
            (new DateTimeImmutable())->format('Y-m-d')
        );
        $this->assertSame(ClientInterface::API_REPLY_CODE_SUCCESS, $response->getReplyCode());
        $this->assertArrayHasKey('sent', $response->getData());
    }
}

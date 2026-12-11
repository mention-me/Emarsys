<?php

namespace Snowcap\Emarsys\Tests\Unit;

use GuzzleHttp\Psr7\Response as Psr7Response;
use GuzzleHttp\Psr7\Utils;
use Http\Factory\Guzzle\RequestFactory;
use Http\Factory\Guzzle\StreamFactory;
use Http\Mock\Client as MockClient;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Snowcap\Emarsys\Client;
use Snowcap\Emarsys\ClientInterface;
use Snowcap\Emarsys\Exception\AuthenticationException;
use Snowcap\Emarsys\Exception\ClientException;
use Snowcap\Emarsys\Exception\ServerException;
use Snowcap\Emarsys\Response;

#[CoversClass(Client::class)]
#[UsesClass(Response::class)]
class ClientTest extends TestCase
{
    private Client $client;

    private MockClient $mockClient;

    protected function setUp(): void
    {
        $this->mockClient = new MockClient();
        $this->client = new Client(
            $this->mockClient,
            new RequestFactory(),
            new StreamFactory(),
            'dummy-api-username',
            'dummy-api-secret',
        );
    }

    /**
     * @throws ClientException
     */
    public function testItAddsFieldsMapping(): void
    {
        $customField1Id = 7147;
        $customField1StringId = 'myCustomField1';
        $customField2Id = 7148;
        $customField2StringId = 'myCustomField2';

        $mapping = [
            $customField1StringId => $customField1Id,
            $customField2StringId => $customField2Id,
        ];

        $this->client->addFieldsMapping($mapping);

        $resultField1Id = $this->client->getFieldId($customField1StringId);
        $resultField1StringId = $this->client->getFieldStringId($customField1Id);
        $resultField2Id = $this->client->getFieldId($customField2StringId);
        $resultField2StringId = $this->client->getFieldStringId($customField2Id);

        $this->assertEquals($customField1Id, $resultField1Id);
        $this->assertEquals($customField1StringId, $resultField1StringId);
        $this->assertEquals($customField2Id, $resultField2Id);
        $this->assertEquals($customField2StringId, $resultField2StringId);
    }

    /**
     * @throws ClientException
     */
    public function testItAddsChoicesMapping(): void
    {
        $customFieldId = 9999;
        $customFieldStringId = 'myCustomField';
        $customChoice1Id = 1;
        $customChoice1Name = 'myCustomChoice1';
        $customChoice2Id = 2;
        $customChoice2Name = 'myCustomChoice2';
        $customChoice3Id = 3;
        $customChoice3Name = 'myCustomChoice3';

        $this->client->addFieldsMapping([$customFieldStringId => $customFieldId]);

        $mapping = [
            $customFieldStringId => [
                $customChoice1Name => $customChoice1Id,
            ],
        ];

        /* Adding one choice first to test later that it is not overwritten by adding more choices */
        $this->client->addChoicesMapping($mapping);

        $mapping = [
            $customFieldStringId => [
                $customChoice2Name => $customChoice2Id,
                $customChoice3Name => $customChoice3Id,
            ],
        ];

        $this->client->addChoicesMapping($mapping);

        $resultChoice1Id = $this->client->getChoiceId($customFieldStringId, $customChoice1Name);
        $resultChoice1Name = $this->client->getChoiceName($customFieldStringId, $customChoice1Id);
        $resultChoice2Id = $this->client->getChoiceId($customFieldStringId, $customChoice2Name);
        $resultChoice2Name = $this->client->getChoiceName($customFieldStringId, $customChoice2Id);
        $resultChoice3Id = $this->client->getChoiceId($customFieldStringId, $customChoice3Name);
        $resultChoice3Name = $this->client->getChoiceName($customFieldStringId, $customChoice3Id);

        $this->assertEquals($customChoice1Id, $resultChoice1Id);
        $this->assertEquals($customChoice1Name, $resultChoice1Name);
        $this->assertEquals($customChoice2Id, $resultChoice2Id);
        $this->assertEquals($customChoice2Name, $resultChoice2Name);
        $this->assertEquals($customChoice3Id, $resultChoice3Id);
        $this->assertEquals($customChoice3Name, $resultChoice3Name);
    }

    /**
     * @throws ClientException
     */
    public function testItThrowsAnExceptionIfFieldDoesNotExist(): void
    {
        $this->expectException(ClientException::class);
        $this->expectExceptionMessage('Unrecognized field name "non-existing-field-name"');
        $this->client->getFieldId('non-existing-field-name');
    }

    /**
     * @throws ClientException
     */
    public function testItThrowsAnExceptionIfChoiceFieldDoesNotExist(): void
    {
        $this->expectException(ClientException::class);
        $this->expectExceptionMessage('Unrecognized field "non-existing-field-name" for choice "choice-name"');
        $this->client->getChoiceId('non-existing-field-name', 'choice-name');
    }

    /**
     * @throws ClientException
     */
    public function testItThrowsAnExceptionIfChoiceDoesNotExist(): void
    {
        $this->expectException(ClientException::class);
        $this->expectExceptionMessage('Unrecognized choice "choice-name" for field "myCustomField"');
        $fieldName = 'myCustomField';
        $mapping = [$fieldName => []];

        $this->client->addChoicesMapping($mapping);
        $this->client->getChoiceId($fieldName, 'choice-name');
    }

    /**
     * @throws ClientException
     */
    public function testItReturnsChoiceIdIfChoiceNameIsNotFound(): void
    {
        $fieldName = 'myCustomField';
        $choiceId = 1;
        $mapping = [$fieldName => []];

        $this->client->addChoicesMapping($mapping);
        $result = $this->client->getChoiceName($fieldName, $choiceId);

        $this->assertEquals($choiceId, $result);
    }

    /**
     * @throws ClientException
     * @throws ServerException
     * @throws Exception
     */
    public function testGetEmails(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('emails'));

        $this->mockClient->addResponse($expectedResponse);
        $response = $this->client->getEmails();
        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());

        $this->mockClient->addResponse($expectedResponse);
        $response = $this->client->getEmails(ClientInterface::EMAIL_STATUS_CODE_READY_TO_LAUNCH);
        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());

        $this->mockClient->addResponse($expectedResponse);
        $response = $this->client->getEmails(null, 123);
        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());

        $this->mockClient->addResponse($expectedResponse);
        $response = $this->client->getEmails(ClientInterface::EMAIL_STATUS_CODE_READY_TO_LAUNCH, 123);
        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());

        $this->mockClient->addResponse($expectedResponse);
        $response = $this->client->getEmails(
            ClientInterface::EMAIL_STATUS_CODE_READY_TO_LAUNCH,
            123,
            [ClientInterface::CAMPAIGN_TYPE_ON_EVENT]
        );
        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());

        $this->assertNotEmpty($response->getData());

        foreach ($response->getData() as $data) {
            $this->assertArrayHasKey('id', $data);
            $this->assertArrayHasKey('name', $data);
            $this->assertArrayHasKey('status', $data);
        }
    }

    /**
     * @throws ClientException
     * @throws ServerException
     * @throws Exception
     */
    public function testCreateEmail(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('createContact'));
        $this->mockClient->addResponse($expectedResponse);

        $data = [
            'language'       => 'en',
            'name'           => 'test api 010',
            'fromemail'      => 'sender@example.com',
            'fromname'       => 'sender email',
            'subject'        => 'subject here',
            'email_category' => '17',
            'html_source'    => '<html>Hello $First Name$,... </html>',
            'text_source'    => 'email text',
            'segment'        => 1121,
            'contactlist'    => 0,
            'unsubscribe'    => 1,
            'browse'         => 0,
        ];

        $response = $this->client->createEmail($data);

        $this->assertEquals(Response::REPLY_CODE_OK, $response->getReplyCode());
        $this->assertArrayHasKey('id', $response->getData());
    }

    /**
     * @throws ClientException
     * @throws ServerException
     */
    public function testGetContactIdSuccess(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('getContactId'));
        $this->mockClient->addResponse($expectedResponse);

        $response = $this->client->getContactId('3', 'sender@example.com');

        $expectedData = json_decode($expectedResponse->getBody(), true);
        $this->assertEquals($expectedData['data']['id'], $response);
    }

    /**
     * @throws ClientException
     * @throws ServerException
     * @throws Exception
     */
    public function testItReturnsContactData(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('getContactData'));
        $this->mockClient->addResponse($expectedResponse);

        $response = $this->client->getContactData([]);

        $this->assertEquals("123456", $response->getData()['result'][0]['emailId']);
    }

    /**
     * @throws ClientException
     * @throws ServerException
     * @throws Exception
     */
    public function testItCreatesContact(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('createContact'));
        $this->mockClient->addResponse($expectedResponse);

        $data = [
            '3'      => 'recipient@example.com',
            'source' => '123',
        ];
        $response = $this->client->createContact($data);

        $this->assertEquals(2140, $response->getData()['id']);
    }

    public function testItCanGetFields(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('getFields'));

        $this->mockClient->addResponse($expectedResponse);

        $this->assertCount(72, $this->client->getFields()->getData());
    }

    public function testItCanGetSettings(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('getSettings'));

        $this->mockClient->addResponse($expectedResponse);

        $this->assertEquals(2230, $this->client->getSettings()->getData()["id"]);
    }

    /**
     * @throws ClientException
     * @throws ServerException
     */
    public function testThrowsExceptionIfJsonDepthExceedsLimit(): void
    {
        $this->expectException(ClientException::class);
        $this->expectExceptionMessage('JSON response could not be decoded, maximum depth reached.');
        $nestedStructure = [];
        for ($i = 0; $i < 511; ++$i) {
            $nestedStructure = [$nestedStructure];
        }

        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")
            ->willReturn(Utils::streamFor(json_encode($nestedStructure, JSON_THROW_ON_ERROR)));

        $this->mockClient->addResponse($expectedResponse);

        $this->client->createContact([]);
    }

    /**
     * @throws ClientException
     * @throws ServerException
     * @throws Exception
     */
    public function testItReturnsEmailResponseSummary(): void
    {
        $expectedResponse = $this->createMock(ResponseInterface::class);
        $expectedResponse->method("getBody")->willReturn($this->createExpectedResponse('getEmailResponseSummary'));
        $this->mockClient->addResponse($expectedResponse);

        $response = $this->client->getEmailResponseSummary(12345);

        $this->assertEquals(90, $response->getData()['sent']);
    }

    public function testItSendsWsseWhenNoAccessTokenIsSet(): void
    {
        $this->mockClient->addResponse(new Psr7Response(200, [], '{"replyCode":0,"replyText":"OK","data":[]}'));

        $this->client->getFields();

        $request = $this->mockClient->getLastRequest();
        $this->assertStringStartsWith('UsernameToken Username="dummy-api-username"', $request->getHeaderLine('X-WSSE'));
        $this->assertFalse($request->hasHeader('Authorization'));
    }

    public function testItSendsABearerTokenToV3WhenAnAccessTokenIsSet(): void
    {
        $client = new Client(
            $this->mockClient,
            new RequestFactory(),
            new StreamFactory(),
            '',
            '',
            Client::LIVE_V3_BASE_URL,
            accessToken: 'dummy-access-token',
        );
        $this->mockClient->addResponse(new Psr7Response(200, [], '{"replyCode":0,"replyText":"OK","data":[]}'));

        $client->getFields();

        $request = $this->mockClient->getLastRequest();
        $this->assertSame('Bearer dummy-access-token', $request->getHeaderLine('Authorization'));
        $this->assertFalse($request->hasHeader('X-WSSE'));
        // v3 rejects a double slash in the path with a 403
        $this->assertSame('https://api.emarsys.net/api/v3/field', (string) $request->getUri());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAccessTokens(): array
    {
        return [
            'empty'            => [''],
            'trailing newline' => ["dummy-access-token\n"],
            'space'            => ['dummy access-token'],
        ];
    }

    #[DataProvider('invalidAccessTokens')]
    public function testItRejectsAnInvalidAccessTokenWithoutEchoingIt(string $accessToken): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The Emarsys access token is empty or has invalid characters.');

        new Client(
            $this->mockClient,
            new RequestFactory(),
            new StreamFactory(),
            '',
            '',
            Client::LIVE_V3_BASE_URL,
            accessToken: $accessToken,
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unauthorizedBodies(): array
    {
        return [
            'JSON body'     => ['{"replyCode":1,"replyText":"Unauthorized","data":""}'],
            'non-JSON body' => ['<html>Unauthorized</html>'],
        ];
    }

    #[DataProvider('unauthorizedBodies')]
    public function testItThrowsAnAuthenticationExceptionOn401(string $body): void
    {
        $this->mockClient->addResponse(new Psr7Response(401, [], $body));

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionCode(401);
        $this->expectExceptionMessage('Emarsys rejected the credentials: 401 Unauthorized');

        $this->client->getFields();
    }

    private function createExpectedResponse(string $fileName): StreamInterface
    {
        return Utils::streamFor(file_get_contents(__DIR__ . '/TestData/' . $fileName . '.json'));
    }
}

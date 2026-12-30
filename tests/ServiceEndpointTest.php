<?php
declare(strict_types=1);

namespace Attlaz;

use Attlaz\Model\Exception\RequestException;
use Attlaz\Model\Service\ServiceOperationRequest;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Provider\GenericProvider;
use PHPUnit\Framework\TestCase;

/** Needs no credentials: the answers come from a mock handler. */
class ServiceEndpointTest extends TestCase
{
    private function clientAnswering(int $status, string $body): Client
    {
        $client = new Client();
        $client->authWithToken('dummy-token-not-used');
        /** @var GenericProvider $provider */
        $provider = (new \ReflectionProperty(Client::class, 'provider'))->getValue($client);
        $provider->setHttpClient(new HttpClient(['handler' => HandlerStack::create(new MockHandler([new Response($status, [], $body)]))]));

        return $client;
    }

    private function failureOf(int $status, string $body): RequestException
    {
        try {
            $this->clientAnswering($status, $body)->getServiceEndpoint()->sendServiceOperationRequest(new ServiceOperationRequest('con1', 'getLight'));
        } catch (RequestException $exception) {
            return $exception;
        }
        $this->fail('Expected the operation to fail');
    }

    public function testNotFoundSaysWhatWasNotFound(): void
    {
        $exception = $this->failureOf(404, '{"error":{"type":"invalid_request_error","code":"resource_missing","message":"Light not found: 7"}}');

        $this->assertSame('Light not found: 7 (404 POST /services/con1/getLight)', $exception->getMessage());
        $this->assertSame(404, $exception->httpCode);
        $this->assertSame('resource_missing', $exception->apiErrorCode);
    }

    public function testServerErrorKeepsItsStatus(): void
    {
        $exception = $this->failureOf(502, '{"error":{"type":"api_error","code":"provider_unreachable","message":"Could not reach example.com"}}');

        $this->assertSame(502, $exception->httpCode);
        $this->assertSame('Could not reach example.com (502 POST /services/con1/getLight)', $exception->getMessage());
    }

    public function testAnswerThatIsNotFromTheApiKeepsGuzzlesMessage(): void
    {
        $exception = $this->failureOf(502, '<html>Bad Gateway</html>');

        $this->assertSame(502, $exception->httpCode);
        $this->assertStringContainsString('502', $exception->getMessage());
        $this->assertNull($exception->apiErrorCode);
    }

    public function testOtherLookupsStillAnswerNullOnNotFound(): void
    {
        $this->assertNull($this->clientAnswering(404, '{"error":{"message":"Not Found"}}')->getServiceEndpoint()->requestObject('/anything'));
    }
}

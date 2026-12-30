<?php
declare(strict_types=1);

namespace Attlaz\Model\Exception;

use GuzzleHttp\Exception\BadResponseException;

class RequestException extends \Exception
{
    public int $httpCode = 0;

    /** The API's own error code, such as `resource_missing`, when it sent one */
    public string|null $apiErrorCode = null;

    /**
     * The API's message when the answer has one, else Guzzle's, which is always kept as the previous exception.
     *
     * The request is named after it: a flow's result shows only this text, and "Internal Server Error" says nothing.
     */
    public static function fromResponse(BadResponseException $ex): self
    {
        $body = \json_decode((string)$ex->getResponse()->getBody(), true);
        $error = \is_array($body) && \is_array($body['error'] ?? null) ? $body['error'] : [];
        $message = $error['message'] ?? null;
        $code = $error['code'] ?? null;

        $httpCode = $ex->getResponse()->getStatusCode();

        $exception = new self(
            \is_string($message) && $message !== ''
                ? $message . ' (' . $httpCode . ' ' . $ex->getRequest()->getMethod() . ' ' . $ex->getRequest()->getUri()->getPath() . ')'
                : $ex->getMessage(),
            0,
            $ex,
        );
        $exception->httpCode = $httpCode;
        $exception->apiErrorCode = \is_string($code) ? $code : null;

        return $exception;
    }
}

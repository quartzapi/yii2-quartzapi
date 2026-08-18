<?php

namespace quartzapi\yii2\Exception;

class QuartzApiHttpException extends QuartzApiException
{
    /** @var int */
    private $statusCode;

    /** @var string */
    private $responseBody;

    public function __construct(string $message, int $statusCode = 0, string $responseBody = '', $previous = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }
}

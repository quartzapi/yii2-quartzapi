<?php

namespace quartzapi\yii2;

use quartzapi\yii2\Exception\QuartzApiException;
use quartzapi\yii2\Exception\QuartzApiHttpException;
use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\httpclient\Client;
use yii\httpclient\Response;
use yii\web\Response as WebResponse;

/**
 * Yii2 client for QuartzAPI (generate-document + PDF download).
 *
 * Example config (common/config/main-local.php):
 *
 * ```php
 * 'components' => [
 *     'quartzApi' => [
 *         'class' => \quartzapi\yii2\QuartzApiClient::class,
 *         'apiKey' => $params['quartzApiKey'],
 *         // 'baseUrl' => 'https://backend.quartzapi.com',
 *     ],
 * ],
 * ```
 */
class QuartzApiClient extends Component
{
    /** QuartzAPI backend base URL (no trailing slash). */
    public $baseUrl = 'https://backend.quartzapi.com';

    /** Bearer API key (account key). */
    public $apiKey;

    /** HTTP timeout in seconds. */
    public $timeout = 120;

    /** @var Client|null */
    private $_http;

    public function init()
    {
        parent::init();
        if ($this->apiKey === null || $this->apiKey === '') {
            throw new InvalidConfigException('QuartzApiClient::$apiKey is required.');
        }
        $this->baseUrl = rtrim((string) $this->baseUrl, '/');
    }

    /**
     * Generate a PDF document from template + data.
     *
     * @param string $templateCode Active template code (e.g. INVOICE_V1)
     * @param array<string, mixed> $data Data payload (typically with a master key)
     * @param array{
     *     outputFormat?: string,
     *     externalId?: string,
     *     folderId?: string
     * } $options
     * @throws QuartzApiHttpException
     * @throws QuartzApiException
     */
    public function generateDocument(string $templateCode, array $data, array $options = []): GenerateDocumentResult
    {
        $payload = array_filter([
            'templateCode' => $templateCode,
            'data' => $data,
            'outputFormat' => $options['outputFormat'] ?? 'pdf',
            'externalId' => $options['externalId'] ?? null,
            'folderId' => $options['folderId'] ?? null,
        ], static function ($v) {
            return $v !== null && $v !== '';
        });

        $response = $this->request(
            'POST',
            $this->routeUrl('api/v1-jobs/generate-document'),
            ['json' => $payload]
        );

        $body = $this->decodeJson($response);
        $result = GenerateDocumentResult::fromApiResponse($body);

        if ($result->documentId === '') {
            throw new QuartzApiException('generate-document succeeded but result.documentId is missing.');
        }

        return $result;
    }

    /**
     * Download PDF bytes (by documentId or absolute downloadUrl).
     *
     * @throws QuartzApiHttpException
     * @throws QuartzApiException
     */
    public function downloadPdf(string $documentIdOrUrl): string
    {
        $url = $this->resolveDownloadUrl($documentIdOrUrl);
        $response = $this->request('GET', $url);

        if (!$response->isOk) {
            throw new QuartzApiHttpException(
                'PDF download failed.',
                (int) $response->statusCode,
                (string) $response->content
            );
        }

        $content = (string) $response->content;
        if ($content === '') {
            throw new QuartzApiException('PDF download returned an empty body.');
        }

        return $content;
    }

    /**
     * Generate and download the PDF in one call.
     *
     * @param array<string, mixed> $data
     * @param array{outputFormat?: string, externalId?: string, folderId?: string} $options
     * @return array{content: string, result: GenerateDocumentResult}
     * @throws QuartzApiHttpException
     * @throws QuartzApiException
     */
    public function generateAndDownload(string $templateCode, array $data, array $options = []): array
    {
        $result = $this->generateDocument($templateCode, $data, $options);
        $url = $result->downloadUrl !== '' ? $result->downloadUrl : $result->documentId;
        $content = $this->downloadPdf($url);

        return [
            'content' => $content,
            'result' => $result,
        ];
    }

    /**
     * Generate, download, and send the PDF as a Yii HTTP response (attachment or inline).
     *
     * @param array<string, mixed> $data
     * @param array{
     *     outputFormat?: string,
     *     externalId?: string,
     *     folderId?: string,
     *     fileName?: string,
     *     inline?: bool
     * } $options
     * @throws QuartzApiHttpException
     * @throws QuartzApiException
     */
    public function sendPdfResponse(string $templateCode, array $data, array $options = []): WebResponse
    {
        $bundle = $this->generateAndDownload($templateCode, $data, $options);
        /** @var GenerateDocumentResult $result */
        $result = $bundle['result'];
        $fileName = (string) ($options['fileName'] ?? $result->fileName ?: 'document.pdf');
        $inline = (bool) ($options['inline'] ?? false);

        return Yii::$app->response->sendContentAsFile(
            $bundle['content'],
            $fileName,
            [
                'mimeType' => $result->mimeType ?: 'application/pdf',
                'inline' => $inline,
            ]
        );
    }

    protected function getHttpClient(): Client
    {
        if ($this->_http === null) {
            $this->_http = new Client([
                'transport' => 'yii\httpclient\CurlTransport',
            ]);
        }

        return $this->_http;
    }

    /**
     * @param array{json?: array<string, mixed>} $options
     * @throws QuartzApiHttpException
     */
    protected function request(string $method, string $url, array $options = []): Response
    {
        $req = $this->getHttpClient()
            ->createRequest()
            ->setMethod($method)
            ->setUrl($url)
            ->setOptions([
                CURLOPT_TIMEOUT => (int) $this->timeout,
                CURLOPT_CONNECTTIMEOUT => min(30, (int) $this->timeout),
            ])
            ->addHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json, application/pdf, */*',
            ]);

        if (isset($options['json'])) {
            $req->addHeaders(['Content-Type' => 'application/json'])
                ->setContent(json_encode($options['json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        try {
            $response = $req->send();
        } catch (\Throwable $e) {
            throw new QuartzApiException('HTTP request failed: ' . $e->getMessage(), 0, $e);
        }

        if (!$response->isOk) {
            $body = (string) $response->content;
            $message = $this->extractErrorMessage($body) ?: ('QuartzAPI HTTP ' . $response->statusCode);
            throw new QuartzApiHttpException($message, (int) $response->statusCode, $body);
        }

        return $response;
    }

    protected function routeUrl(string $route, array $query = []): string
    {
        $query = array_merge(['r' => $route], $query);
        return $this->baseUrl . '/index.php?' . http_build_query($query);
    }

    protected function resolveDownloadUrl(string $documentIdOrUrl): string
    {
        if (preg_match('#^https?://#i', $documentIdOrUrl)) {
            return $documentIdOrUrl;
        }

        return $this->routeUrl('api/v1-documents/download', ['uid' => $documentIdOrUrl]);
    }

    /**
     * @return array<string, mixed>
     * @throws QuartzApiException
     */
    protected function decodeJson(Response $response): array
    {
        $raw = (string) $response->content;
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new QuartzApiException('Invalid JSON response from QuartzAPI.');
        }

        return $data;
    }

    protected function extractErrorMessage(string $body): string
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return '';
        }
        foreach (['message', 'name', 'error'] as $key) {
            if (!empty($data[$key]) && is_string($data[$key])) {
                return $data[$key];
            }
        }

        return '';
    }
}

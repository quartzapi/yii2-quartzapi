# quartzapi/yii2-quartzapi

Yii2 extension to generate PDFs with [QuartzAPI](https://quartzapi.com): visual template + JSON → PDF over REST.

## Requirements

- PHP 7.4+
- Yii2 `~2.0.45`
- `yiisoft/yii2-httpclient`
- A QuartzAPI account, API key, and an active template code (e.g. `INVOICE_V1`)

## Installation

### Local path (monorepo / development)

In your Yii2 project's `composer.json`:

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "extensions/yii2-quartzapi"
    }
  ],
  "require": {
    "quartzapi/yii2-quartzapi": "@dev"
  }
}
```

Then:

```bash
composer update quartzapi/yii2-quartzapi
```

### Packagist (once published)

```bash
composer require quartzapi/yii2-quartzapi
```

## Configuration

In `common/config/main-local.php` (or equivalent):

```php
'components' => [
    'quartzApi' => [
        'class' => \quartzapi\yii2\QuartzApiClient::class,
        'apiKey' => $params['quartzApiKey'], // or getenv('QUARTZAPI_KEY')
        'baseUrl' => 'https://backend.quartzapi.com',
        // 'timeout' => 120,
    ],
],
```

## Quick start

```php
use quartzapi\yii2\Exception\QuartzApiException;

$data = [
    'master' => [
        'invoice_number' => 'INV-2026-0042',
        'grand_total' => 1329.80,
        'items' => [ /* … */ ],
    ],
];

// Generate + download + HTTP response (inline / attachment)
return Yii::$app->quartzApi->sendPdfResponse('INVOICE_V1', $data, [
    'externalId' => 'INV-2026-0042',
    'fileName' => 'Invoice.pdf',
    'inline' => true,
]);
```

### Generate only (metadata, no download)

```php
$result = Yii::$app->quartzApi->generateDocument('INVOICE_V1', $data, [
    'externalId' => 'INV-2026-0042',
    // 'folderId' => 'fld_…',
]);

// $result->documentId, downloadUrl, fileName, jobId, …
```

### Generate and get PDF bytes

```php
$bundle = Yii::$app->quartzApi->generateAndDownload('INVOICE_V1', $data);
$pdfBinary = $bundle['content'];
$meta = $bundle['result'];
```

### Download only

```php
$pdf = Yii::$app->quartzApi->downloadPdf($result->documentId);
// or: downloadPdf($result->downloadUrl);
```

## API endpoints used

| Operation | Method | Route |
|-----------|--------|-------|
| Generate PDF | `POST` | `api/v1-jobs/generate-document` |
| Download     | `GET`  | `api/v1-documents/download&uid=…` |

Auth: `Authorization: Bearer <apiKey>` header.

Minimal generate body:

```json
{
  "templateCode": "INVOICE_V1",
  "outputFormat": "pdf",
  "externalId": "optional-unique-id",
  "data": { "master": { } }
}
```

## Exceptions

- `quartzapi\yii2\Exception\QuartzApiException` — generic errors / empty body / invalid JSON
- `quartzapi\yii2\Exception\QuartzApiHttpException` — non-2xx HTTP (`getStatusCode()`, `getResponseBody()`)

## Examples

See the [`examples/`](examples/) folder:

- `config-snippet.php` — Yii component config
- `InvoiceController.php` — PDF download action

## License

MIT

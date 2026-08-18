<?php

namespace quartzapi\yii2;

/**
 * Result of POST generate-document.
 */
class GenerateDocumentResult
{
    /** @var string */
    public $jobId;

    /** @var string */
    public $status;

    /** @var string */
    public $documentId;

    /** @var string */
    public $fileName;

    /** @var string */
    public $mimeType;

    /** @var int */
    public $sizeBytes;

    /** @var string */
    public $downloadUrl;

    /** @var string */
    public $templateCode;

    /** @var int */
    public $templateVersion;

    /** @var string|null */
    public $folderId;

    /** @var array<string, mixed> */
    public $raw;

    /**
     * @param array<string, mixed> $response Full API JSON body
     */
    public static function fromApiResponse(array $response): self
    {
        $result = is_array($response['result'] ?? null) ? $response['result'] : [];
        $dto = new self();
        $dto->jobId = (string) ($response['jobId'] ?? '');
        $dto->status = (string) ($response['status'] ?? '');
        $dto->documentId = (string) ($result['documentId'] ?? '');
        $dto->fileName = (string) ($result['fileName'] ?? 'document.pdf');
        $dto->mimeType = (string) ($result['mimeType'] ?? 'application/pdf');
        $dto->sizeBytes = (int) ($result['sizeBytes'] ?? 0);
        $dto->downloadUrl = (string) ($result['downloadUrl'] ?? '');
        $dto->templateCode = (string) ($result['templateCode'] ?? '');
        $dto->templateVersion = (int) ($result['templateVersion'] ?? 0);
        $dto->folderId = isset($result['folderId']) && $result['folderId'] !== null && $result['folderId'] !== ''
            ? (string) $result['folderId']
            : null;
        $dto->raw = $response;

        return $dto;
    }
}

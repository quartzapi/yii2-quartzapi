<?php

namespace app\controllers;

use quartzapi\yii2\Exception\QuartzApiException;
use Yii;
use yii\web\Controller;
use yii\web\ServerErrorHttpException;

/**
 * Example: generate an invoice PDF and send it to the browser.
 *
 * Prerequisite: `quartzApi` component configured (see config-snippet.php).
 */
class InvoiceController extends Controller
{
    public function actionDownloadPdf($id)
    {
        // Replace with real data from your model (Active Record / DTO).
        $data = [
            'master' => [
                'invoice_number' => 'INV-2026-0042',
                'date' => date('Y-m-d'),
                'customer_name' => 'Acme Corporation',
                'grand_total' => 1329.80,
                'items' => [
                    [
                        'description' => 'Web Development Services',
                        'quantity' => 10,
                        'price' => 85.00,
                        'total' => 850.00,
                    ],
                ],
            ],
        ];

        try {
            return Yii::$app->quartzApi->sendPdfResponse('INVOICE_V1', $data, [
                'externalId' => 'INV-2026-0042',
                'fileName' => 'Invoice-2026-0042.pdf',
                'inline' => true,
            ]);
        } catch (QuartzApiException $e) {
            Yii::error($e->getMessage(), __METHOD__);
            throw new ServerErrorHttpException('PDF generation failed.');
        }
    }

    /**
     * Alternative: generate + download into memory only (e.g. email attachment).
     */
    public function actionPdfBytes($id)
    {
        $data = [
            'master' => [
                'invoice_number' => 'INV-2026-0042',
                'items' => [],
            ],
        ];

        $bundle = Yii::$app->quartzApi->generateAndDownload('INVOICE_V1', $data, [
            'externalId' => 'INV-' . $id,
        ]);

        // $bundle['content'] = PDF binary
        // $bundle['result']->documentId, fileName, downloadUrl, …

        return $this->asJson([
            'documentId' => $bundle['result']->documentId,
            'fileName' => $bundle['result']->fileName,
            'sizeBytes' => strlen($bundle['content']),
        ]);
    }
}

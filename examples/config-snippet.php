<?php

/**
 * Snippet to add to common/config/main-local.php (or params + components).
 */

return [
    'components' => [
        'quartzApi' => [
            'class' => \quartzapi\yii2\QuartzApiClient::class,
            'apiKey' => getenv('QUARTZAPI_KEY') ?: 'YOUR_API_KEY',
            'baseUrl' => 'https://backend.quartzapi.com',
            // 'timeout' => 120,
        ],
    ],
];

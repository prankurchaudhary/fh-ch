
<?php

require __DIR__ . '/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/.env');

$s3 = new Aws\S3\S3Client([
    'region' => $_SERVER['CHOWZTER_S3_REGION'] ?? 'ap-south-1',
    'version' => 'latest',
    'credentials' => [
        'key' => $_SERVER['S3_STORAGE_KEY'],
        'secret' => $_SERVER['S3_STORAGE_SECRET'],
    ],
]);

try {
    $result = $s3->listObjectsV2([
        'Bucket' => 'chowzter-assets',
        'MaxKeys' => 1000,
    ]);

    echo "Objects found: " . count($result['Contents'] ?? []) . "\n\n";

    foreach ($result['Contents'] ?? [] as $object) {
        echo $object['Key'] . "\n";
    }

    if (!empty($result['IsTruncated'])) {
        echo "\nMore than 1000 objects exist. Listing truncated.\n";
    }

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}


<?php

require __DIR__ . '/vendor/autoload.php';

(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/.env');

$key = $_SERVER['S3_STORAGE_KEY'] ?? '';
$secret = $_SERVER['S3_STORAGE_SECRET'] ?? '';
$region = $_SERVER['CHOWZTER_S3_REGION'] ?? 'ap-south-1';

if ($key === '' || $secret === '') {
    exit("ERROR: AWS credentials are not loaded from .env.local\n");
}

$s3 = new Aws\S3\S3Client([
    'region' => $region,
    'version' => 'latest',
    'credentials' => [
        'key' => $key,
        'secret' => $secret,
    ],
]);

try {
    $result = $s3->listObjectsV2([
        'Bucket' => 'chowzter-assets',
        'MaxKeys' => 5,
    ]);

    echo "S3 connection successful\n";
    echo "Objects found: " . count($result['Contents'] ?? []) . "\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

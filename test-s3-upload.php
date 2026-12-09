
<?php

require __DIR__ . '/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(__DIR__ . '/.env');

$s3 = new Aws\S3\S3Client([
    'region' => $_SERVER['CHOWZTER_S3_REGION'],
    'version' => 'latest',
    'credentials' => [
        'key' => $_SERVER['S3_STORAGE_KEY'],
        'secret' => $_SERVER['S3_STORAGE_SECRET'],
    ],
]);

try {
    // $s3->putObject([
    //     'Bucket' => 'chowzter-assets',
    //     'Key' => 'test/chowzter-test.txt',
    //     'Body' => 'Chowzter S3 integration test',
    // ]);

    echo "Upload successful\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Read/check object existence
$exists = $s3->doesObjectExist(
    'chowzter-assets',
    'test/chowzter-test.txt'
);

echo "Object exists: " . ($exists ? 'Yes' : 'No') . "\n";

// Delete test object
$s3->deleteObject([
    'Bucket' => 'chowzter-assets',
    'Key' => 'test/chowzter-test.txt',
]);

echo "Delete successful\n";

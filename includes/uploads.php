<?php
declare(strict_types=1);

function store_uploaded_image(string $field, string $category): ?string
{
    $directories = [
        'rewards' => 'rewards',
        'promos' => 'promos',
    ];
    if (!isset($directories[$category])) {
        throw new InvalidArgumentException('Unsupported image upload category.');
    }

    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload did not complete. Please choose the image again.');
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Choose an image smaller than 5 MB.');
    }

    $imageInfo = $temporaryPath !== '' ? getimagesize($temporaryPath) : false;
    if ($imageInfo === false || $imageInfo[0] > 6000 || $imageInfo[1] > 6000) {
        throw new RuntimeException('Choose a valid image no larger than 6000 × 6000 pixels.');
    }

    $extensions = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    $imageType = (int) ($imageInfo[2] ?? 0);
    if (!isset($extensions[$imageType])) {
        throw new RuntimeException('Use a JPG, PNG, or WebP image.');
    }

    $folder = $directories[$category];
    $absoluteDirectory = dirname(__DIR__) . '/assets/uploads/' . $folder;
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        throw new RuntimeException('The image upload folder could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$imageType];
    if (!move_uploaded_file($temporaryPath, $absoluteDirectory . '/' . $filename)) {
        throw new RuntimeException('The image could not be saved. Please try again.');
    }

    return 'assets/uploads/' . $folder . '/' . $filename;
}

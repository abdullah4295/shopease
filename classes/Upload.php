<?php
/**
 * Upload - Secure File Upload Handler
 * Validates file sizes, MIME types, binary file content, randomizes file names, and isolates uploads.
 */

class Upload {
    private const MAX_IMAGE_SIZE = 5242880; // 5 MB
    private const MAX_MODEL_SIZE = 10485760; // 10 MB

    private const ALLOWED_IMAGE_TYPES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp'
    ];

    private const ALLOWED_MODEL_EXTENSIONS = ['glb', 'gltf', 'usdz'];

    /**
     * Upload product 2D image with deep binary content inspection
     */
    public static function image(array $file, string $subDir = 'products'): array {
        $subDir = self::validateSubDir($subDir);
        if ($subDir === null) {
            return ['success' => false, 'message' => 'Invalid upload destination.'];
        }

        $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($errorCode)) {
            return ['success' => false, 'message' => 'Invalid uploaded file data.'];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::getErrorMessage($errorCode)];
        }

        if (!self::hasValidFileFields($file)) {
            return ['success' => false, 'message' => 'Invalid uploaded file data.'];
        }

        if ((float)$file['size'] > self::MAX_IMAGE_SIZE) {
            return ['success' => false, 'message' => 'Image exceeds maximum allowed size of 5MB.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset(self::ALLOWED_IMAGE_TYPES[$ext]) || $mimeType !== self::ALLOWED_IMAGE_TYPES[$ext]) {
            return ['success' => false, 'message' => 'Invalid image format. Allowed formats: JPG, PNG, WEBP.'];
        }

        // Deep Content Verification: verify true raster image payload via getimagesize()
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['success' => false, 'message' => 'Uploaded file is not a valid image or is corrupted.'];
        }

        $targetDir = ROOT_PATH . '/assets/uploads/' . trim($subDir, '/');
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['success' => false, 'message' => 'Failed to prepare upload destination.'];
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'Failed to save uploaded image.'];
        }

        return [
            'success'  => true,
            'filename' => $randomName,
            'path'     => 'assets/uploads/' . trim($subDir, '/') . '/' . $randomName
        ];
    }

    /**
     * Upload 3D model (.glb, .gltf, .usdz) with binary magic bytes validation
     */
    public static function model3D(array $file, string $subDir = 'models'): array {
        $subDir = self::validateSubDir($subDir);
        if ($subDir === null) {
            return ['success' => false, 'message' => 'Invalid upload destination.'];
        }

        $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (!is_int($errorCode)) {
            return ['success' => false, 'message' => 'Invalid uploaded file data.'];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::getErrorMessage($errorCode)];
        }

        if (!self::hasValidFileFields($file)) {
            return ['success' => false, 'message' => 'Invalid uploaded file data.'];
        }

        if ((float)$file['size'] > self::MAX_MODEL_SIZE) {
            return ['success' => false, 'message' => '3D model exceeds maximum allowed size of 10MB.'];
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_MODEL_EXTENSIONS, true)) {
            return ['success' => false, 'message' => 'Invalid 3D model format. Allowed: .glb, .gltf, .usdz.'];
        }

        // Validate binary header content based on 3D file type
        if ($ext === 'glb') {
            $handle = @fopen($file['tmp_name'], 'rb');
            if (!$handle) {
                return ['success' => false, 'message' => 'Cannot read uploaded file.'];
            }
            $header = fread($handle, 4);
            fclose($handle);
            if ($header !== 'glTF') {
                return ['success' => false, 'message' => 'Corrupt or invalid .glb binary file (magic bytes mismatch).'];
            }
        } elseif ($ext === 'gltf') {
            $content = @file_get_contents($file['tmp_name']);
            $parsed = is_string($content) ? @json_decode($content, true) : null;
            if (!$parsed || !isset($parsed['asset'])) {
                return ['success' => false, 'message' => 'Corrupt or invalid .gltf JSON model structure.'];
            }
        } elseif ($ext === 'usdz') {
            $handle = @fopen($file['tmp_name'], 'rb');
            if (!$handle) {
                return ['success' => false, 'message' => 'Cannot read uploaded file.'];
            }
            $header = fread($handle, 2);
            fclose($handle);
            if ($header !== "PK") {
                return ['success' => false, 'message' => 'Corrupt or invalid .usdz package (zip header mismatch).'];
            }
        }

        $targetDir = ROOT_PATH . '/assets/uploads/' . trim($subDir, '/');
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['success' => false, 'message' => 'Failed to prepare upload destination.'];
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $targetDir . '/' . $randomName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'message' => 'Failed to save uploaded 3D model.'];
        }

        return [
            'success'  => true,
            'filename' => $randomName,
            'path'     => 'assets/uploads/' . trim($subDir, '/') . '/' . $randomName
        ];
    }

    private static function getErrorMessage(int $code): string {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds upload size limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            default => 'Unknown upload error.'
        };
    }

    private static function validateSubDir(string $subDir): ?string {
        return preg_match('/\A[a-zA-Z0-9_-]+\z/', $subDir) ? $subDir : null;
    }

    private static function hasValidFileFields(array $file): bool {
        return isset($file['name'], $file['tmp_name'], $file['size'])
            && is_string($file['name'])
            && is_string($file['tmp_name'])
            && is_numeric($file['size'])
            && is_finite((float)$file['size'])
            && (float)$file['size'] >= 0;
    }
}

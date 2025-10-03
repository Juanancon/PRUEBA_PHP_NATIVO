<?php

declare(strict_types=1);

namespace App\Application\Controller;

use App\Domain\Service\LoggerInterface;

/**
 * Upload Controller
 */
class UploadController extends BaseController
{
    private LoggerInterface $logger;
    private string $uploadDir;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
        $this->uploadDir = __DIR__ . '/../../../public/uploads/covers/';

        // Create upload directory if it doesn't exist
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Upload book cover (POST /api/upload/cover)
     */
    public function uploadCover(): void
    {
        try {
            // Check if file was uploaded
            if (!isset($_FILES['cover']) || $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
                $this->errorResponse('No file uploaded or upload error', 400);
                return;
            }

            $file = $_FILES['cover'];

            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowedTypes)) {
                $this->errorResponse('Invalid file type. Only JPEG, PNG and WebP are allowed', 400);
                return;
            }

            // Validate file size (max 5MB)
            if ($file['size'] > 5 * 1024 * 1024) {
                $this->errorResponse('File too large. Maximum size is 5MB', 400);
                return;
            }

            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('cover_', true) . '.' . $extension;
            $filepath = $this->uploadDir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                $this->errorResponse('Failed to save uploaded file', 500);
                return;
            }

            $this->logger->info("Cover uploaded successfully", ['filename' => $filename]);

            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'filename' => $filename,
                    'url' => '/uploads/covers/' . $filename,
                ],
            ]);
        } catch (\Exception $e) {
            $this->logger->error("Failed to upload cover", ['error' => $e->getMessage()]);
            $this->errorResponse($e->getMessage(), 500);
        }
    }
}

<?php
/**
 * File Serving Endpoint
 * Safely serves files from storage directory
 */

require_once __DIR__ . '/../bootstrap.php';

// Parse the requested file path
$requestPath = $_GET['path'] ?? '';
if (empty($requestPath)) {
    http_response_code(400);
    echo json_encode(['error' => 'File path required']);
    exit;
}

// Sanitize path to prevent directory traversal
$safePath = sanitizePath($requestPath);

// Only allow serving from uploads directory (PHP 7+ compatible)
if (strpos($safePath, 'uploads/') !== 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

$filePath = STORAGE_PATH . '/' . $safePath;

// Additional security: verify resolved path is within uploads directory
$realFilePath = realpath($filePath);
$allowedBasePath = realpath(STORAGE_PATH . '/uploads');

if (!$realFilePath || !$allowedBasePath || strpos($realFilePath, $allowedBasePath) !== 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

// Check if file exists and is within allowed directory
if (!file_exists($filePath) || !is_file($filePath)) {
    http_response_code(404);
    echo json_encode(['error' => 'File not found']);
    exit;
}

// Get file info
$fileInfo = pathinfo($filePath);
$mimeType = mime_content_type($filePath);

// Set appropriate headers
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: public, max-age=31536000'); // 1 year cache

// Serve the file
readfile($filePath);
?>
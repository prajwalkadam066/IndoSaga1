<?php
/**
 * Support Ticket API Endpoint
 * Handles support ticket creation and email notifications
 */

require_once __DIR__ . '/../bootstrap.php';
require_once CONFIG_PATH . '/mail_service.php';
require_once TEMPLATES_PATH . '/support_templates.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $requiredFields = ['customerName', 'customerEmail', 'subject', 'message'];
    foreach ($requiredFields as $field) {
        if (empty($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    // Generate unique ticket ID
    $ticketId = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Initialize mail service
    $mailService = new MailService();
    $templates = new SupportEmailTemplates();
    
    // Generate emails
    $adminEmail = $templates->generateAdminNotification($input, $ticketId);
    $userEmail = $templates->generateUserConfirmation($input, $ticketId);
    
    // Send admin notification
    $adminResult = $mailService->sendEmail(
        getEnvVar('ADMIN_EMAIL', 'support@indosaga.com'),
        'IndoSaga Support',
        $adminEmail['subject'],
        $adminEmail['body']
    );
    
    // Send user confirmation
    $userResult = $mailService->sendEmail(
        $input['customerEmail'],
        $input['customerName'],
        $userEmail['subject'],
        $userEmail['body']
    );
    
    // Log the ticket
    $logData = [
        'ticket_id' => $ticketId,
        'timestamp' => date('Y-m-d H:i:s'),
        'customer_name' => $input['customerName'],
        'customer_email' => $input['customerEmail'],
        'subject' => $input['subject'],
        'admin_email_sent' => $adminResult['success'],
        'user_email_sent' => $userResult['success']
    ];
    
    file_put_contents(
        STORAGE_PATH . '/logs/support_tickets.log',
        json_encode($logData) . "\n",
        FILE_APPEND | LOCK_EX
    );
    
    echo json_encode([
        'success' => true,
        'ticket_id' => $ticketId,
        'message' => 'Support ticket created successfully'
    ]);
    
} catch (Exception $e) {
    logError('Support ticket error: ' . $e->getMessage(), $input ?? []);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create support ticket: ' . $e->getMessage()
    ]);
}
?>
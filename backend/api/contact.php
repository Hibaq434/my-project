<?php
header('Content-Type: application/json');

// Only require what we need for database operations
require_once __DIR__ . '/../config/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate action
        $action = $input['action'] ?? '';
        
        if ($action === 'send_message') {
            // Validate required fields
            $name = trim($input['name'] ?? '');
            $email = trim($input['email'] ?? '');
            $subject = trim($input['subject'] ?? '');
            $message = trim($input['message'] ?? '');
            $newsletter = $input['newsletter'] ?? false;
            
            // Basic validation
            if (empty($name) || empty($email) || empty($subject) || empty($message)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Please fill in all required fields'
                ]);
                exit;
            }
            
            // Email validation
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Please enter a valid email address'
                ]);
                exit;
            }
            
            // Message length validation
            if (strlen($message) < 10) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Message must be at least 10 characters long'
                ]);
                exit;
            }
            
            // Subject validation
            $validSubjects = ['general', 'habits', 'challenges', 'technical', 'feedback', 'partnership', 'other'];
            if (!in_array($subject, $validSubjects)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Please select a valid subject'
                ]);
                exit;
            }
            
            // Get database connection
            $db = getDB();
            
            // Insert contact submission
            $stmt = $db->prepare("
                INSERT INTO contact_submissions (name, email, subject, message, status, created_at) 
                VALUES (?, ?, ?, ?, 'new', NOW())
            ");
            
            if ($stmt->execute([$name, $email, $subject, $message])) {
                $submissionId = $db->lastInsertId();
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Your message has been sent successfully! We will get back to you soon.',
                    'data' => [
                        'submission_id' => $submissionId,
                        'newsletter_subscribed' => $newsletter
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'Failed to save your message. Please try again.'
                ]);
            }
            
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action specified'
            ]);
        }
        
    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Contact API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while processing your request'
    ]);
}
?>
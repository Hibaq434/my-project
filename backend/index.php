<?php
/**
 * Backend Router
 * Fallback router for API endpoints and backend functionality
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/utils/session.php';

// Set content type
header('Content-Type: application/json');

// Get the requested path
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$parsedUrl = parse_url($requestUri);
$path = $parsedUrl['path'] ?? '';

// Remove base path if running in subdirectory
$basePath = '/echo/backend';
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}

// Route requests
switch ($path) {
    case '/':
    case '/index.php':
        handleStatus();
        break;
        
    case '/auth/login':
        require_once __DIR__ . '/auth/login.php';
        break;
        
    case '/auth/register':
        require_once __DIR__ . '/auth/register.php';
        break;
        
    case '/auth/logout':
        require_once __DIR__ . '/auth/logout.php';
        break;
        
    case '/api/getDashboard':
        require_once __DIR__ . '/api/getDashboard.php';
        break;
        
    case '/api/addHabit':
        require_once __DIR__ . '/api/addHabit.php';
        break;
        
    case '/api/getChallenges':
        require_once __DIR__ . '/api/getChallenges.php';
        break;
        
    case '/api/updateProfile':
        require_once __DIR__ . '/api/updateProfile.php';
        break;
        
    default:
        errorResponse('Endpoint not found', 404);
}

/**
 * Handle status endpoint
 */
function handleStatus() {
    try {
        // Test database connection
        $db = getDB();
        $stmt = $db->query("SELECT 1");
        
        $status = [
            'status' => 'OK',
            'message' => 'Eco Tracker API is running',
            'version' => '1.0.0',
            'database' => 'Connected',
            'timestamp' => date('Y-m-d H:i:s'),
            'endpoints' => [
                'POST /auth/login' => 'User login',
                'POST /auth/register' => 'User registration',
                'POST /auth/logout' => 'User logout',
                'GET /api/getDashboard' => 'Get dashboard data',
                'POST /api/addHabit' => 'Create habits and completions',
                'GET /api/getChallenges' => 'Get challenges data',
                'POST /api/getChallenges' => 'Join/update challenges',
                'POST /api/updateProfile' => 'Update user profile'
            ]
        ];
        
        successResponse($status, 'API Status OK');
        
    } catch (Exception $e) {
        errorResponse('API Status Error: ' . $e->getMessage(), 500);
    }
}
?>
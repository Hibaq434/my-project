<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../utils/session.php';
require_once __DIR__ . '/../utils/response.php';

// Set content type to JSON
header('Content-Type: application/json');

// Require admin authentication
requireAdmin();

try {
    $db = getDB();
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // Get all settings grouped by category
        $stmt = $db->query("
            SELECT setting_key, setting_value, setting_type, category, description, is_active
            FROM settings 
            WHERE is_active = 1 
            ORDER BY category, setting_key
        ");
        $allSettings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group settings by category
        $groupedSettings = [];
        foreach ($allSettings as $setting) {
            $groupedSettings[$setting['category']][] = $setting;
        }
        
        // Get system stats
        $stats = [];
        
        // Total users
        $stmt = $db->query("SELECT COUNT(*) as count FROM users");
        $stats['total_users'] = $stmt->fetch()['count'];
        
        // Total habits
        $stmt = $db->query("SELECT COUNT(*) as count FROM user_habits WHERE is_active = 1");
        $stats['total_habits'] = $stmt->fetch()['count'];
        
        // Total challenges
        $stmt = $db->query("SELECT COUNT(*) as count FROM challenges WHERE is_active = 1");
        $stats['total_challenges'] = $stmt->fetch()['count'];
        
        // Total eco points earned
        $stmt = $db->query("SELECT COALESCE(SUM(eco_points_earned), 0) as total FROM habit_completions");
        $stats['total_eco_points'] = $stmt->fetch()['total'];
        
        // Database size (approximate)
        $stmt = $db->query("
            SELECT 
                ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
        ");
        $stats['database_size_mb'] = $stmt->fetch()['size_mb'] ?? 0;
        
        // Recent activity count (last 7 days)
        $stmt = $db->query("
            SELECT COUNT(*) as count 
            FROM habit_completions 
            WHERE completed_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ");
        $stats['recent_activity'] = $stmt->fetch()['count'];
        
        successResponse([
            'settings' => $groupedSettings,
            'stats' => $stats
        ], 'Settings retrieved successfully');
        
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['action'])) {
            throw new Exception('Action is required');
        }
        
        if ($input['action'] === 'update_settings') {
            if (!isset($input['settings']) || !is_array($input['settings'])) {
                throw new Exception('Settings data is required');
            }
            
            $db->beginTransaction();
            
            try {
                $updatedCount = 0;
                
                foreach ($input['settings'] as $key => $value) {
                    // Validate setting exists
                    $stmt = $db->prepare("SELECT id, setting_type FROM settings WHERE setting_key = ?");
                    $stmt->execute([$key]);
                    $setting = $stmt->fetch();
                    
                    if (!$setting) {
                        continue; // Skip non-existent settings
                    }
                    
                    // Type validation
                    $validatedValue = validateSettingValue($value, $setting['setting_type']);
                    
                    // Update setting
                    $stmt = $db->prepare("
                        UPDATE settings 
                        SET setting_value = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE setting_key = ?
                    ");
                    $stmt->execute([$validatedValue, $key]);
                    
                    if ($stmt->rowCount() > 0) {
                        $updatedCount++;
                    }
                }
                
                $db->commit();
                
                // Log the settings update
                error_log("Admin settings updated by user ID: " . getCurrentUserId() . " - Updated {$updatedCount} settings");
                
                successResponse(['updated_count' => $updatedCount], 'Settings updated successfully');
                
            } catch (Exception $e) {
                $db->rollBack();
                throw $e;
            }
            
        } elseif ($input['action'] === 'reset_to_defaults') {
            // Reset all settings to their default values
            $defaults = [
                'site_name' => 'Eco Tracker',
                'site_description' => 'Track your eco-friendly habits and build a sustainable future',
                'maintenance_mode' => '0',
                'user_registration' => '1',
                'default_eco_points' => '10',
                'max_habits_per_user' => '20',
                'streak_bonus_multiplier' => '1.5',
                'email_notifications' => '1',
                'challenge_notifications' => '1',
                'achievement_notifications' => '1',
                'contact_form_enabled' => '1',
                'backup_frequency' => 'daily',
                'log_retention_days' => '30',
                'max_file_upload_size' => '5',
                'session_timeout' => '24',
                'password_min_length' => '8',
                'login_attempts_limit' => '5',
                'api_rate_limit' => '100',
                'api_key_expiry_days' => '90'
            ];
            
            $db->beginTransaction();
            
            try {
                $resetCount = 0;
                
                foreach ($defaults as $key => $value) {
                    $stmt = $db->prepare("
                        UPDATE settings 
                        SET setting_value = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE setting_key = ?
                    ");
                    $stmt->execute([$value, $key]);
                    
                    if ($stmt->rowCount() > 0) {
                        $resetCount++;
                    }
                }
                
                $db->commit();
                
                error_log("Admin settings reset to defaults by user ID: " . getCurrentUserId());
                
                successResponse(['reset_count' => $resetCount], 'Settings reset to defaults successfully');
                
            } catch (Exception $e) {
                $db->rollBack();
                throw $e;
            }
            
        } elseif ($input['action'] === 'clear_cache') {
            // Clear application cache (if implemented)
            $cleared = [];
            
            // Clear session-based cache
            if (isset($_SESSION['cached_settings'])) {
                unset($_SESSION['cached_settings']);
                $cleared[] = 'Session cache';
            }
            
            // Clear file-based cache (if directory exists)
            $cacheDir = __DIR__ . '/../../cache';
            if (is_dir($cacheDir)) {
                $files = glob($cacheDir . '/*.cache');
                foreach ($files as $file) {
                    if (unlink($file)) {
                        $cleared[] = basename($file);
                    }
                }
            }
            
            error_log("Cache cleared by admin user ID: " . getCurrentUserId());
            
            successResponse(['cleared_items' => $cleared], 'Cache cleared successfully');
            
        } elseif ($input['action'] === 'export_settings') {
            // Export current settings as JSON
            $stmt = $db->query("
                SELECT setting_key, setting_value, setting_type, category, description
                FROM settings 
                WHERE is_active = 1 
                ORDER BY category, setting_key
            ");
            $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $export = [
                'exported_at' => date('Y-m-d H:i:s'),
                'exported_by' => getCurrentUserId(),
                'version' => '1.0',
                'settings' => $settings
            ];
            
            successResponse($export, 'Settings exported successfully');
            
        } else {
            throw new Exception('Invalid action specified');
        }
        
    } else {
        throw new Exception('Method not allowed');
    }
    
} catch (Exception $e) {
    error_log("Settings API error: " . $e->getMessage());
    errorResponse($e->getMessage(), 500);
}

function validateSettingValue($value, $type) {
    switch ($type) {
        case 'boolean':
            return $value ? '1' : '0';
        case 'number':
            if (!is_numeric($value)) {
                throw new Exception("Invalid number value: {$value}");
            }
            return (string)$value;
        case 'email':
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email address: {$value}");
            }
            return $value;
        case 'url':
            if (!empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                throw new Exception("Invalid URL: {$value}");
            }
            return $value;
        case 'select':
            // For select fields, you might want to validate against allowed values
            return $value;
        case 'text':
        case 'textarea':
        default:
            return $value;
    }
}
?>
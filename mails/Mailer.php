<?php
/**
 * Mailer Class
 * Handles email sending using PHPMailer
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private $config;
    private $mail;
    
    public function __construct() {
        // Load email configuration
        $this->config = require __DIR__ . '/config.php';
        
        // Initialize PHPMailer
        $this->mail = new PHPMailer(true);
        $this->setupSMTP();
    }
    
    /**
     * Configure SMTP settings
     */
    private function setupSMTP() {
        try {
            // Server settings
            $this->mail->isSMTP();
            $this->mail->Host       = $this->config['smtp']['host'];
            $this->mail->SMTPAuth   = $this->config['smtp']['auth'];
            $this->mail->Username   = $this->config['smtp']['username'];
            $this->mail->Password   = $this->config['smtp']['password'];
            $this->mail->SMTPSecure = $this->config['smtp']['encryption'] === 'tls' 
                ? PHPMailer::ENCRYPTION_STARTTLS 
                : PHPMailer::ENCRYPTION_SMTPS;
            $this->mail->Port       = $this->config['smtp']['port'];
            
            // Set default from address
            $this->mail->setFrom(
                $this->config['from']['email'], 
                $this->config['from']['name']
            );
            
            // Enable HTML
            $this->mail->isHTML(true);
            
        } catch (Exception $e) {
            error_log("SMTP Setup Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Send email
     * 
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $body HTML body
     * @param string $recipientName Recipient name (optional)
     * @return bool Success status
     */
    public function send($to, $subject, $body, $recipientName = '') {
        try {
            // Add recipient
            $this->mail->addAddress($to, $recipientName);
            
            // Set subject and body
            $this->mail->Subject = $subject;
            $this->mail->Body    = $body;
            $this->mail->AltBody = strip_tags($body); // Plain text version
            
            // Send email
            $result = $this->mail->send();
            
            // Clear recipients for next email
            $this->mail->clearAddresses();
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Email Send Error: " . $this->mail->ErrorInfo);
            return false;
        }
    }
    
    /**
     * Send welcome email to new user
     * 
     * @param array $userData User data
     * @return bool Success status
     */
    public function sendWelcomeEmail($userData) {
        $template = file_get_contents(__DIR__ . '/templates/welcome.php');
        
        // Replace placeholders
        $body = str_replace(
            ['{{firstName}}', '{{username}}', '{{email}}'],
            [$userData['first_name'], $userData['username'], $userData['email']],
            $template
        );
        
        return $this->send(
            $userData['email'],
            'Welcome to Eco Tracker! 🌱',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
    
    /**
     * Send password reset email
     * 
     * @param array $userData User data
     * @param string $resetToken Reset token
     * @return bool Success status
     */
    public function sendPasswordResetEmail($userData, $resetToken) {
        $template = file_get_contents(__DIR__ . '/templates/password-reset.php');
        
        $resetUrl = 'http://localhost/echo/public/reset-password.php?token=' . $resetToken;
        
        $body = str_replace(
            ['{{firstName}}', '{{resetUrl}}'],
            [$userData['first_name'], $resetUrl],
            $template
        );
        
        return $this->send(
            $userData['email'],
            'Password Reset Request - Eco Tracker',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
    
    /**
     * Send habit created notification email
     * 
     * @param array $userData User data
     * @param array $habitData Habit data with category info
     * @return bool Success status
     */
    public function sendHabitCreatedEmail($userData, $habitData) {
        $template = file_get_contents(__DIR__ . '/templates/habit-created.php');
        
        // Format frequency for display
        $frequency = ucfirst($habitData['target_frequency']);
        
        // Replace placeholders
        $body = str_replace(
            [
                '{{firstName}}',
                '{{habitTitle}}',
                '{{habitDescription}}',
                '{{categoryName}}',
                '{{categoryIcon}}',
                '{{frequency}}',
                '{{ecoPoints}}'
            ],
            [
                $userData['first_name'],
                $habitData['title'],
                $habitData['description'] ?: 'No description provided',
                $habitData['category_name'],
                $habitData['category_icon'],
                $frequency,
                $habitData['eco_points']
            ],
            $template
        );
        
        return $this->send(
            $userData['email'],
            'New Habit Created: ' . $habitData['title'] . ' - Eco Tracker',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
    
    /**
     * Send challenge joined notification email
     * 
     * @param array $userData User data
     * @param array $challengeData Challenge data
     * @return bool Success status
     */
    public function sendChallengeJoinedEmail($userData, $challengeData) {
        $template = file_get_contents(__DIR__ . '/templates/challenge-joined.php');
        
        // Get challenge icon based on type
        $icons = [
            'individual' => '🎯',
            'team' => '👥',
            'community' => '🌍'
        ];
        $challengeIcon = $icons[$challengeData['challenge_type']] ?? '🎯';
        
        // Get difficulty badge
        $difficulty = $challengeData['eco_points_reward'] >= 400 ? 'Gold' : 
                     ($challengeData['eco_points_reward'] >= 200 ? 'Silver' : 'Bronze');
        
        // Calculate days left
        $endDate = new DateTime($challengeData['end_date']);
        $today = new DateTime();
        $daysLeft = $today->diff($endDate)->days;
        
        // Get base URL from config
        $baseUrl = $this->config['base_url'] ?? 'http://localhost/echo';
        
        // Replace placeholders
        $body = str_replace(
            [
                '{{firstName}}',
                '{{challengeTitle}}',
                '{{challengeDescription}}',
                '{{challengeIcon}}',
                '{{daysLeft}}',
                '{{targetValue}}',
                '{{unit}}',
                '{{ecoPoints}}',
                '{{difficulty}}',
                '{{participantCount}}',
                '{{baseUrl}}'
            ],
            [
                $userData['first_name'],
                $challengeData['title'],
                $challengeData['description'],
                $challengeIcon,
                $daysLeft,
                $challengeData['target_value'],
                $challengeData['unit'],
                $challengeData['eco_points_reward'],
                $difficulty,
                $challengeData['participant_count'] ?? 0,
                $baseUrl
            ],
            $template
        );
        
        return $this->send(
            $userData['email'],
            'Challenge Accepted: ' . $challengeData['title'] . ' - Eco Tracker',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
    
    /**
     * Send team challenge invitation email
     * 
     * @param array $userData User data (invited member)
     * @param array $challengeData Challenge data
     * @param array $inviterData Inviter user data
     * @return bool Success status
     */
    public function sendTeamChallengeInviteEmail($userData, $challengeData, $inviterData) {
        $template = file_get_contents(__DIR__ . '/templates/team-challenge-invite.php');
        
        // Get difficulty badge
        $difficulty = $challengeData['eco_points_reward'] >= 400 ? 'Gold' : 
                     ($challengeData['eco_points_reward'] >= 200 ? 'Silver' : 'Bronze');
        
        // Calculate days left
        $endDate = new DateTime($challengeData['end_date']);
        $today = new DateTime();
        $daysLeft = $today->diff($endDate)->days;
        
        // Get base URL from config
        $baseUrl = $this->config['base_url'] ?? 'http://localhost/echo';
        
        // Get inviter full name
        $inviterName = $inviterData['first_name'] . ' ' . $inviterData['last_name'];
        
        // Replace placeholders
        $body = str_replace(
            [
                '{{firstName}}',
                '{{inviterName}}',
                '{{challengeTitle}}',
                '{{challengeDescription}}',
                '{{daysLeft}}',
                '{{ecoPoints}}',
                '{{difficulty}}',
                '{{baseUrl}}'
            ],
            [
                $userData['first_name'],
                $inviterName,
                $challengeData['title'],
                $challengeData['description'],
                $daysLeft,
                $challengeData['eco_points_reward'],
                $difficulty,
                $baseUrl
            ],
            $template
        );
        
        return $this->send(
            $userData['email'],
            '👥 Team Challenge Invitation: ' . $challengeData['title'] . ' - Eco Tracker',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
    
    /**
     * Send admin password reset email
     * 
     * @param array $userData User data
     * @param string $tempPassword Temporary password
     * @return bool Success status
     */
    public function sendAdminPasswordResetEmail($userData, $tempPassword) {
        $template = file_get_contents(__DIR__ . '/templates/admin-password-reset.php');
        
        // Get base URL from config
        $baseUrl = $this->config['base_url'] ?? 'http://localhost/echo';
        $loginUrl = $baseUrl . '/public/login.php';
        
        // Replace placeholders
        $body = str_replace(
            [
                '{{firstName}}',
                '{{tempPassword}}',
                '{{loginUrl}}'
            ],
            [
                $userData['first_name'],
                $tempPassword,
                $loginUrl
            ],
            $template
        );
        
        return $this->send(
            $userData['email'],
            '🔐 Password Reset by Administrator - Eco Tracker',
            $body,
            $userData['first_name'] . ' ' . $userData['last_name']
        );
    }
}

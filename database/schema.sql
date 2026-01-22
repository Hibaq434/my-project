-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 09, 2026 at 05:10 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `eco_tracker`
--

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon` varchar(50) DEFAULT 'fas fa-trophy',
  `criteria_type` varchar(50) NOT NULL,
  `criteria_value` int(11) NOT NULL,
  `eco_points_reward` int(11) DEFAULT 50,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `achievements`
--

INSERT INTO `achievements` (`id`, `name`, `description`, `icon`, `criteria_type`, `criteria_value`, `eco_points_reward`, `is_active`, `created_at`) VALUES
(1, 'First Steps', 'Complete your first habit', 'fas fa-baby', 'habits_completed', 1, 10, 1, '2025-09-22 01:09:51'),
(2, 'Habit Hero', 'Complete 50 habits', 'fas fa-medal', 'habits_completed', 50, 100, 1, '2025-09-22 01:09:51'),
(3, 'Streak Master', 'Maintain a 30-day streak', 'fas fa-fire', 'streak_days', 30, 150, 1, '2025-09-22 01:09:51'),
(4, 'Community Leader', 'Create 10 community posts', 'fas fa-users', 'posts_created', 10, 75, 1, '2025-09-22 01:09:51'),
(5, 'Eco Warrior', 'Reach 1000 eco points', 'fas fa-leaf', 'eco_score', 1000, 200, 1, '2025-09-22 01:09:51');

-- --------------------------------------------------------

--
-- Table structure for table `challenges`
--

CREATE TABLE `challenges` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `challenge_type` varchar(50) DEFAULT 'individual',
  `target_value` int(11) NOT NULL,
  `unit` varchar(20) DEFAULT 'completions',
  `eco_points_reward` int(11) DEFAULT 50,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `challenges`
--

INSERT INTO `challenges` (`id`, `title`, `description`, `challenge_type`, `target_value`, `unit`, `eco_points_reward`, `start_date`, `end_date`, `is_active`, `created_by`, `created_at`) VALUES
(12, 'planting trees every week', 'help conserve and maintain a green culture through planting trees', 'community', 80, 'percent', 100, '2026-01-09', '2026-02-08', 1, 12, '2026-01-09 12:47:03'),
(13, 'test', 'test', 'team', 60, 'percent', 100, '2026-01-09', '2026-02-08', 1, 15, '2026-01-09 14:14:11');

-- --------------------------------------------------------

--
-- Table structure for table `challenge_participants`
--

CREATE TABLE `challenge_participants` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `progress` int(11) DEFAULT 0,
  `completed` tinyint(1) DEFAULT 0,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `proof_type` varchar(20) DEFAULT NULL COMMENT 'Type of proof: image or video',
  `proof_url` varchar(500) DEFAULT NULL COMMENT 'URL/path to the uploaded proof file',
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending' COMMENT 'Admin approval status',
  `approved_by` int(11) DEFAULT NULL COMMENT 'Admin user ID who approved/rejected',
  `approved_at` timestamp NULL DEFAULT NULL COMMENT 'Timestamp of approval/rejection',
  `admin_notes` text DEFAULT NULL COMMENT 'Admin feedback/notes on the submission'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `challenge_participants`
--

INSERT INTO `challenge_participants` (`id`, `user_id`, `challenge_id`, `progress`, `completed`, `joined_at`, `completed_at`, `proof_type`, `proof_url`, `approval_status`, `approved_by`, `approved_at`, `admin_notes`) VALUES
(38, 12, 12, 13, 0, '2026-01-09 12:47:25', NULL, NULL, NULL, 'approved', 12, '2026-01-09 15:31:56', NULL),
(39, 15, 12, 46, 0, '2026-01-09 14:15:25', NULL, 'image', 'uploads/challenge_proofs/proof_15_12_1767973695.jpg', 'approved', 13, '2026-01-09 15:48:47', 'test'),
(40, 15, 13, 24, 0, '2026-01-09 15:13:51', NULL, 'image', 'uploads/challenge_proofs/proof_15_13_1767971916.jpg', 'approved', 13, '2026-01-09 15:35:58', '');

-- --------------------------------------------------------

--
-- Table structure for table `challenge_team_members`
--

CREATE TABLE `challenge_team_members` (
  `id` int(11) NOT NULL,
  `challenge_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `invited_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `challenge_team_members`
--

INSERT INTO `challenge_team_members` (`id`, `challenge_id`, `user_id`, `invited_by`, `created_at`) VALUES
(1, 13, 12, 15, '2026-01-09 14:14:11');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `sender_type` enum('user','admin') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `community_posts`
--

CREATE TABLE `community_posts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `post_type` varchar(20) DEFAULT 'achievement',
  `category` varchar(50) DEFAULT 'general',
  `is_announcement` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `status` varchar(20) DEFAULT 'active',
  `likes_count` int(11) DEFAULT 0,
  `comments_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `community_posts`
--

INSERT INTO `community_posts` (`id`, `user_id`, `title`, `content`, `post_type`, `category`, `is_announcement`, `is_active`, `status`, `likes_count`, `comments_count`, `created_at`, `updated_at`) VALUES
(8, 12, 'Changing the environment  with green color by planting more trees', 'hi guys whoever can try to bit my challenge gets a reward', 'user_post', 'challenge', 0, 1, 'active', 1, 0, '2026-01-09 12:54:31', '2026-01-09 13:20:20');

-- --------------------------------------------------------

--
-- Table structure for table `contact_submissions`
--

CREATE TABLE `contact_submissions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied','resolved') DEFAULT 'new',
  `admin_response` text DEFAULT NULL,
  `responded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_last_viewed` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `eco_tips`
--

CREATE TABLE `eco_tips` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `category` varchar(50) DEFAULT 'general',
  `difficulty_level` varchar(20) DEFAULT 'beginner',
  `estimated_impact` varchar(20) DEFAULT 'medium',
  `source_url` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `habit_categories`
--

CREATE TABLE `habit_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `color` varchar(7) DEFAULT '#10B981'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `habit_categories`
--

INSERT INTO `habit_categories` (`id`, `name`, `description`, `icon`, `color`) VALUES
(1, 'Transportation', 'Eco-friendly transportation choices', '🚲', '#10B981'),
(2, 'Energy', 'Energy conservation and renewable energy', '⚡', '#F59E0B'),
(3, 'Water', 'Water conservation and protection', '💧', '#3B82F6'),
(4, 'Waste', 'Waste reduction and recycling', '♻️', '#8B5CF6'),
(5, 'Food', 'Sustainable food choices', '🌱', '#EF4444'),
(6, 'Lifestyle', 'General eco-friendly lifestyle changes', '🌍', '#06B6D4');

-- --------------------------------------------------------

--
-- Table structure for table `habit_completions`
--

CREATE TABLE `habit_completions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `habit_id` int(11) NOT NULL,
  `completed_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `proof_type` enum('text','image','both') DEFAULT NULL,
  `proof_text` text DEFAULT NULL,
  `proof_image` varchar(255) DEFAULT NULL,
  `eco_points_earned` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `habit_completions`
--

INSERT INTO `habit_completions` (`id`, `user_id`, `habit_id`, `completed_date`, `notes`, `proof_type`, `proof_text`, `proof_image`, `eco_points_earned`, `created_at`) VALUES
(200, 12, 74, '2026-01-09', NULL, NULL, NULL, NULL, 10, '2026-01-09 15:45:27'),
(201, 12, 74, '2026-01-08', NULL, NULL, NULL, NULL, 10, '2026-01-09 15:45:27'),
(202, 12, 74, '2026-01-07', NULL, NULL, NULL, NULL, 15, '2026-01-09 15:45:27'),
(203, 12, 74, '2026-01-06', NULL, NULL, NULL, NULL, 20, '2026-01-09 15:45:27'),
(204, 12, 74, '2026-01-05', NULL, NULL, NULL, NULL, 10, '2026-01-09 15:45:27'),
(205, 12, 74, '2026-01-04', NULL, NULL, NULL, NULL, 15, '2026-01-09 15:45:27'),
(206, 12, 74, '2026-01-03', NULL, NULL, NULL, NULL, 20, '2026-01-09 15:45:27'),
(207, 15, 81, '2026-01-09', 'Completed with proof', 'image', '', 'assets/uploads/proof/proof_15_1767973638_dd2ad885736148cf.jpg', 10, '2026-01-09 15:47:18');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `action_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `post_comments`
--

CREATE TABLE `post_comments` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `post_likes`
--

CREATE TABLE `post_likes` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `post_likes`
--

INSERT INTO `post_likes` (`id`, `post_id`, `user_id`, `created_at`) VALUES
(19, 8, 14, '2026-01-09 13:20:20');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_type` varchar(20) DEFAULT 'text',
  `category` varchar(50) DEFAULT 'general',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'Eco Tracker', 'text', 'general', 'The name of the website', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(2, 'site_description', 'Track your eco-friendly habits and build a sustainable future', 'textarea', 'general', 'Site description for SEO', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(3, 'site_logo', '/assets/images/logo.png', 'text', 'general', 'Path to site logo', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(4, 'maintenance_mode', '0', 'boolean', 'general', 'Enable maintenance mode', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(5, 'user_registration', '1', 'boolean', 'general', 'Allow new user registrations', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(6, 'default_eco_points', '10', 'number', 'gamification', 'Default eco points for new habits', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(7, 'max_habits_per_user', '20', 'number', 'gamification', 'Maximum habits a user can create', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(8, 'streak_bonus_multiplier', '1.5', 'number', 'gamification', 'Multiplier for streak bonuses', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(9, 'email_notifications', '1', 'boolean', 'notifications', 'Enable email notifications', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(10, 'challenge_notifications', '1', 'boolean', 'notifications', 'Enable challenge notifications', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(11, 'achievement_notifications', '1', 'boolean', 'notifications', 'Enable achievement notifications', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(12, 'admin_email', 'admin@eco-tracker.com', 'email', 'contact', 'Primary admin email address', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(13, 'contact_form_enabled', '1', 'boolean', 'contact', 'Enable contact form', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(14, 'support_phone', '+1-555-ECO-HELP', 'text', 'contact', 'Support phone number', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(15, 'social_facebook', 'https://facebook.com/ecotracker', 'url', 'social', 'Facebook page URL', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(16, 'social_twitter', 'https://twitter.com/ecotracker', 'url', 'social', 'Twitter profile URL', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(17, 'social_instagram', 'https://instagram.com/ecotracker', 'url', 'social', 'Instagram profile URL', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(18, 'backup_frequency', 'daily', 'select', 'system', 'Database backup frequency', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(19, 'log_retention_days', '30', 'number', 'system', 'Days to keep system logs', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(20, 'max_file_upload_size', '5', 'number', 'system', 'Maximum file upload size in MB', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(21, 'session_timeout', '24', 'number', 'security', 'Session timeout in hours', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(22, 'password_min_length', '8', 'number', 'security', 'Minimum password length', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(23, 'login_attempts_limit', '5', 'number', 'security', 'Maximum login attempts before lockout', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(24, 'api_rate_limit', '100', 'number', 'api', 'API requests per minute per user', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(25, 'api_key_expiry_days', '90', 'number', 'api', 'API key expiry period in days', 1, '2025-10-08 12:07:30', '2026-01-09 13:15:39'),
(26, 'terms_of_service_url', '/terms', 'url', 'legal', 'Terms of Service URL', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30'),
(27, 'privacy_policy_url', '/privacy', 'url', 'legal', 'Privacy Policy URL', 1, '2025-10-08 12:07:30', '2025-10-08 12:07:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `eco_level` enum('beginner','intermediate','advanced','expert') DEFAULT 'beginner',
  `co2_goal` int(11) DEFAULT 50,
  `activity_goal` int(11) DEFAULT 5,
  `focus_areas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`focus_areas`)),
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`notification_preferences`)),
  `privacy_settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`privacy_settings`)),
  `notification_time` time DEFAULT '09:00:00',
  `role` enum('user','admin') DEFAULT 'user',
  `eco_score` int(11) DEFAULT 0,
  `total_habits_completed` int(11) DEFAULT 0,
  `streak_days` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `avatar_url`, `bio`, `location`, `eco_level`, `co2_goal`, `activity_goal`, `focus_areas`, `notification_preferences`, `privacy_settings`, `notification_time`, `role`, `eco_score`, `total_habits_completed`, `streak_days`, `created_at`, `updated_at`, `reset_token`, `reset_token_expiry`) VALUES
(12, 'Hibaq', 'hibaqabdim@gmail.com', '$2y$10$7Bjbh2o16eJn45aD.GF4Ae8UNVAnfAbJfYuSk69EvhBg01wLDCbda', 'Hibaq', 'Muktar', '/echo/public/assets/uploads/avatars/avatar_12_1767963417.jpg', NULL, NULL, 'beginner', 50, 5, NULL, NULL, NULL, '09:00:00', 'user', 100, 7, 0, '2026-01-09 12:23:47', '2026-01-09 15:53:04', NULL, NULL),
(13, 'Admin', 'admin@gmail.com', '$2y$10$5Z3CfZxB5k4ct.1Ls19x7OMJmW30GFR3Mw8lmu521DGUwSUM/cA0W', 'Admin', 'admin', NULL, NULL, NULL, 'beginner', 50, 5, NULL, NULL, NULL, '09:00:00', 'admin', 0, 0, 0, '2026-01-09 13:03:19', '2026-01-09 14:41:52', NULL, NULL),
(14, 'Luke', 'edwinmeiteikini@gmail.com', '$2y$10$xHYGBMFOJM4pDYD6wrcibu24nyhtxQD2C5f7mpeoPsnIAD4xPDTQ.', 'Edwin', 'Luke', NULL, NULL, NULL, 'beginner', 50, 5, NULL, NULL, NULL, '09:00:00', 'user', 0, 0, 0, '2026-01-09 13:16:42', '2026-01-09 15:06:21', NULL, NULL),
(15, 'user', 'user@gmail.com', '$2y$10$N4uOPUD.TeCANI96v0lZGual0QFfaOHcCzCgnB90Qfi4ev56bL/A.', 'user', 'user', NULL, NULL, NULL, 'beginner', 50, 5, NULL, NULL, NULL, '09:00:00', 'user', 310, 4, 0, '2026-01-09 13:28:06', '2026-01-09 15:48:47', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_habits`
--

CREATE TABLE `user_habits` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `target_frequency` varchar(20) DEFAULT 'daily',
  `eco_points` int(11) DEFAULT 10,
  `is_active` tinyint(1) DEFAULT 1,
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_habits`
--

INSERT INTO `user_habits` (`id`, `user_id`, `category_id`, `title`, `description`, `target_frequency`, `eco_points`, `is_active`, `approval_status`, `approved_by`, `approved_at`, `rejection_reason`, `created_at`) VALUES
(74, 12, 4, 'Reuse plastic bottles', 'help conserve the environment by  reusing plastic bottles that are pollutant  bringing diseases and provide breeding  places for mosquito', 'daily', 20, 1, 'approved', 13, '2026-01-09 13:11:11', NULL, '2026-01-09 12:44:37'),
(81, 15, 4, 'test', 'test', 'daily', 10, 1, 'approved', 13, '2026-01-09 15:46:33', NULL, '2026-01-09 14:43:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `challenges`
--
ALTER TABLE `challenges`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_challenges_dates` (`start_date`,`end_date`);

--
-- Indexes for table `challenge_participants`
--
ALTER TABLE `challenge_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_participation` (`user_id`,`challenge_id`),
  ADD KEY `challenge_id` (`challenge_id`),
  ADD KEY `fk_approved_by_user` (`approved_by`);

--
-- Indexes for table `challenge_team_members`
--
ALTER TABLE `challenge_team_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_challenge_member` (`challenge_id`,`user_id`),
  ADD KEY `challenge_id` (`challenge_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `invited_by` (`invited_by`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `submission_id` (`submission_id`),
  ADD KEY `sender_id` (`sender_id`);

--
-- Indexes for table `community_posts`
--
ALTER TABLE `community_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_community_posts_type` (`post_type`),
  ADD KEY `idx_community_posts_date` (`created_at`);

--
-- Indexes for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `responded_by` (`responded_by`),
  ADD KEY `idx_contact_status` (`status`);

--
-- Indexes for table `eco_tips`
--
ALTER TABLE `eco_tips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `habit_categories`
--
ALTER TABLE `habit_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `habit_completions`
--
ALTER TABLE `habit_completions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_completion` (`user_id`,`habit_id`,`completed_date`),
  ADD KEY `habit_id` (`habit_id`),
  ADD KEY `idx_habit_completions_date` (`completed_date`),
  ADD KEY `idx_habit_completions_user` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`);

--
-- Indexes for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_like` (`post_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_settings_key` (`setting_key`),
  ADD KEY `idx_settings_category` (`category`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_username` (`username`);

--
-- Indexes for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_achievement` (`user_id`,`achievement_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Indexes for table `user_habits`
--
ALTER TABLE `user_habits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `fk_user_habits_approved_by` (`approved_by`),
  ADD KEY `idx_approval_status` (`approval_status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `challenges`
--
ALTER TABLE `challenges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `challenge_participants`
--
ALTER TABLE `challenge_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `challenge_team_members`
--
ALTER TABLE `challenge_team_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `community_posts`
--
ALTER TABLE `community_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `eco_tips`
--
ALTER TABLE `eco_tips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `habit_categories`
--
ALTER TABLE `habit_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `habit_completions`
--
ALTER TABLE `habit_completions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=208;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `post_comments`
--
ALTER TABLE `post_comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `post_likes`
--
ALTER TABLE `post_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `user_achievements`
--
ALTER TABLE `user_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_habits`
--
ALTER TABLE `user_habits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `challenges`
--
ALTER TABLE `challenges`
  ADD CONSTRAINT `challenges_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `challenge_participants`
--
ALTER TABLE `challenge_participants`
  ADD CONSTRAINT `challenge_participants_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `challenge_participants_ibfk_2` FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_approved_by_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `challenge_team_members`
--
ALTER TABLE `challenge_team_members`
  ADD CONSTRAINT `fk_team_challenge` FOREIGN KEY (`challenge_id`) REFERENCES `challenges` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_team_inviter` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_team_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`submission_id`) REFERENCES `contact_submissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `community_posts`
--
ALTER TABLE `community_posts`
  ADD CONSTRAINT `community_posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  ADD CONSTRAINT `contact_submissions_ibfk_1` FOREIGN KEY (`responded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `eco_tips`
--
ALTER TABLE `eco_tips`
  ADD CONSTRAINT `eco_tips_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `habit_completions`
--
ALTER TABLE `habit_completions`
  ADD CONSTRAINT `habit_completions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `habit_completions_ibfk_2` FOREIGN KEY (`habit_id`) REFERENCES `user_habits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_comments`
--
ALTER TABLE `post_comments`
  ADD CONSTRAINT `post_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `community_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `post_likes`
--
ALTER TABLE `post_likes`
  ADD CONSTRAINT `post_likes_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `community_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `post_likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_habits`
--
ALTER TABLE `user_habits`
  ADD CONSTRAINT `fk_user_habits_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_habits_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_habits_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `habit_categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

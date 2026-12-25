-- Chatbot Messages & Roadside Assistance Logs Table
-- Table: chatbot_messages

CREATE TABLE IF NOT EXISTS `chatbot_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(64) NOT NULL,
  `sender` enum('user','assistant','system') NOT NULL,
  `message` text NOT NULL,
  `action_type` varchar(64) DEFAULT NULL,
  `action_data` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_session` (`user_id`, `session_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

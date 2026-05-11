/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

DROP TABLE IF EXISTS `amenities`;
CREATE TABLE `amenities` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `amenity_room_type`;
CREATE TABLE `amenity_room_type` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amenity_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_type_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `amenity_room_type_amenity_id_foreign` (`amenity_id`),
  KEY `amenity_room_type_room_type_id_foreign` (`room_type_id`),
  CONSTRAINT `amenity_room_type_amenity_id_foreign` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `amenity_room_type_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_authors`;
CREATE TABLE `blog_authors` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` longtext COLLATE utf8mb4_unicode_ci,
  `github_handle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter_handle` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_authors_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_categories`;
CREATE TABLE `blog_categories` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `is_visible` tinyint(1) NOT NULL DEFAULT '0',
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_keywords` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_posts`;
CREATE TABLE `blog_posts` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `blog_author_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blog_category_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `banner` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `published_at` date DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_keywords` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_posts_slug_unique` (`slug`),
  KEY `blog_posts_blog_author_id_foreign` (`blog_author_id`),
  KEY `blog_posts_blog_category_id_foreign` (`blog_category_id`),
  CONSTRAINT `blog_posts_blog_author_id_foreign` FOREIGN KEY (`blog_author_id`) REFERENCES `blog_authors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `blog_posts_blog_category_id_foreign` FOREIGN KEY (`blog_category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hotel_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_type_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `booking_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `adults` int NOT NULL DEFAULT '1',
  `children` int NOT NULL DEFAULT '0',
  `rooms` int NOT NULL DEFAULT '1',
  `total_price` decimal(12,2) NOT NULL,
  `status` enum('pending','confirmed','checked_in','checked_out','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_booking_code_unique` (`booking_code`),
  KEY `bookings_hotel_id_foreign` (`hotel_id`),
  KEY `bookings_room_type_id_foreign` (`room_type_id`),
  KEY `bookings_user_id_foreign` (`user_id`),
  CONSTRAINT `bookings_hotel_id_foreign` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `contacts`;
CREATE TABLE `contacts` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_media` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `special_requests` text COLLATE utf8mb4_unicode_ci,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `hotel_amenities`;
CREATE TABLE `hotel_amenities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hotel_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amenity_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hotel_amenities_hotel_id_foreign` (`hotel_id`),
  KEY `hotel_amenities_amenity_id_foreign` (`amenity_id`),
  CONSTRAINT `hotel_amenities_amenity_id_foreign` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hotel_amenities_hotel_id_foreign` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `hotel_images`;
CREATE TABLE `hotel_images` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hotel_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hotel_images_hotel_id_foreign` (`hotel_id`),
  CONSTRAINT `hotel_images_hotel_id_foreign` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `hotels`;
CREATE TABLE `hotels` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `star_rating` decimal(2,1) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `checkin_time` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checkout_time` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hotels_slug_unique` (`slug`),
  KEY `hotels_owner_id_foreign` (`owner_id`),
  CONSTRAINT `hotels_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `model_has_permissions`;
CREATE TABLE `model_has_permissions` (
  `permission_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `model_has_roles`;
CREATE TABLE `model_has_roles` (
  `role_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `metadata` json DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_keywords` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_slug_unique` (`slug`),
  KEY `pages_template_index` (`template`),
  KEY `pages_parent_index` (`parent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('cash','bank_transfer','momo','vnpay','stripe') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','paid','failed','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_booking_id_foreign` (`booking_id`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `review_images`;
CREATE TABLE `review_images` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `review_images_review_id_foreign` (`review_id`),
  CONSTRAINT `review_images_review_id_foreign` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hotel_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` tinyint NOT NULL DEFAULT '5',
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `cleanliness` tinyint NOT NULL DEFAULT '5',
  `service` tinyint NOT NULL DEFAULT '5',
  `location` tinyint NOT NULL DEFAULT '5',
  `value` tinyint NOT NULL DEFAULT '5',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_hotel_id_foreign` (`hotel_id`),
  KEY `reviews_user_id_foreign` (`user_id`),
  KEY `reviews_booking_id_foreign` (`booking_id`),
  CONSTRAINT `reviews_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reviews_hotel_id_foreign` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `role_has_permissions`;
CREATE TABLE `role_has_permissions` (
  `permission_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `room_type_images`;
CREATE TABLE `room_type_images` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_type_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_type_images_room_type_id_foreign` (`room_type_id`),
  CONSTRAINT `room_type_images_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `room_types`;
CREATE TABLE `room_types` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hotel_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `max_adults` int NOT NULL DEFAULT '2',
  `max_children` int NOT NULL DEFAULT '0',
  `bedrooms` int NOT NULL DEFAULT '1',
  `beds` int NOT NULL DEFAULT '1',
  `bathrooms` int NOT NULL DEFAULT '1',
  `base_price` decimal(12,2) NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `room_size` double DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_types_hotel_id_foreign` (`hotel_id`),
  CONSTRAINT `room_types_hotel_id_foreign` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` char(26) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `locked` tinyint(1) NOT NULL DEFAULT '0',
  `payload` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_name_unique` (`group`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `amenities` (`id`, `name`, `icon`, `created_at`, `updated_at`) VALUES
('01krchsvrm90vdns4pfr7gyyhs', 'Wifi', 'fa-solid fa-star', '2026-05-11 22:16:27', '2026-05-11 22:16:27'),
('01krchwkav20fzzy1jspn84vje', 'Bữa sáng', 'fa-solid fa-star', '2026-05-11 22:17:56', '2026-05-11 22:17:56'),
('01krchx07a9py0w4ggy8bnwk7w', 'Xe đưa đón', 'fa-solid fa-star', '2026-05-11 22:18:10', '2026-05-11 22:18:10'),
('01krchyn2p49m1btz4qsp2py6p', 'Khăn tắm', 'fa-solid fa-star', '2026-05-11 22:19:04', '2026-05-11 22:19:04');




INSERT INTO `bookings` (`id`, `hotel_id`, `room_type_id`, `user_id`, `booking_code`, `customer_name`, `customer_phone`, `customer_email`, `check_in_date`, `check_out_date`, `adults`, `children`, `rooms`, `total_price`, `status`, `note`, `created_at`, `updated_at`) VALUES
('01krcn6tjc2bk5svnxwa0ea9ry', '01krcazt8zbwerhnned5rr73dj', '01krcks3w6d7s494m6dz82vebz', '01krcazt8rsf8zmceenp0mydhq', 'BK-4TDP76CL', 'Nguyễn Van A', '0987654321', 'vana@gmail.com', '2026-05-12', '2026-05-13', 2, 0, 1, '1130000.00', 'pending', 'Nhanh nha', '2026-05-11 23:15:57', '2026-05-11 23:15:57');
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('vietnam-cache-4c4b01eaaeebc447c4871c02d2708b80e1545c76', 'i:1;', 1778543243),
('vietnam-cache-4c4b01eaaeebc447c4871c02d2708b80e1545c76:timer', 'i:1778543243;', 1778543243),
('vietnam-cache-pagebuilder.pages', 'a:0:{}', 2093890439);


INSERT INTO `hotel_amenities` (`id`, `hotel_id`, `amenity_id`, `created_at`, `updated_at`) VALUES
(1, '01krcazt8zbwerhnned5rr73dj', '01krchsvrm90vdns4pfr7gyyhs', NULL, NULL),
(2, '01krcazt8zbwerhnned5rr73dj', '01krchx07a9py0w4ggy8bnwk7w', NULL, NULL),
(3, '01krcazt8zbwerhnned5rr73dj', '01krchwkav20fzzy1jspn84vje', NULL, NULL);
INSERT INTO `hotel_images` (`id`, `hotel_id`, `image`, `is_primary`, `sort_order`, `created_at`, `updated_at`) VALUES
('01krcjsba644x7nj8abdrw1w8f', '01krcazt8zbwerhnned5rr73dj', 'hotels/1fmH6Dk5uRNTraG1em5A74X0umoDvZqgKZEmmKLV.png', 0, 0, '2026-05-11 22:33:38', '2026-05-11 22:33:47'),
('01krcjsbactcvhgztjwgxtgr9k', '01krcazt8zbwerhnned5rr73dj', 'hotels/rtHte5zMDtDsVtFwB2EzEfQfzFwGS39ymkrEF5BC.png', 0, 1, '2026-05-11 22:33:38', '2026-05-11 22:33:47'),
('01krcjsbakzqhqdza9q9ad06xf', '01krcazt8zbwerhnned5rr73dj', 'hotels/Wj3T3gqjon15Fcn6hR5bSMlXoQVis3v1T7HDmluj.png', 1, 2, '2026-05-11 22:33:38', '2026-05-11 22:33:47'),
('01krcjsbarcbqhbteb4phpc1x5', '01krcazt8zbwerhnned5rr73dj', 'hotels/3UjCwR1ypJVE8k7JoBXiCE4gegqciGnfBUPhoWqw.png', 0, 3, '2026-05-11 22:33:38', '2026-05-11 22:33:47');
INSERT INTO `hotels` (`id`, `owner_id`, `name`, `slug`, `description`, `phone`, `email`, `country`, `city`, `district`, `address`, `latitude`, `longitude`, `star_rating`, `is_active`, `created_at`, `updated_at`, `checkin_time`, `checkout_time`) VALUES
('01krcazt8zbwerhnned5rr73dj', '01krcazt8rsf8zmceenp0mydhq', 'Nhà nghỉ Chung Hòa', 'nha-nghi-chung-hoa-DLWwL', 'Nhà nghỉ Chung Hòa, cách biển 100m', '0987654321', NULL, NULL, 'Thanh Hóa', NULL, 'Số 1 Thanh Hóa', NULL, NULL, '0.0', 1, '2026-05-11 20:17:22', '2026-05-11 23:23:18', '11:00', '12:00');
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 2),
(3, '2022_12_14_083707_create_settings_table', 2),
(4, '2024_04_23_205120_create_pages_table', 2),
(5, '2026_03_02_144258_create_contacts_table', 2),
(6, '2026_03_03_131122_create_filament_blog_tables', 2),
(7, '2026_03_04_070250_create_permission_tables', 2),
(8, '2026_05_11_182408_create_hotels_table', 2),
(9, '2026_05_11_182450_create_hotel_images_table', 2),
(11, '2026_05_11_182612_create_amenities_table', 2),
(12, '2026_05_11_182642_create_bookings_table', 2),
(13, '2026_05_11_182705_create_payments_table', 2),
(15, '2026_05_11_221236_create_hotel_amenities_table', 3),
(16, '2026_05_11_182513_create_room_types_table', 4),
(17, '2026_05_11_233347_create_reviews_table', 5);

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
('3', 'App\\Models\\User', '01krcax26pn35e9wvxs1k6y1da'),
('4', 'App\\Models\\User', '01krcazt8rsf8zmceenp0mydhq');




INSERT INTO `review_images` (`id`, `review_id`, `image`, `created_at`, `updated_at`) VALUES
('01krcppzkf6eyjzqd6n61tt8cp', '01krcppzkahnb8wc0f5hvhb84c', 'reviews/5Vw9bH5RdDRrHex7pbhVvZ1cozxtWiTHuQ32UT1r.png', '2026-05-11 23:42:15', '2026-05-11 23:42:15'),
('01krcppzkkwp2m350bhr64j0mh', '01krcppzkahnb8wc0f5hvhb84c', 'reviews/jkPaRYMEBZYwIVAFbVSC5AYGoqdiX8ymgxyxcwxS.png', '2026-05-11 23:42:15', '2026-05-11 23:42:15'),
('01krcppzkqyv6edwjqqn0fdbbv', '01krcppzkahnb8wc0f5hvhb84c', 'reviews/Gc93uIisB4N25Mjg32xxPtARejaml6yEG3Z3A18U.png', '2026-05-11 23:42:15', '2026-05-11 23:42:15'),
('01krcpyjvte1qde7qjsmer6vyc', '01krcpyjvngd13xc0nneszq42v', 'reviews/TiIHoI8IQpb9TpsWkEQCA7e5ZBo2rUu4gFKzeiFq.png', '2026-05-11 23:46:24', '2026-05-11 23:46:24'),
('01krcpyjvy47cjw0ahnkpb35qv', '01krcpyjvngd13xc0nneszq42v', 'reviews/F2tEjY6PrFXJcj82DWqIfZGsfnj57JowPo00biDJ.png', '2026-05-11 23:46:24', '2026-05-11 23:46:24'),
('01krcpyjw1gcmxn0xr5jb8m9nf', '01krcpyjvngd13xc0nneszq42v', 'reviews/QVAAkM7Vh3Kuw0zwwsA4AbC93xYMpRxiNhnyqtiT.png', '2026-05-11 23:46:24', '2026-05-11 23:46:24');
INSERT INTO `reviews` (`id`, `hotel_id`, `user_id`, `booking_id`, `rating`, `comment`, `cleanliness`, `service`, `location`, `value`, `is_visible`, `created_at`, `updated_at`) VALUES
('01krcppzkahnb8wc0f5hvhb84c', '01krcazt8zbwerhnned5rr73dj', '01krcazt8rsf8zmceenp0mydhq', NULL, 4, 'Khá là ok á', 4, 4, 4, 4, 1, '2026-05-11 23:42:15', '2026-05-11 23:42:15'),
('01krcpt5g0hf7m7wkcg96qmts5', '01krcazt8zbwerhnned5rr73dj', '01krcazt8rsf8zmceenp0mydhq', NULL, 4, 'Khá ok nha', 4, 4, 5, 4, 1, '2026-05-11 23:44:00', '2026-05-11 23:44:00'),
('01krcpyjvngd13xc0nneszq42v', '01krcazt8zbwerhnned5rr73dj', '01krcazt8rsf8zmceenp0mydhq', NULL, 2, 'Tôi đã có 1 trải nghiệp rất tệ', 2, 2, 3, 2, 1, '2026-05-11 23:46:24', '2026-05-11 23:46:24');

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
('1', 'super_admin', 'web', '2026-05-12 03:15:15', '2026-05-12 03:15:15'),
('2', 'admin', 'web', '2026-05-12 03:15:15', '2026-05-12 03:15:15'),
('3', 'room_owner', 'web', '2026-05-12 03:15:15', '2026-05-12 03:15:15'),
('4', 'hotel_owner', 'web', '2026-05-12 03:15:15', '2026-05-12 03:15:15');
INSERT INTO `room_type_images` (`id`, `room_type_id`, `image`, `is_primary`, `sort_order`, `created_at`, `updated_at`) VALUES
('01krcks3wc5qmb6rd0w7s9te2d', '01krcks3w6d7s494m6dz82vebz', 'room-types/MjvYbock2oCkx6vQRYoUK3NiI7kA4oL8arG6Msly.png', 0, 0, '2026-05-11 22:50:59', '2026-05-11 22:50:59'),
('01krcks3whf6g82w90rrnr8y3s', '01krcks3w6d7s494m6dz82vebz', 'room-types/0EiCWn2C54GVEiLHl2pJj1xHFVqMN0eBLV1XKMxt.png', 0, 1, '2026-05-11 22:50:59', '2026-05-11 22:50:59'),
('01krcks3wp6b5xadyhvmvkbfab', '01krcks3w6d7s494m6dz82vebz', 'room-types/x8KrwzdrIwbtVdKwZ960sIuXGOlAWsXy7rhdMqFa.png', 1, 2, '2026-05-11 22:50:59', '2026-05-11 22:50:59'),
('01krcksvce5s1t8mddythqbpd8', '01krcksvc93zwtns93b3mjxqap', 'room-types/cZjf6VqkaTur53DQgevml8lsWvmaMReEfEcSIdzk.png', 1, 0, '2026-05-11 22:51:23', '2026-05-11 22:51:23'),
('01krcksvcmbx4jthptayga65zn', '01krcksvc93zwtns93b3mjxqap', 'room-types/tyxwpjF9UfzD2Lsuza7v4bubIrfSJEEQzXmXEZJF.png', 0, 1, '2026-05-11 22:51:23', '2026-05-11 22:51:23'),
('01krcksvcwz6pb0h07qywe6pe5', '01krcksvc93zwtns93b3mjxqap', 'room-types/WRrnAJkqw20Efb06jtOFi6WOli9HW0AAWTyIjtQx.png', 0, 2, '2026-05-11 22:51:23', '2026-05-11 22:51:23');
INSERT INTO `room_types` (`id`, `hotel_id`, `name`, `description`, `max_adults`, `max_children`, `bedrooms`, `beds`, `bathrooms`, `base_price`, `quantity`, `room_size`, `is_active`, `created_at`, `updated_at`) VALUES
('01krcks3w6d7s494m6dz82vebz', '01krcazt8zbwerhnned5rr73dj', 'Phòng VIP', NULL, 2, 0, 1, 1, 1, '1000000.00', 1, 20, 1, '2026-05-11 22:50:59', '2026-05-11 22:51:37'),
('01krcksvc93zwtns93b3mjxqap', '01krcazt8zbwerhnned5rr73dj', 'Phòng bình dân', NULL, 2, 0, 1, 1, 1, '500000.00', 1, 20, 1, '2026-05-11 22:51:23', '2026-05-11 22:51:37');
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('FBv3CT4WJdy5OGbWgcrxZmerQrL6YjbcGSQNBQqP', '01krcazt8rsf8zmceenp0mydhq', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiYlJoaVNPWjJGaWJkWkJZdE1WU1VUY0ZJUTZUbldsR1JrRXA3eG1oWSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTY6Imh0dHA6Ly9ib29raW5nLXJvb20udGVzdC9ob3RlbHMvbmhhLW5naGktY2h1bmctaG9hLURMV3dMIjtzOjU6InJvdXRlIjtzOjExOiJob3RlbHMuc2hvdyI7fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtzOjI2OiIwMWtyY2F6dDhyc2Y4em1jZWVucDBteWRocSI7fQ==', 1778543190);

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `status`) VALUES
('01krc5w3rxtdvy2ns3ec53dwc9', 'Admin', 'admin@gmail.com', NULL, '$2y$12$KcOyyp8wynZohSXOkPK5GulYVbyURMdmeGPVOaVUa0oHv0mGBugxu', NULL, '2026-05-11 18:47:57', '2026-05-11 18:47:57', ''),
('01krcax26pn35e9wvxs1k6y1da', 'Nguyễn Van A', 'vana@gmail.com', NULL, '$2y$12$g/xSYzOu/0v030QD956wkuCQtRhvPS9/1WB.cO3.8nrD7wYP0Zv0e', NULL, '2026-05-11 20:15:52', '2026-05-11 20:15:52', 'active'),
('01krcazt8rsf8zmceenp0mydhq', 'Nguyễn Van B', 'vanb@gmail.com', NULL, '$2y$12$jWYRl4US.rqZ9dT795N.h.EcfDgnwqC5YIhapaQjGg38ZNv3GxYCu', NULL, '2026-05-11 20:17:22', '2026-05-11 20:17:22', 'active');


/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
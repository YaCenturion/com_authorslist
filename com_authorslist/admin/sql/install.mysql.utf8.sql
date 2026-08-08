--
-- Table structure for table `#__authorslist`
--

CREATE TABLE IF NOT EXISTS `#__authorslist` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL DEFAULT 0,
  `user_id` int NOT NULL DEFAULT 0,
  `name` varchar(400) NOT NULL DEFAULT '',
  `alias` varchar(400) NOT NULL DEFAULT '',
  `display_name` varchar(400) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `description` mediumtext,
  `published` tinyint NOT NULL DEFAULT 0,
  `ordering` int NOT NULL DEFAULT 0,
  `access` int unsigned NOT NULL DEFAULT 1,
  `featured` tinyint unsigned NOT NULL DEFAULT 0,
  `params` text,
  `metakey` text,
  `metadesc` text,
  `metadata` text,
  `language` char(7) NOT NULL DEFAULT '*',
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  `checked_out` int unsigned NULL DEFAULT NULL,
  `checked_out_time` datetime NULL DEFAULT NULL,
  `hits` int unsigned NOT NULL DEFAULT 0,
  `version` int unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_alias` (`alias`(100)),
  KEY `idx_published` (`published`),
  KEY `idx_access` (`access`),
  KEY `idx_language` (`language`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `#__authorslist_article_map`
--

CREATE TABLE IF NOT EXISTS `#__authorslist_article_map` (
  `article_id` int unsigned NOT NULL,
  `author_id` int unsigned NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'author',
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`article_id`,`author_id`),
  KEY `idx_author_id` (`author_id`),
  KEY `idx_article_id` (`article_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

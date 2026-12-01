-- 顾客分片表 customer_shard_0..4 建表 SQL
-- 字段定义来源：database/migrations/2026_11_15_191000_create_customer_shard_tables.php
-- 按 mmos 约定：业务库表结构不走 Laravel migration，用本文件按库人工执行。
-- 管理库只放 customer_hash_configs / customer_hash_maps，不建这些分片表。
--
-- 目标库来自 old_six_admin.shops.database：
--   US 实例(old-six-mysql): old_six_us / old_six_us_webdev / old_six_shoedazzle / old_six_fabkids
--   EU 实例(old-six-mysql-eu): old_six_eu / old_six_eu_webdev
-- 注意：本地目前只有 old_six_us 实际存在，其余库需先建库并授权后再执行对应段落。
--       EU 两段要在 EU 实例上执行，不要拿到 US 实例跑。
--
-- 执行示例：
--   docker exec -i old-six-mysql mysql -uold_six -proot < database/sql/customer_shard_create.sql

SET NAMES utf8mb4;


-- ============================================================
-- 美国站：old_six_us
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_us`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增；OIDC sub = (string)id',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一；全局唯一由 email→id 索引层兜底',
  `password` VARCHAR(255) NULL COMMENT 'Shopify JSON 无此字段，IdP 验登录必需',
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL COMMENT '脏数据，不加唯一、不做 E.164 校验',
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED' COMMENT 'Shopify 原枚举，不压成 bool',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL COMMENT '增量同步水位',
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL COMMENT 'Unix 秒',
  `updated_at` INT UNSIGNED NULL COMMENT 'Unix 秒',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_us`.`customer_shard_1` LIKE `old_six_us`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us`.`customer_shard_2` LIKE `old_six_us`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us`.`customer_shard_3` LIKE `old_six_us`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us`.`customer_shard_4` LIKE `old_six_us`.`customer_shard_0`;


-- ============================================================
-- 美国站：old_six_us_webdev
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_us_webdev`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一',
  `password` VARCHAR(255) NULL,
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL,
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL,
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL,
  `updated_at` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_us_webdev`.`customer_shard_1` LIKE `old_six_us_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us_webdev`.`customer_shard_2` LIKE `old_six_us_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us_webdev`.`customer_shard_3` LIKE `old_six_us_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_us_webdev`.`customer_shard_4` LIKE `old_six_us_webdev`.`customer_shard_0`;


-- ============================================================
-- 美国站：old_six_shoedazzle
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_shoedazzle`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一',
  `password` VARCHAR(255) NULL,
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL,
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL,
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL,
  `updated_at` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_shoedazzle`.`customer_shard_1` LIKE `old_six_shoedazzle`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_shoedazzle`.`customer_shard_2` LIKE `old_six_shoedazzle`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_shoedazzle`.`customer_shard_3` LIKE `old_six_shoedazzle`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_shoedazzle`.`customer_shard_4` LIKE `old_six_shoedazzle`.`customer_shard_0`;


-- ============================================================
-- 美国站：old_six_fabkids
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_fabkids`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一',
  `password` VARCHAR(255) NULL,
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL,
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL,
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL,
  `updated_at` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_fabkids`.`customer_shard_1` LIKE `old_six_fabkids`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_fabkids`.`customer_shard_2` LIKE `old_six_fabkids`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_fabkids`.`customer_shard_3` LIKE `old_six_fabkids`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_fabkids`.`customer_shard_4` LIKE `old_six_fabkids`.`customer_shard_0`;


-- ============================================================
-- 欧洲站（在 old-six-mysql-eu 实例上执行）：old_six_eu
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_eu`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一',
  `password` VARCHAR(255) NULL,
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL,
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL,
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL,
  `updated_at` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_eu`.`customer_shard_1` LIKE `old_six_eu`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu`.`customer_shard_2` LIKE `old_six_eu`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu`.`customer_shard_3` LIKE `old_six_eu`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu`.`customer_shard_4` LIKE `old_six_eu`.`customer_shard_0`;


-- ============================================================
-- 欧洲站（在 old-six-mysql-eu 实例上执行）：old_six_eu_webdev
-- ============================================================
CREATE TABLE IF NOT EXISTS `old_six_eu_webdev`.`customer_shard_0` (
  `id` BIGINT UNSIGNED NOT NULL COMMENT '雪花ID，应用生成，不自增',
  `email` VARCHAR(255) NOT NULL COMMENT '片内唯一',
  `password` VARCHAR(255) NULL,
  `email_verified_at` INT UNSIGNED NULL,
  `first_name` VARCHAR(255) NULL,
  `last_name` VARCHAR(255) NULL,
  `phone` VARCHAR(32) NULL,
  `country_code` VARCHAR(8) NULL COMMENT '注册/首次登录时的市场国家简码',
  `state` VARCHAR(16) NOT NULL DEFAULT 'ENABLED',
  `shopify_gid` VARCHAR(255) NULL,
  `shopify_customer_id` BIGINT UNSIGNED NULL,
  `shopify_created_at` INT UNSIGNED NULL,
  `shopify_updated_at` INT UNSIGNED NULL,
  `email_marketing_state` VARCHAR(32) NULL,
  `is_email_subscribed` TINYINT(1) NULL COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state',
  `phone_marketing_state` VARCHAR(32) NULL,
  `marketing_collected_from` VARCHAR(64) NULL,
  `is_del` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` INT UNSIGNED NULL,
  `updated_at` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_shopify_customer_id` (`shopify_customer_id`),
  KEY `idx_shopify_updated_at` (`shopify_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='顾客分片表';

CREATE TABLE IF NOT EXISTS `old_six_eu_webdev`.`customer_shard_1` LIKE `old_six_eu_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu_webdev`.`customer_shard_2` LIKE `old_six_eu_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu_webdev`.`customer_shard_3` LIKE `old_six_eu_webdev`.`customer_shard_0`;
CREATE TABLE IF NOT EXISTS `old_six_eu_webdev`.`customer_shard_4` LIKE `old_six_eu_webdev`.`customer_shard_0`;


-- ============================================================
-- 兼容已建表：给存量分片表补 is_email_subscribed 列
-- 上面的 CREATE TABLE IF NOT EXISTS 对已存在的表不会生效，需单独 ALTER。
-- 注意：MySQL 8.0 不支持 ADD COLUMN IF NOT EXISTS，这段只跑一次；
--       重复执行会报 Duplicate column name，属正常现象，跳过即可。
-- ============================================================

-- US 实例：old_six_us 已建表，5 张分片逐个补列
ALTER TABLE `old_six_us`.`customer_shard_0`
  ADD COLUMN `is_email_subscribed` TINYINT(1) NULL
    COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state'
    AFTER `email_marketing_state`;
ALTER TABLE `old_six_us`.`customer_shard_1`
  ADD COLUMN `is_email_subscribed` TINYINT(1) NULL
    COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state'
    AFTER `email_marketing_state`;
ALTER TABLE `old_six_us`.`customer_shard_2`
  ADD COLUMN `is_email_subscribed` TINYINT(1) NULL
    COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state'
    AFTER `email_marketing_state`;
ALTER TABLE `old_six_us`.`customer_shard_3`
  ADD COLUMN `is_email_subscribed` TINYINT(1) NULL
    COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state'
    AFTER `email_marketing_state`;
ALTER TABLE `old_six_us`.`customer_shard_4`
  ADD COLUMN `is_email_subscribed` TINYINT(1) NULL
    COMMENT '登录页邮件订阅勾选；未传时为 NULL，区别于 Shopify 的 email_marketing_state'
    AFTER `email_marketing_state`;

-- 其余库若也已建表，在对应实例上放开下面对应的段落执行；未建库的靠上面的 CREATE 即可，不用跑 ALTER。
-- ALTER TABLE `old_six_us_webdev`.`customer_shard_0` ADD COLUMN `is_email_subscribed` TINYINT(1) NULL AFTER `email_marketing_state`;
-- ALTER TABLE `old_six_shoedazzle`.`customer_shard_0` ADD COLUMN `is_email_subscribed` TINYINT(1) NULL AFTER `email_marketing_state`;
-- ALTER TABLE `old_six_fabkids`.`customer_shard_0` ADD COLUMN `is_email_subscribed` TINYINT(1) NULL AFTER `email_marketing_state`;
-- （EU 两段在 old-six-mysql-eu 实例上执行）
-- ALTER TABLE `old_six_eu`.`customer_shard_0` ADD COLUMN `is_email_subscribed` TINYINT(1) NULL AFTER `email_marketing_state`;
-- ALTER TABLE `old_six_eu_webdev`.`customer_shard_0` ADD COLUMN `is_email_subscribed` TINYINT(1) NULL AFTER `email_marketing_state`;


-- ============================================================
-- 验收：确认每张表结构一致、且都落在业务库而不是 old_six_admin
-- ============================================================
SELECT table_schema, table_name, engine, table_collation
FROM information_schema.tables
WHERE table_name LIKE 'customer_shard\\_%'
ORDER BY table_schema, table_name;

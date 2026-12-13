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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP（对齐 mmos User::LEVEL_*）',
  `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web（对齐 mmos）',
  `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple',
  `channel` VARCHAR(64) NULL COMMENT '注册渠道（对齐 mmos）',
  `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们（对齐 mmos）',
  `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe',
  `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒',
  `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒',
  `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒',
  `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒',
  `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒',
  `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒',
  `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒',
  `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒',
  `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒',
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
-- 兼容已建表：给存量分片表补 15 个会员/来源字段
-- 字段来源：mmos-membership-marketing 的 User model（等级/注册来源/会员状态）。
-- 同样只对已存在的表生效一次；MySQL 8.0 无 ADD COLUMN IF NOT EXISTS，
-- 重复执行报 Duplicate column name 属正常，跳过即可。
-- 用一条 ALTER 加多列，AFTER 链按字段顺序摆，避免多次 ALTER。
-- ============================================================

-- US 实例：old_six_us 已建表，5 张分片逐个补列
ALTER TABLE `old_six_us`.`customer_shard_0`
  ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级：0普通/1降级lead/2paygo/10VIP/11精英VIP/12钻石VIP' AFTER `marketing_collected_from`,
  ADD COLUMN `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web' AFTER `level`,
  ADD COLUMN `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple' AFTER `register_device_platform`,
  ADD COLUMN `channel` VARCHAR(64) NULL COMMENT '注册渠道' AFTER `reg_type`,
  ADD COLUMN `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们' AFTER `channel`,
  ADD COLUMN `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe' AFTER `hear_about_us`,
  ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒' AFTER `subscription_provider`,
  ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒' AFTER `subscription_provider_changed_at`,
  ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒' AFTER `first_join_vip_time`,
  ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒' AFTER `last_join_vip_time`,
  ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒' AFTER `cancel_join_vip_time`,
  ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒' AFTER `last_vip_upgrade_time`,
  ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒' AFTER `next_check_vip_down_time`,
  ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒' AFTER `last_vip_down_time`,
  ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒' AFTER `last_subscription_renewal_payment_time`;
ALTER TABLE `old_six_us`.`customer_shard_1`
  ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级' AFTER `marketing_collected_from`,
  ADD COLUMN `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web' AFTER `level`,
  ADD COLUMN `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple' AFTER `register_device_platform`,
  ADD COLUMN `channel` VARCHAR(64) NULL COMMENT '注册渠道' AFTER `reg_type`,
  ADD COLUMN `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们' AFTER `channel`,
  ADD COLUMN `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe' AFTER `hear_about_us`,
  ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒' AFTER `subscription_provider`,
  ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒' AFTER `subscription_provider_changed_at`,
  ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒' AFTER `first_join_vip_time`,
  ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒' AFTER `last_join_vip_time`,
  ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒' AFTER `cancel_join_vip_time`,
  ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒' AFTER `last_vip_upgrade_time`,
  ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒' AFTER `next_check_vip_down_time`,
  ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒' AFTER `last_vip_down_time`,
  ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒' AFTER `last_subscription_renewal_payment_time`;
ALTER TABLE `old_six_us`.`customer_shard_2`
  ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级' AFTER `marketing_collected_from`,
  ADD COLUMN `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web' AFTER `level`,
  ADD COLUMN `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple' AFTER `register_device_platform`,
  ADD COLUMN `channel` VARCHAR(64) NULL COMMENT '注册渠道' AFTER `reg_type`,
  ADD COLUMN `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们' AFTER `channel`,
  ADD COLUMN `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe' AFTER `hear_about_us`,
  ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒' AFTER `subscription_provider`,
  ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒' AFTER `subscription_provider_changed_at`,
  ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒' AFTER `first_join_vip_time`,
  ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒' AFTER `last_join_vip_time`,
  ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒' AFTER `cancel_join_vip_time`,
  ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒' AFTER `last_vip_upgrade_time`,
  ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒' AFTER `next_check_vip_down_time`,
  ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒' AFTER `last_vip_down_time`,
  ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒' AFTER `last_subscription_renewal_payment_time`;
ALTER TABLE `old_six_us`.`customer_shard_3`
  ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级' AFTER `marketing_collected_from`,
  ADD COLUMN `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web' AFTER `level`,
  ADD COLUMN `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple' AFTER `register_device_platform`,
  ADD COLUMN `channel` VARCHAR(64) NULL COMMENT '注册渠道' AFTER `reg_type`,
  ADD COLUMN `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们' AFTER `channel`,
  ADD COLUMN `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe' AFTER `hear_about_us`,
  ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒' AFTER `subscription_provider`,
  ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒' AFTER `subscription_provider_changed_at`,
  ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒' AFTER `first_join_vip_time`,
  ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒' AFTER `last_join_vip_time`,
  ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒' AFTER `cancel_join_vip_time`,
  ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒' AFTER `last_vip_upgrade_time`,
  ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒' AFTER `next_check_vip_down_time`,
  ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒' AFTER `last_vip_down_time`,
  ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒' AFTER `last_subscription_renewal_payment_time`;
ALTER TABLE `old_six_us`.`customer_shard_4`
  ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级' AFTER `marketing_collected_from`,
  ADD COLUMN `register_device_platform` VARCHAR(32) NULL COMMENT '注册平台：shopify/web' AFTER `level`,
  ADD COLUMN `reg_type` TINYINT UNSIGNED NULL COMMENT '注册方式：1邮箱/2Google/3Facebook/4PayPal/5Apple' AFTER `register_device_platform`,
  ADD COLUMN `channel` VARCHAR(64) NULL COMMENT '注册渠道' AFTER `reg_type`,
  ADD COLUMN `hear_about_us` VARCHAR(255) NULL COMMENT '从哪里了解到我们' AFTER `channel`,
  ADD COLUMN `subscription_provider` VARCHAR(32) NULL COMMENT '订阅渠道：ordergroove/stripe' AFTER `hear_about_us`,
  ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL COMMENT '订阅渠道变更时间 Unix 秒' AFTER `subscription_provider`,
  ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL COMMENT '首次入VIP时间 Unix 秒' AFTER `subscription_provider_changed_at`,
  ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL COMMENT '最近入VIP时间 Unix 秒' AFTER `first_join_vip_time`,
  ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL COMMENT '取消VIP时间 Unix 秒' AFTER `last_join_vip_time`,
  ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL COMMENT '最近VIP升级时间 Unix 秒' AFTER `cancel_join_vip_time`,
  ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL COMMENT '下次VIP降级检查时间 Unix 秒' AFTER `last_vip_upgrade_time`,
  ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL COMMENT '最近VIP降级时间 Unix 秒' AFTER `next_check_vip_down_time`,
  ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '最近订阅续费扣款时间 Unix 秒' AFTER `last_vip_down_time`,
  ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL COMMENT '上次订阅续费扣款时间 Unix 秒' AFTER `last_subscription_renewal_payment_time`;

-- 其余库若也已建表，在对应实例上放开下面对应段落；未建库的靠上面的 CREATE 已含这些字段，不用跑 ALTER。
-- 每个库 5 张分片都要补，示例给出 shard_0，其余 1..4 把表名换掉即可。
-- ALTER TABLE `old_six_us_webdev`.`customer_shard_0` ADD COLUMN `level` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '用户等级' AFTER `marketing_collected_from`, ADD COLUMN `register_device_platform` VARCHAR(32) NULL AFTER `level`, ADD COLUMN `reg_type` TINYINT UNSIGNED NULL AFTER `register_device_platform`, ADD COLUMN `channel` VARCHAR(64) NULL AFTER `reg_type`, ADD COLUMN `hear_about_us` VARCHAR(255) NULL AFTER `channel`, ADD COLUMN `subscription_provider` VARCHAR(32) NULL AFTER `hear_about_us`, ADD COLUMN `subscription_provider_changed_at` INT UNSIGNED NULL AFTER `subscription_provider`, ADD COLUMN `first_join_vip_time` INT UNSIGNED NULL AFTER `subscription_provider_changed_at`, ADD COLUMN `last_join_vip_time` INT UNSIGNED NULL AFTER `first_join_vip_time`, ADD COLUMN `cancel_join_vip_time` INT UNSIGNED NULL AFTER `last_join_vip_time`, ADD COLUMN `last_vip_upgrade_time` INT UNSIGNED NULL AFTER `cancel_join_vip_time`, ADD COLUMN `next_check_vip_down_time` INT UNSIGNED NULL AFTER `last_vip_upgrade_time`, ADD COLUMN `last_vip_down_time` INT UNSIGNED NULL AFTER `next_check_vip_down_time`, ADD COLUMN `last_subscription_renewal_payment_time` INT UNSIGNED NULL AFTER `last_vip_down_time`, ADD COLUMN `previous_subscription_renewal_payment_time` INT UNSIGNED NULL AFTER `last_subscription_renewal_payment_time`;
-- ALTER TABLE `old_six_shoedazzle`.`customer_shard_0` ...（同上，替换库名与分片号）
-- ALTER TABLE `old_six_fabkids`.`customer_shard_0` ...（同上）
-- （EU 两段在 old-six-mysql-eu 实例上执行）
-- ALTER TABLE `old_six_eu`.`customer_shard_0` ...（同上）
-- ALTER TABLE `old_six_eu_webdev`.`customer_shard_0` ...（同上）


-- ============================================================
-- 验收：确认每张表结构一致、且都落在业务库而不是 old_six_admin
-- ============================================================
SELECT table_schema, table_name, engine, table_collation
FROM information_schema.tables
WHERE table_name LIKE 'customer_shard\\_%'
ORDER BY table_schema, table_name;

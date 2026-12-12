-- OIDC / OAuth2 授权服务器三张表
--
-- 使用说明：
-- 1. 在店铺业务库（mysql_shop 连接）执行，不要建在管理库 mysql。
-- 2. 时间字段统一 Unix 秒（配合项目 $dateFormat = 'U'），不是 DATETIME。
-- 3. code / token 统一 bin2hex(random_bytes(32))，即 64 位小写 hex。
-- 4. 只新增表，不改动任何已有业务表。
-- 5. 有效期建议：code 600s，access_token 3600s，refresh_token 90 天。

CREATE TABLE IF NOT EXISTS oauth_auth_codes (
    id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code                   CHAR(64) COLLATE utf8mb4_bin NOT NULL COMMENT '授权码，bin2hex(random_bytes(32))',
    user_id                BIGINT UNSIGNED NOT NULL COMMENT '主体 sub，分片 customers.id',
    client_id              VARCHAR(64) NOT NULL COMMENT 'Shopify app 的 client_id',
    redirect_uri           VARCHAR(512) NOT NULL DEFAULT '' COMMENT '签发时绑定的回调地址，RFC 6749 要求与 token 阶段一致',
    scopes                 VARCHAR(255) NOT NULL DEFAULT '' COMMENT '空格分隔的授权范围',
    code_challenge         VARCHAR(128) NOT NULL DEFAULT '' COMMENT 'PKCE challenge',
    code_challenge_method  VARCHAR(16) NOT NULL DEFAULT '' COMMENT 'PKCE method，通常 S256',
    nonce                  VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'OIDC nonce，token 阶段写入 id_token',
    revoked                TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=有效，1=已用/已撤销',
    expires_at             BIGINT UNSIGNED NOT NULL COMMENT 'Unix 秒过期时间',
    created_at             BIGINT UNSIGNED NULL DEFAULT NULL,
    updated_at             BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_oauth_auth_codes_code (code),
    KEY idx_oauth_auth_codes_user (user_id),
    KEY idx_oauth_auth_codes_client (client_id),
    KEY idx_oauth_auth_codes_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_access_tokens (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    token       CHAR(64) COLLATE utf8mb4_bin NOT NULL COMMENT 'access token，bin2hex(random_bytes(32))',
    code_id     BIGINT UNSIGNED NULL DEFAULT NULL COMMENT '来源：oauth_auth_codes.id，authorization_code 分支有值，refresh 分支为 NULL',
    user_id     BIGINT UNSIGNED NOT NULL COMMENT '主体 sub',
    client_id   VARCHAR(64) NOT NULL COMMENT '绑定 client',
    scopes      VARCHAR(255) NOT NULL DEFAULT '',
    revoked     TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=有效，1=已撤销',
    expires_at  BIGINT UNSIGNED NOT NULL COMMENT 'Unix 秒过期时间',
    created_at  BIGINT UNSIGNED NULL DEFAULT NULL,
    updated_at  BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_oauth_access_tokens_token (token),
    KEY idx_oauth_access_tokens_code (code_id),
    KEY idx_oauth_access_tokens_client (client_id),
    KEY idx_oauth_access_tokens_user_client (user_id, client_id),
    KEY idx_oauth_access_tokens_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_refresh_tokens (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    token           CHAR(64) COLLATE utf8mb4_bin NOT NULL COMMENT 'refresh token，bin2hex(random_bytes(32))',
    access_token_id BIGINT UNSIGNED NOT NULL COMMENT '关联的 oauth_access_tokens.id',
    revoked         TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=有效，1=已轮换/已撤销',
    expires_at      BIGINT UNSIGNED NOT NULL COMMENT 'Unix 秒过期时间',
    created_at      BIGINT UNSIGNED NULL DEFAULT NULL,
    updated_at      BIGINT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_oauth_refresh_tokens_token (token),
    KEY idx_oauth_refresh_tokens_access (access_token_id),
    KEY idx_oauth_refresh_tokens_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

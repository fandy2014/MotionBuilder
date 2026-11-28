CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL,
    email VARCHAR NOT NULL UNIQUE,
    password VARCHAR NOT NULL,
    is_admin INTEGER NOT NULL DEFAULT 0,
    free_used INTEGER NOT NULL DEFAULT 0,
    bonus INTEGER NOT NULL DEFAULT 0,
    bonus_used INTEGER NOT NULL DEFAULT 0,
    monthly_limit INTEGER NOT NULL DEFAULT 0,
    sub_until DATE,
    period_key VARCHAR,
    period_used INTEGER NOT NULL DEFAULT 0,
    remember_token VARCHAR,
    created_at DATETIME,
    updated_at DATETIME
);

CREATE TABLE studio_settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    free_limit INTEGER NOT NULL DEFAULT 3,
    buy_text VARCHAR NOT NULL DEFAULT ''
);
INSERT INTO studio_settings (id) VALUES (1);

CREATE TABLE videos (
    id VARCHAR NOT NULL PRIMARY KEY,
    user_id INTEGER REFERENCES users(id),
    legacy_owner VARCHAR,
    kind VARCHAR NOT NULL,
    status VARCHAR NOT NULL,
    root_id VARCHAR NOT NULL,
    charge VARCHAR,
    revisions_used INTEGER NOT NULL DEFAULT 0,
    payload TEXT NOT NULL,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME
);
CREATE INDEX videos_legacy_owner_index ON videos (legacy_owner);
CREATE INDEX videos_status_index ON videos (status);
CREATE INDEX videos_root_id_index ON videos (root_id);
CREATE INDEX videos_user_id_created_at_index ON videos (user_id, created_at);

CREATE TABLE projects (
    id VARCHAR NOT NULL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id),
    payload TEXT NOT NULL,
    created_at DATETIME,
    updated_at DATETIME
);

CREATE TABLE media_assets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    path VARCHAR NOT NULL,
    user_id INTEGER REFERENCES users(id),
    legacy_owner VARCHAR
);
CREATE INDEX media_assets_legacy_owner_index ON media_assets (legacy_owner);
CREATE INDEX media_assets_path_user_id_index ON media_assets (path, user_id);

CREATE TABLE vouchers (
    code VARCHAR NOT NULL PRIMARY KEY,
    videos INTEGER NOT NULL,
    max_uses INTEGER NOT NULL,
    disabled INTEGER NOT NULL DEFAULT 0,
    note VARCHAR NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL
);
CREATE TABLE redemptions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code VARCHAR NOT NULL REFERENCES vouchers(code) ON DELETE CASCADE,
    owner VARCHAR NOT NULL,
    UNIQUE(code, owner)
);

CREATE TABLE legacy_devices (
    owner VARCHAR NOT NULL PRIMARY KEY,
    used INTEGER NOT NULL,
    bonus INTEGER NOT NULL,
    linked_user INTEGER REFERENCES users(id)
);
CREATE TABLE imports (name VARCHAR NOT NULL PRIMARY KEY);

CREATE TABLE jobs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    queue VARCHAR NOT NULL,
    payload TEXT NOT NULL,
    attempts INTEGER NOT NULL,
    reserved_at INTEGER,
    available_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX jobs_queue_index ON jobs (queue);
CREATE TABLE failed_jobs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    uuid VARCHAR NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

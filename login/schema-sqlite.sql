CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL DEFAULT '',
    auth_version INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE tokens (
    hash TEXT NOT NULL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    purpose TEXT NOT NULL,
    expires_at INTEGER NOT NULL
);

CREATE TABLE attempts (
    name TEXT NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX ix_attempts ON attempts (name, created_at);

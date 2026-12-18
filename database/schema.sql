-- Lunaria — database schema (SQLite; kept portable so it also runs on MySQL)
-- Structured lists (guide sections, timeline, landmarks ...) are stored as JSON text.

CREATE TABLE IF NOT EXISTS settings (
  name  VARCHAR(64) PRIMARY KEY,
  value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS countries (
  slug        VARCHAR(64) PRIMARY KEY,
  name        VARCHAR(128) NOT NULL,
  iso         VARCHAR(3),
  cover       VARCHAR(255),
  capital     VARCHAR(128),
  population  VARCHAR(64),
  currency    VARCHAR(128),
  language    VARCHAR(128),
  eu_since    INTEGER,
  intro       TEXT,
  traditions  TEXT,   -- JSON array of HTML strings
  foods       TEXT,
  geography   TEXT,
  facts       TEXT
);

CREATE TABLE IF NOT EXISTS cities (
  slug         VARCHAR(64) PRIMARY KEY,
  country_slug VARCHAR(64) NOT NULL REFERENCES countries(slug),
  name         VARCHAR(128) NOT NULL,
  lat          REAL,
  lng          REAL,
  tagline      VARCHAR(255),
  intro        TEXT,
  duration     VARCHAR(64),
  cover        VARCHAR(255),
  guide_cover  VARCHAR(255),
  highlights   TEXT,  -- JSON array
  guide        TEXT,  -- JSON [[title, [items]]]
  timeline     TEXT,  -- JSON [[year, text]]
  landmarks    TEXT,  -- JSON [{name, text, photo}]
  extras       TEXT   -- JSON {section: [items]}
);

CREATE TABLE IF NOT EXISTS notes (
  id        INTEGER PRIMARY KEY AUTOINCREMENT,
  city_slug VARCHAR(64) NOT NULL REFERENCES cities(slug),
  photo     VARCHAR(255) NOT NULL,
  title     VARCHAR(255) NOT NULL,
  body      TEXT NOT NULL,
  sort      INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS photos (
  id          VARCHAR(255) PRIMARY KEY,   -- "country/city/file"
  country     VARCHAR(64) NOT NULL,
  city        VARCHAR(64) NOT NULL,
  file        VARCHAR(128) NOT NULL,
  taken       VARCHAR(19),                -- "YYYY-MM-DD HH:MM:SS"
  landscape   INTEGER NOT NULL DEFAULT 1,
  color       VARCHAR(7),
  width       INTEGER,
  height      INTEGER,
  lat         REAL,
  lng         REAL
);
CREATE INDEX IF NOT EXISTS idx_photos_city  ON photos(city, taken);
CREATE INDEX IF NOT EXISTS idx_photos_taken ON photos(taken);

-- ---------------------------------------------------------------
-- Community (Phase 3): accounts. The importer never touches these tables.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      VARCHAR(24)  NOT NULL UNIQUE,   -- stored lowercase
  email         VARCHAR(190) NOT NULL UNIQUE,   -- stored lowercase
  password_hash VARCHAR(255) NOT NULL,
  display_name  VARCHAR(60)  NOT NULL,
  bio           VARCHAR(400),
  home_city     VARCHAR(80),
  avatar        VARCHAR(120),                    -- file name in public/uploads/avatars
  favourites    TEXT,                            -- JSON array of favourite places
  created_at    VARCHAR(19) NOT NULL,
  last_login    VARCHAR(19)
);

CREATE TABLE IF NOT EXISTS user_countries (
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  iso     VARCHAR(3) NOT NULL,                   -- ISO 3166 numeric code, as used by the world map
  PRIMARY KEY (user_id, iso)
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  ident      VARCHAR(190) NOT NULL,              -- lowercase login name or "ip:<address>"
  created_at INTEGER NOT NULL                    -- unix time
);
CREATE INDEX IF NOT EXISTS idx_attempts ON login_attempts(ident, created_at);

-- ---------------------------------------------------------------
-- Community (Phase 4): travel stories written by users
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stories (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  title        VARCHAR(120) NOT NULL,
  subtitle     VARCHAR(200),
  body         TEXT NOT NULL,                  -- plain text; blank lines = paragraphs, "## " = subheading
  country_iso  VARCHAR(3),                     -- ISO numeric, same codes as the world map
  city         VARCHAR(80),                    -- free text, as the author wrote it
  city_slug    VARCHAR(64),                    -- linked atlas city when the name matches one
  travel_start VARCHAR(10),                    -- YYYY-MM-DD
  travel_end   VARCHAR(10),
  tips         TEXT,                           -- JSON array of recommendations
  cover_id     INTEGER,                        -- story_photos.id
  status       VARCHAR(10) NOT NULL DEFAULT 'draft',   -- draft | published
  created_at   VARCHAR(19) NOT NULL,
  updated_at   VARCHAR(19) NOT NULL,
  published_at VARCHAR(19)
);
CREATE INDEX IF NOT EXISTS idx_stories_feed ON stories(status, published_at);
CREATE INDEX IF NOT EXISTS idx_stories_user ON stories(user_id);

CREATE TABLE IF NOT EXISTS story_photos (
  id       INTEGER PRIMARY KEY AUTOINCREMENT,
  story_id INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
  file     VARCHAR(80) NOT NULL,               -- base name; files are <file>-640.webp and <file>-2000.webp
  width    INTEGER NOT NULL,
  height   INTEGER NOT NULL,
  color    VARCHAR(7),
  caption  VARCHAR(200),
  sort     INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_story_photos ON story_photos(story_id, sort);

-- ---------------------------------------------------------------
-- Community (Phase 5): likes, comments, follows, saves
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS story_likes (
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  story_id   INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
  created_at VARCHAR(19) NOT NULL,
  PRIMARY KEY (user_id, story_id)
);
CREATE INDEX IF NOT EXISTS idx_likes_story ON story_likes(story_id);

CREATE TABLE IF NOT EXISTS comments (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  story_id   INTEGER NOT NULL REFERENCES stories(id) ON DELETE CASCADE,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  body       VARCHAR(1000) NOT NULL,
  created_at VARCHAR(19) NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_comments_story ON comments(story_id, created_at);

CREATE TABLE IF NOT EXISTS follows (
  follower_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  followed_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  created_at  VARCHAR(19) NOT NULL,
  PRIMARY KEY (follower_id, followed_id)
);
CREATE INDEX IF NOT EXISTS idx_follows_followed ON follows(followed_id);

-- ---------------------------------------------------------------
-- Community (Phase 7): likes and comments on the author's photographs (archive, city pages)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS photo_likes (
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  photo_id   VARCHAR(190) NOT NULL,              -- photos.id, "country/city/file"
  created_at VARCHAR(19) NOT NULL,
  PRIMARY KEY (user_id, photo_id)
);
CREATE INDEX IF NOT EXISTS idx_photo_likes ON photo_likes(photo_id);

CREATE TABLE IF NOT EXISTS photo_comments (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  photo_id   VARCHAR(190) NOT NULL,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  body       VARCHAR(1000) NOT NULL,
  created_at VARCHAR(19) NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_photo_comments ON photo_comments(photo_id, created_at);

CREATE TABLE IF NOT EXISTS saves (
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  kind       VARCHAR(10) NOT NULL,          -- 'story' | 'city'
  ref        VARCHAR(64) NOT NULL,          -- story id or atlas city slug
  created_at VARCHAR(19) NOT NULL,
  PRIMARY KEY (user_id, kind, ref)
);

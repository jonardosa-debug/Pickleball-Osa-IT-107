-- =====================================================================
-- IT 107 — Secure Registration, Authentication and Monitoring System
-- Pickleball Court Booking System
-- MariaDB / MySQL schema
-- =====================================================================

CREATE DATABASE IF NOT EXISTS pickleball_secure
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE pickleball_secure;

-- ---------------------------------------------------------------------
-- Accounts. ID Number is the primary key, exactly as the handout says.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id_number            CHAR(9)      NOT NULL,
  first_name           VARCHAR(50)  NOT NULL,
  middle_name          VARCHAR(50)  NULL,
  family_name          VARCHAR(50)  NOT NULL,
  name_extension       VARCHAR(10)  NULL,
  birthdate            DATE         NOT NULL,
  age                  TINYINT UNSIGNED NOT NULL,
  purok_street         VARCHAR(50)  NOT NULL,
  barangay             VARCHAR(50)  NOT NULL,
  municipality         VARCHAR(50)  NOT NULL,
  province             VARCHAR(50)  NOT NULL,
  country              VARCHAR(50)  NOT NULL,
  zip_code             CHAR(4)      NOT NULL,
  email                VARCHAR(100) NOT NULL,
  username             VARCHAR(32)  NOT NULL,
  password_hash        VARCHAR(255) NOT NULL,
  role                 ENUM('user','admin') NOT NULL DEFAULT 'user',
  emergency_contact    VARCHAR(11)  NOT NULL,
  skill_level          ENUM('Beginner','Intermediate','Advanced','Pro') NOT NULL,
  years_playing        TINYINT UNSIGNED NOT NULL,
  preferred_court      ENUM('Court 1','Court 2','Court 3','Court 4') NOT NULL,
  medical_notes_enc    TEXT         NULL,
  email_verified_at    DATETIME     NULL,
  consent_at           DATETIME     NOT NULL,
  failed_attempts      INT UNSIGNED NOT NULL DEFAULT 0,
  lockout_tier         TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until         DATETIME     NULL,
  last_failed_at       DATETIME     NULL,
  last_login_at        DATETIME     NULL,
  created_at           DATETIME     NOT NULL,
  PRIMARY KEY (id_number),
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Three security questions per account. Answers are hashed.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_answers (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number      CHAR(9)      NOT NULL,
  question_code  CHAR(2)      NOT NULL,
  question_text  VARCHAR(255) NOT NULL,
  answer_hash    VARCHAR(255) NOT NULL,
  created_at     DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_answer_user_question (id_number, question_code),
  CONSTRAINT fk_answer_user FOREIGN KEY (id_number) REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Last 3 password hashes (protection 7).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_history (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number      CHAR(9)      NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  created_at     DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_history_user (id_number, id DESC),
  CONSTRAINT fk_history_user FOREIGN KEY (id_number) REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- One-time codes. The code itself is hashed, never stored in clear.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otps (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_number   CHAR(9)      NOT NULL,
  purpose     ENUM('register','login','reset') NOT NULL,
  otp_hash    VARCHAR(255) NOT NULL,
  expires_at  DATETIME     NOT NULL,
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used_at     DATETIME     NULL,
  created_at  DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_otp_lookup (id_number, purpose, id),
  KEY idx_otp_created (created_at),
  CONSTRAINT fk_otp_user FOREIGN KEY (id_number) REFERENCES users (id_number) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Every log-in attempt (used by lockout and IP blocking).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username_typed  VARCHAR(100) NOT NULL,
  id_number       CHAR(9)      NULL,
  ip_address      VARCHAR(45)  NOT NULL,
  user_agent      VARCHAR(500) NULL,
  success         TINYINT(1)   NOT NULL DEFAULT 0,
  reason          VARCHAR(30)  NOT NULL DEFAULT 'password',
  created_at      DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempt_ip (ip_address, created_at),
  KEY idx_attempt_user (id_number, created_at),
  KEY idx_attempt_success (success, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Append-only activity log (section 13.4). No UPDATE or DELETE in code.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_type      VARCHAR(40)  NOT NULL,
  username_typed  VARCHAR(100) NULL,
  user_id         CHAR(9)      NULL,
  ip_address      VARCHAR(45)  NOT NULL,
  user_agent      VARCHAR(500) NULL,
  details         TEXT         NULL,
  created_at      DATETIME     NOT NULL,
  PRIMARY KEY (id),
  KEY idx_log_event (event_type, created_at),
  KEY idx_log_created (created_at),
  KEY idx_log_ip (ip_address, created_at),
  KEY idx_log_username (username_typed, created_at),
  KEY idx_log_user (user_id, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Flags written by scripts/monitor.php. One per pattern + target + day.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_flags (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  pattern     VARCHAR(40)  NOT NULL,
  target      VARCHAR(100) NOT NULL,
  severity    ENUM('HIGH','MEDIUM','LOW') NOT NULL,
  details     TEXT         NOT NULL,
  flag_date   DATE         NOT NULL,
  created_at  DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_flag_day (pattern, target, flag_date),
  KEY idx_flag_date (flag_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- IP blocks (protection 5).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ip_blocks (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address     VARCHAR(45) NOT NULL,
  blocked_until  DATETIME    NOT NULL,
  failure_count  INT UNSIGNED NOT NULL DEFAULT 0,
  created_at     DATETIME    NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ip (ip_address),
  KEY idx_ip_until (blocked_until)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Small booking module so the system is a real working system.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS courts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(50)  NOT NULL,
  hourly_rate  INT UNSIGNED NOT NULL,
  peak_rate    INT UNSIGNED NOT NULL,
  active       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ref           VARCHAR(12)  NOT NULL,
  id_number     CHAR(9)      NOT NULL,
  court_id      INT UNSIGNED NOT NULL,
  booking_date  DATE         NOT NULL,
  start_hour    TINYINT UNSIGNED NOT NULL,
  hours         TINYINT UNSIGNED NOT NULL,
  players       TINYINT UNSIGNED NOT NULL,
  total         INT UNSIGNED NOT NULL,
  status        ENUM('confirmed','cancelled','paid') NOT NULL DEFAULT 'confirmed',
  created_at    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_ref (ref),
  KEY idx_booking_user (id_number, booking_date),
  KEY idx_booking_date (booking_date),
  CONSTRAINT fk_booking_user FOREIGN KEY (id_number) REFERENCES users (id_number) ON DELETE CASCADE,
  CONSTRAINT fk_booking_court FOREIGN KEY (court_id) REFERENCES courts (id)
) ENGINE=InnoDB;

-- The primary key is what makes double booking impossible at the database level.
CREATE TABLE IF NOT EXISTS booking_slots (
  court_id      INT UNSIGNED NOT NULL,
  booking_date  DATE         NOT NULL,
  hour          TINYINT UNSIGNED NOT NULL,
  booking_id    BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (court_id, booking_date, hour),
  KEY idx_slot_booking (booking_id),
  CONSTRAINT fk_slot_court FOREIGN KEY (court_id) REFERENCES courts (id),
  CONSTRAINT fk_slot_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Append-only is enforced by the database, not only by application code.
-- Even the administrator cannot UPDATE or DELETE activity_log rows.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_activity_log_no_update;
CREATE TRIGGER trg_activity_log_no_update
BEFORE UPDATE ON activity_log FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: rows cannot be updated';

DROP TRIGGER IF EXISTS trg_activity_log_no_delete;
CREATE TRIGGER trg_activity_log_no_delete
BEFORE DELETE ON activity_log FOR EACH ROW
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: rows cannot be deleted';

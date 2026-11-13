-- =====================================================================
-- DATABASE 1: trashtalk_main  (Users and Waste Reports)   12 tables
-- Import order: 01 -> 02 -> 03 -> 04
-- =====================================================================
CREATE DATABASE IF NOT EXISTS trashtalk_main
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trashtalk_main;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS password_resets, rewards, report_feedback, report_status_log,
  collector_dispatch, waste_reports, collector_waste_types, collectors,
  waste_types, areas, admins, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admins (
  admin_id       INT AUTO_INCREMENT PRIMARY KEY,
  username       VARCHAR(50) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE areas (
  area_id    INT AUTO_INCREMENT PRIMARY KEY,
  area_name  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE waste_types (
  type_id        INT AUTO_INCREMENT PRIMARY KEY,
  type_name      VARCHAR(50) NOT NULL UNIQUE,
  handling_note  VARCHAR(255) NULL
) ENGINE=InnoDB;

-- NOTE: collectors log in with their phone number (phone is UNIQUE)
CREATE TABLE collectors (
  collector_id   INT AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  phone          VARCHAR(20)  NOT NULL UNIQUE,
  area_id        INT NOT NULL,
  vehicle_type   VARCHAR(50)  NULL,
  availability   ENUM('available','busy','off_duty') NOT NULL DEFAULT 'available',
  password_hash  VARCHAR(255) NOT NULL,
  status         ENUM('active','inactive') NOT NULL DEFAULT 'active',
  CONSTRAINT fk_collectors_area FOREIGN KEY (area_id) REFERENCES areas(area_id)
) ENGINE=InnoDB;

CREATE TABLE collector_waste_types (
  collector_id  INT NOT NULL,
  type_id       INT NOT NULL,
  PRIMARY KEY (collector_id, type_id),
  CONSTRAINT fk_cwt_collector FOREIGN KEY (collector_id) REFERENCES collectors(collector_id) ON DELETE CASCADE,
  CONSTRAINT fk_cwt_type      FOREIGN KEY (type_id)      REFERENCES waste_types(type_id)   ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE waste_reports (
  report_id       INT AUTO_INCREMENT PRIMARY KEY,
  user_id         INT NOT NULL,
  area_id         INT NOT NULL,
  type_id         INT NOT NULL,
  collector_id    INT NULL,
  location        VARCHAR(255) NOT NULL,
  mobile          VARCHAR(20)  NOT NULL,
  photo           VARCHAR(255) NULL,
  status          ENUM('Pending','Assigned','In Progress','Completed','Rejected') NOT NULL DEFAULT 'Pending',
  points_awarded  INT NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reports_status (status),
  INDEX idx_reports_created (created_at),
  CONSTRAINT fk_reports_user      FOREIGN KEY (user_id)      REFERENCES users(user_id),
  CONSTRAINT fk_reports_area      FOREIGN KEY (area_id)      REFERENCES areas(area_id),
  CONSTRAINT fk_reports_type      FOREIGN KEY (type_id)      REFERENCES waste_types(type_id),
  CONSTRAINT fk_reports_collector FOREIGN KEY (collector_id) REFERENCES collectors(collector_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE collector_dispatch (
  dispatch_id      INT AUTO_INCREMENT PRIMARY KEY,
  report_id        INT NOT NULL,
  collector_id     INT NOT NULL,
  dispatch_mode    ENUM('auto','manual') NOT NULL DEFAULT 'auto',
  dispatch_status  ENUM('Assigned','In Progress','Completed','Reassigned') NOT NULL DEFAULT 'Assigned',
  proof_photo      VARCHAR(255) NULL,   -- proof-of-cleanup photo uploaded by the collector (file name in uploads/proof/)
  assigned_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_disp_report    FOREIGN KEY (report_id)    REFERENCES waste_reports(report_id) ON DELETE CASCADE,
  CONSTRAINT fk_disp_collector FOREIGN KEY (collector_id) REFERENCES collectors(collector_id)
) ENGINE=InnoDB;

-- changed_by = id of the actor. The role is written at the start of `remark`,
-- e.g. "[admin] Approved", "[collector] Garbage picked up", "[system] Auto-dispatched"
CREATE TABLE report_status_log (
  log_id      INT AUTO_INCREMENT PRIMARY KEY,
  report_id   INT NOT NULL,
  old_status  VARCHAR(20) NULL,
  new_status  VARCHAR(20) NOT NULL,
  changed_by  INT NULL,
  remark      VARCHAR(255) NULL,
  changed_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_report FOREIGN KEY (report_id) REFERENCES waste_reports(report_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE report_feedback (
  feedback_id  INT AUTO_INCREMENT PRIMARY KEY,
  report_id    INT NOT NULL,
  user_id      INT NOT NULL,
  rating       TINYINT NOT NULL,
  comment      TEXT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
  CONSTRAINT fk_fb_report FOREIGN KEY (report_id) REFERENCES waste_reports(report_id) ON DELETE CASCADE,
  CONSTRAINT fk_fb_user   FOREIGN KEY (user_id)   REFERENCES users(user_id)
) ENGINE=InnoDB;

-- SOURCE table of the rewards link. Triggers (03_triggers.sql) copy every change
-- to trashtalk_engage.rewards automatically.
CREATE TABLE rewards (
  reward_id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL UNIQUE,
  reward_points  INT NOT NULL DEFAULT 0,
  last_updated   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- No ON DELETE CASCADE on purpose: cascades do not fire triggers, so the engage copy would be left behind.
  -- To remove a citizen: DELETE FROM rewards first (trigger removes the copy), then DELETE FROM users.
  CONSTRAINT fk_rewards_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  reset_id    INT AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(150) NOT NULL,
  token       VARCHAR(255) NOT NULL,
  expires_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reset_email (email)
) ENGINE=InnoDB;

-- =====================================================================
-- DATABASE 2: trashtalk_engage  (Community, Rewards and Content)  11 tables
-- =====================================================================
CREATE DATABASE IF NOT EXISTS trashtalk_engage
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trashtalk_engage;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS recycling_tips, collection_schedules, notifications, event_participants,
  cleanup_events, user_badges, badges, reward_redemptions, reward_items, points_ledger, rewards;
SET FOREIGN_KEY_CHECKS = 1;

-- MIRROR of trashtalk_main.rewards. NEVER write to this table from PHP:
-- only the triggers in 03_triggers.sql write here.
CREATE TABLE rewards (
  reward_id      INT PRIMARY KEY,                -- same value as trashtalk_main.rewards.reward_id
  user_id        INT NOT NULL UNIQUE,            -- logical reference to trashtalk_main.users
  reward_points  INT NOT NULL DEFAULT 0,
  last_updated   TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE points_ledger (
  ledger_id    INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,                      -- logical ref -> trashtalk_main.users
  reward_id    INT NOT NULL,
  source_type  VARCHAR(30) NOT NULL,              -- 'report' | 'event' | 'redemption' | 'bonus'
  source_id    INT NULL,                          -- report_id / event_id / redemption_id
  points       INT NOT NULL,                      -- negative when points are spent
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ledger_user (user_id),
  CONSTRAINT fk_ledger_reward FOREIGN KEY (reward_id) REFERENCES rewards(reward_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reward_items (
  item_id      INT AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(100) NOT NULL,
  description  TEXT NULL,
  points_cost  INT NOT NULL,
  stock        INT NOT NULL DEFAULT 0,
  status       ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

CREATE TABLE reward_redemptions (
  redemption_id  INT AUTO_INCREMENT PRIMARY KEY,
  reward_id      INT NOT NULL,
  item_id        INT NOT NULL,
  status         ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  redeemed_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_red_reward FOREIGN KEY (reward_id) REFERENCES rewards(reward_id) ON DELETE CASCADE,
  CONSTRAINT fk_red_item   FOREIGN KEY (item_id)   REFERENCES reward_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE badges (
  badge_id         INT AUTO_INCREMENT PRIMARY KEY,
  badge_name       VARCHAR(50) NOT NULL UNIQUE,
  criteria         VARCHAR(255) NULL,
  points_required  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE user_badges (
  user_id    INT NOT NULL,                        -- logical ref -> trashtalk_main.users
  badge_id   INT NOT NULL,
  earned_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, badge_id),
  CONSTRAINT fk_ub_badge FOREIGN KEY (badge_id) REFERENCES badges(badge_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cleanup_events (
  event_id        INT AUTO_INCREMENT PRIMARY KEY,
  title           VARCHAR(150) NOT NULL,
  description     TEXT NULL,
  area_id         INT NOT NULL,                   -- logical ref -> trashtalk_main.areas
  event_date      DATETIME NOT NULL,
  max_volunteers  INT NOT NULL DEFAULT 20,
  created_by      INT NOT NULL                    -- logical ref -> trashtalk_main.admins
) ENGINE=InnoDB;

CREATE TABLE event_participants (
  event_id   INT NOT NULL,
  user_id    INT NOT NULL,                        -- logical ref -> trashtalk_main.users
  attended   TINYINT(1) NOT NULL DEFAULT 0,
  joined_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id, user_id),
  CONSTRAINT fk_ep_event FOREIGN KEY (event_id) REFERENCES cleanup_events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id  INT AUTO_INCREMENT PRIMARY KEY,
  user_id          INT NOT NULL,                  -- id of the user / admin / collector
  user_type        ENUM('user','admin','collector') NOT NULL DEFAULT 'user',
  message          VARCHAR(255) NOT NULL,
  is_read          TINYINT(1) NOT NULL DEFAULT 0,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_type, user_id, is_read)
) ENGINE=InnoDB;

CREATE TABLE collection_schedules (
  schedule_id    INT AUTO_INCREMENT PRIMARY KEY,
  area_id        INT NOT NULL,                    -- logical ref -> trashtalk_main.areas
  waste_type_id  INT NOT NULL,                    -- logical ref -> trashtalk_main.waste_types
  day_of_week    ENUM('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  pickup_time    TIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE recycling_tips (
  tip_id      INT AUTO_INCREMENT PRIMARY KEY,
  category    VARCHAR(50) NOT NULL,
  title       VARCHAR(150) NOT NULL,
  content     TEXT NOT NULL,
  created_by  INT NOT NULL                        -- logical ref -> trashtalk_main.admins
) ENGINE=InnoDB;

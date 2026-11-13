-- =====================================================================
-- THE LINK BETWEEN THE TWO DATABASES
-- trashtalk_main.rewards (source)  --triggers-->  trashtalk_engage.rewards (mirror)
-- Run AFTER 01 and 02. Requires a MySQL user with privileges on BOTH databases.
-- =====================================================================
USE trashtalk_main;

DROP TRIGGER IF EXISTS trg_rewards_ai;
DROP TRIGGER IF EXISTS trg_rewards_au;
DROP TRIGGER IF EXISTS trg_rewards_ad;

DELIMITER $$

CREATE TRIGGER trg_rewards_ai AFTER INSERT ON trashtalk_main.rewards
FOR EACH ROW
BEGIN
  INSERT INTO trashtalk_engage.rewards (reward_id, user_id, reward_points, last_updated)
  VALUES (NEW.reward_id, NEW.user_id, NEW.reward_points, NEW.last_updated);
END$$

CREATE TRIGGER trg_rewards_au AFTER UPDATE ON trashtalk_main.rewards
FOR EACH ROW
BEGIN
  UPDATE trashtalk_engage.rewards
     SET user_id = NEW.user_id,
         reward_points = NEW.reward_points,
         last_updated = NEW.last_updated
   WHERE reward_id = OLD.reward_id;
END$$

CREATE TRIGGER trg_rewards_ad AFTER DELETE ON trashtalk_main.rewards
FOR EACH ROW
BEGIN
  DELETE FROM trashtalk_engage.rewards WHERE reward_id = OLD.reward_id;
END$$

DELIMITER ;

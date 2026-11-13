-- =====================================================================
-- SAMPLE DATA so every member can test immediately. Run AFTER 03_triggers.sql
-- Demo logins (CHANGE before the final demo):
--   Admin     : username  admin               password Admin@123
--   Citizen   : email     demo@trashtalk.test password User@123
--   Collector : phone     01700000000         password Collector@123
-- =====================================================================
USE trashtalk_main;

INSERT INTO areas (area_name) VALUES
 ('Mirpur'),('Dhanmondi'),('Uttara'),('Gulshan'),('Mohammadpur'),('Boropool');

INSERT INTO waste_types (type_name, handling_note) VALUES
 ('Plastic','Needs a vehicle with a separate plastic bin'),
 ('Degradable','Organic or food waste, collect within 24 hours'),
 ('Recyclable','Metal, cans and other recyclables'),
 ('Paper','Keep dry, no mixing with organic waste'),
 ('Glass','Handle with gloves, use a sealed container'),
 ('E-waste','Electronic items, special handling'),
 ('Hazardous','Chemicals or medical waste, trained staff only');

INSERT INTO admins (username, password_hash) VALUES ('admin', '$2y$10$me4S9.ZjDlICk5XKmA3UkOBCcO5pA2CBwyyaogcQiNffH36ghqCiu');

INSERT INTO users (name, email, password_hash) VALUES ('Demo Citizen', 'demo@trashtalk.test', '$2y$10$991gflw/X.bFvkkRTtKshuYSVuBaCs2lGO9I/7TrCxYsxmq3HNEJe');
INSERT INTO rewards (user_id, reward_points) VALUES (LAST_INSERT_ID(), 0);   -- trigger copies it to trashtalk_engage.rewards

INSERT INTO collectors (name, phone, area_id, vehicle_type, availability, password_hash) VALUES
 ('Demo Collector', '01700000000', 1, 'Pickup van', 'available', '$2y$10$6uriEsAz5QIwhltK67Yc4eJ0TF3K7kJ0/zBnCom4rTX8KYR0/uhDm');
INSERT INTO collector_waste_types (collector_id, type_id) VALUES (1,1),(1,3);

USE trashtalk_engage;

INSERT INTO badges (badge_name, criteria, points_required) VALUES
 ('Eco Starter',   'Earn your first 10 points',  10),
 ('Eco Hero',      'Reach 100 points',          100),
 ('Eco Champion',  'Reach 500 points',          500),
 ('Event Volunteer','Attend a clean-up event',     0);

INSERT INTO reward_items (title, description, points_cost, stock, status) VALUES
 ('5% Discount Coupon', 'Discount coupon from a partner shop', 50, 100, 'active'),
 ('Reusable Bag',       'Eco-friendly cloth bag',             120,  30, 'active'),
 ('Tree Sapling',       'A sapling to plant at home',          80,  50, 'active');

INSERT INTO recycling_tips (category, title, content, created_by) VALUES
 ('Sort Your Waste','Separate organic and inorganic','Keep food waste apart from plastic, paper and metal so more can be recycled.',1),
 ('Composting','Turn food scraps into compost','Vegetable peels, tea leaves and eggshells make nutrient-rich compost for plants.',1),
 ('Upcycling','Give old items a new life','Turn glass jars, old clothes and bottles into useful new products.',1);

INSERT INTO collection_schedules (area_id, waste_type_id, day_of_week, pickup_time) VALUES
 (1,2,'Saturday','07:00:00'),(1,1,'Monday','08:00:00'),(2,3,'Tuesday','08:30:00');

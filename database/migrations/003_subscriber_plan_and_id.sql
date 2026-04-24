ALTER TABLE subscribers
    ADD COLUMN plan_name VARCHAR(80) NOT NULL DEFAULT '' AFTER subscriber_type,
    ADD COLUMN id_type VARCHAR(40) NOT NULL DEFAULT 'other' AFTER plan_name,
    ADD COLUMN id_photo_path VARCHAR(255) NULL AFTER id_type,
    ADD INDEX idx_subscribers_plan_name (plan_name),
    ADD INDEX idx_subscribers_id_type (id_type);

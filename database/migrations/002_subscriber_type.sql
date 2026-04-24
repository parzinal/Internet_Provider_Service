ALTER TABLE subscribers
    ADD COLUMN subscriber_type ENUM('new_subscriber', 'regular') NOT NULL DEFAULT 'new_subscriber' AFTER status,
    ADD INDEX idx_subscribers_type (subscriber_type);

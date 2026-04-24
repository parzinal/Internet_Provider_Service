ALTER TABLE subscribers
    MODIFY COLUMN status ENUM('active', 'disconnected', 'reactivated', 'terminated') NOT NULL DEFAULT 'active';

ALTER TABLE subscribers
    MODIFY COLUMN status ENUM('active', 'disconnected', 'reactivated', 'reactivation', 'for_reactivation', 'terminated') NOT NULL DEFAULT 'active';

UPDATE subscribers
SET status = 'for_reactivation'
WHERE status IN ('disconnected', 'reactivated', 'reactivation');

UPDATE subscribers
SET status = 'active'
WHERE status NOT IN ('active', 'for_reactivation', 'terminated');

ALTER TABLE subscribers
    MODIFY COLUMN status ENUM('active', 'for_reactivation', 'terminated') NOT NULL DEFAULT 'active';

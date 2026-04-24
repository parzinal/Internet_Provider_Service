CREATE TABLE IF NOT EXISTS plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    monthly_fee DECIMAL(10,2) NOT NULL,
    description VARCHAR(160) NOT NULL DEFAULT '',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_plans_name (name),
    INDEX idx_plans_active_order (is_active, display_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT 'Cable', 250.00, 'Cable service only', 1, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = 'Cable');

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT 'Package 1', 1500.00, 'Internet 50 Mbps with cable', 1, 2, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = 'Package 1');

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT 'Package 2', 2500.00, 'Internet 100 Mbps with cable', 1, 3, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = 'Package 2');

INSERT INTO users (
    full_name,
    email,
    password_hash,
    is_active,
    failed_attempts,
    locked_until,
    created_at,
    updated_at
) VALUES (
    'System Admin',
    'admin@local.test',
    '$argon2id$v=19$m=65536,t=4,p=1$SW1GZ01qTVRUdmh0ZUhMMA$a0bAWh+7n5GlO6tiSfyWZXyDF8USwOPbyr11VH/5Tqo',
    1,
    0,
    NULL,
    NOW(),
    NOW()
)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    updated_at = NOW();

INSERT INTO user_roles (user_id, role_id, created_at)
SELECT u.id, r.id, NOW()
FROM users u
JOIN roles r ON r.name = 'admin'
WHERE u.email = 'admin@local.test'
ON DUPLICATE KEY UPDATE created_at = user_roles.created_at;

INSERT INTO system_settings (setting_key, setting_value, updated_by, created_at, updated_at)
VALUES
    ('billing.default_due_day', '15', NULL, NOW(), NOW()),
    ('billing.default_free_cable_meters', '50', NULL, NOW(), NOW()),
    ('billing.default_extra_meter_rate', '15', NULL, NOW(), NOW()),
    ('billing.default_cable_fee', '150', NULL, NOW(), NOW()),
    ('billing.default_internet_fee', '250', NULL, NOW(), NOW()),
    ('billing.default_reactivation_percentage', '10', NULL, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    setting_value = VALUES(setting_value),
    updated_at = NOW();

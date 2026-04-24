INSERT INTO roles (name, description, created_at, updated_at) VALUES
    ('admin', 'Full system control', NOW(), NOW()),
    ('supervisor', 'Collections validation and auditing', NOW(), NOW()),
    ('front_desk', 'Subscriber inquiry and registration', NOW(), NOW())
ON DUPLICATE KEY UPDATE updated_at = NOW();

INSERT INTO permissions (name, description, created_at, updated_at) VALUES
    ('dashboard.view', 'View dashboard', NOW(), NOW()),
    ('users.manage', 'Manage users and roles', NOW(), NOW()),
    ('subscribers.view', 'View subscribers', NOW(), NOW()),
    ('subscribers.create', 'Create subscribers', NOW(), NOW()),
    ('subscribers.update', 'Update subscribers', NOW(), NOW()),
    ('billing.generate', 'Generate monthly billing', NOW(), NOW()),
    ('billing.view', 'View bills', NOW(), NOW()),
    ('payments.post', 'Post payments', NOW(), NOW()),
    ('payments.audit', 'Audit payments', NOW(), NOW()),
    ('reports.view', 'View and print reports', NOW(), NOW()),
    ('disconnections.run', 'Run disconnection checks', NOW(), NOW()),
    ('reactivations.process', 'Process reactivations', NOW(), NOW())
ON DUPLICATE KEY UPDATE updated_at = NOW();

INSERT INTO role_permissions (role_id, permission_id, created_at)
SELECT r.id, p.id, NOW()
FROM roles r
JOIN permissions p ON 1=1
WHERE r.name = 'admin'
ON DUPLICATE KEY UPDATE created_at = role_permissions.created_at;

INSERT INTO role_permissions (role_id, permission_id, created_at)
SELECT r.id, p.id, NOW()
FROM roles r
JOIN permissions p ON p.name IN (
    'dashboard.view',
    'subscribers.view',
    'billing.view',
    'payments.post',
    'payments.audit',
    'reports.view',
    'reactivations.process'
)
WHERE r.name = 'supervisor'
ON DUPLICATE KEY UPDATE created_at = role_permissions.created_at;

INSERT INTO role_permissions (role_id, permission_id, created_at)
SELECT r.id, p.id, NOW()
FROM roles r
JOIN permissions p ON p.name IN (
    'dashboard.view',
    'subscribers.view',
    'subscribers.create'
)
WHERE r.name = 'front_desk'
ON DUPLICATE KEY UPDATE created_at = role_permissions.created_at;

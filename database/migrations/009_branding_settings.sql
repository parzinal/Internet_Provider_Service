INSERT INTO system_settings (setting_key, setting_value, updated_by, created_at, updated_at)
VALUES
    ('branding.company_name', 'POWER CABLE INTERNET SERVICES', NULL, NOW(), NOW()),
    ('branding.logo_path', '/assets/img/pcis-logo.jpg', NULL, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    setting_value = setting_value,
    updated_by = updated_by,
    updated_at = updated_at;

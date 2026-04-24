-- Align plan packages with current installation/pricing profiles.

UPDATE plans
SET
    name = '100Mbps Package',
    monthly_fee = 2500.00,
    description = 'Internet + Cable TV 100Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 1,
    updated_at = NOW()
WHERE name = 'Package 2'
    AND NOT EXISTS (SELECT 1 FROM (SELECT name FROM plans) AS p WHERE p.name = '100Mbps Package');

UPDATE plans
SET
    monthly_fee = 2500.00,
    description = 'Internet + Cable TV 100Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 1,
    updated_at = NOW()
WHERE name = '100Mbps Package';

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT
    '100Mbps Package',
    2500.00,
    'Internet + Cable TV 100Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    1,
    1,
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = '100Mbps Package');

UPDATE plans
SET
    name = '50Mbps Package',
    monthly_fee = 1500.00,
    description = 'Internet + Cable TV 50Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 2,
    updated_at = NOW()
WHERE name = 'Package 1'
    AND NOT EXISTS (SELECT 1 FROM (SELECT name FROM plans) AS p WHERE p.name = '50Mbps Package');

UPDATE plans
SET
    monthly_fee = 1500.00,
    description = 'Internet + Cable TV 50Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 2,
    updated_at = NOW()
WHERE name = '50Mbps Package';

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT
    '50Mbps Package',
    1500.00,
    'Internet + Cable TV 50Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
    1,
    2,
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = '50Mbps Package');

UPDATE plans
SET
    name = 'Cable TV Only',
    monthly_fee = 250.00,
    description = 'Cable TV only. Install free or 550 regular. Fiber-to-RF converter 100. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 3,
    updated_at = NOW()
WHERE name = 'Cable'
    AND NOT EXISTS (SELECT 1 FROM (SELECT name FROM plans) AS p WHERE p.name = 'Cable TV Only');

UPDATE plans
SET
    monthly_fee = 250.00,
    description = 'Cable TV only. Install free or 550 regular. Fiber-to-RF converter 100. Free accessories. 50m free fiber, 10/m excess.',
    is_active = 1,
    display_order = 3,
    updated_at = NOW()
WHERE name = 'Cable TV Only';

INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at)
SELECT
    'Cable TV Only',
    250.00,
    'Cable TV only. Install free or 550 regular. Fiber-to-RF converter 100. Free accessories. 50m free fiber, 10/m excess.',
    1,
    3,
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM plans WHERE name = 'Cable TV Only');

UPDATE plans
SET is_active = 0, updated_at = NOW()
WHERE name IN ('Package 1', 'Package 2', 'Cable');

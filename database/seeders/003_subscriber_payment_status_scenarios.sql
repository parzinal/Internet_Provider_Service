-- Seed scenario subscribers aligned with billing/payment/reactivation rules.
-- Scenarios:
-- 1) Active and always paying
-- 2) Active with 1 month delayed payment
-- 3) For reactivation with 2 unpaid months
-- 4) Terminated subscriber with settled history

SET character_set_connection = @@character_set_database;
SET collation_connection = @@collation_database;

SET @seed_user_id = (SELECT id FROM users ORDER BY id ASC LIMIT 1);

SET @plan_primary = COALESCE(
    (SELECT name FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1),
    '100Mbps Package'
);
SET @plan_secondary = COALESCE(
    (SELECT name FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1 OFFSET 1),
    @plan_primary
);
SET @plan_tertiary = COALESCE(
    (SELECT name FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1 OFFSET 2),
    @plan_primary
);

SET @fee_primary = COALESCE(
    (SELECT monthly_fee FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1),
    2500.00
);
SET @fee_secondary = COALESCE(
    (SELECT monthly_fee FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1 OFFSET 1),
    @fee_primary
);
SET @fee_tertiary = COALESCE(
    (SELECT monthly_fee FROM plans WHERE is_active = 1 ORDER BY display_order ASC, id ASC LIMIT 1 OFFSET 2),
    @fee_primary
);

SET @m2 = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m');
SET @m1 = DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m');
SET @m0 = DATE_FORMAT(CURDATE(), '%Y-%m');

INSERT INTO subscribers (
    account_number,
    first_name,
    last_name,
    middle_name,
    status,
    subscriber_type,
    plan_name,
    id_type,
    id_photo_path,
    contact_number_enc,
    email_enc,
    address_enc,
    activated_at,
    created_at,
    updated_at
)
SELECT
    'SEED-PAID-001',
    'Always',
    'Paying',
    'A',
    'active',
    'regular',
    @plan_primary,
    'other',
    NULL,
    NULL,
    NULL,
    NULL,
    DATE_SUB(NOW(), INTERVAL 8 MONTH),
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM subscribers WHERE account_number = 'SEED-PAID-001'
);

INSERT INTO subscribers (
    account_number,
    first_name,
    last_name,
    middle_name,
    status,
    subscriber_type,
    plan_name,
    id_type,
    id_photo_path,
    contact_number_enc,
    email_enc,
    address_enc,
    activated_at,
    created_at,
    updated_at
)
SELECT
    'SEED-DELAY-001',
    'Delay',
    'OneMonth',
    'B',
    'active',
    'regular',
    @plan_secondary,
    'other',
    NULL,
    NULL,
    NULL,
    NULL,
    DATE_SUB(NOW(), INTERVAL 6 MONTH),
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM subscribers WHERE account_number = 'SEED-DELAY-001'
);

INSERT INTO subscribers (
    account_number,
    first_name,
    last_name,
    middle_name,
    status,
    subscriber_type,
    plan_name,
    id_type,
    id_photo_path,
    contact_number_enc,
    email_enc,
    address_enc,
    activated_at,
    created_at,
    updated_at
)
SELECT
    'SEED-REACT-001',
    'Needs',
    'Reactivation',
    'C',
    'for_reactivation',
    'regular',
    @plan_primary,
    'other',
    NULL,
    NULL,
    NULL,
    NULL,
    DATE_SUB(NOW(), INTERVAL 10 MONTH),
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM subscribers WHERE account_number = 'SEED-REACT-001'
);

INSERT INTO subscribers (
    account_number,
    first_name,
    last_name,
    middle_name,
    status,
    subscriber_type,
    plan_name,
    id_type,
    id_photo_path,
    contact_number_enc,
    email_enc,
    address_enc,
    activated_at,
    created_at,
    updated_at
)
SELECT
    'SEED-TERM-001',
    'Terminated',
    'Account',
    'D',
    'terminated',
    'regular',
    @plan_tertiary,
    'other',
    NULL,
    NULL,
    NULL,
    NULL,
    DATE_SUB(NOW(), INTERVAL 14 MONTH),
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM subscribers WHERE account_number = 'SEED-TERM-001'
);

INSERT INTO subscriptions (
    subscriber_id,
    cable_fee,
    internet_fee,
    free_cable_meters,
    total_cable_meters,
    extra_meter_rate,
    modem_cost,
    misc_fee,
    due_day_override,
    created_at,
    updated_at
)
SELECT
    s.id,
    0.00,
    @fee_primary,
    50.00,
    50.00,
    10.00,
    0.00,
    0.00,
    15,
    NOW(),
    NOW()
FROM subscribers s
WHERE s.account_number = 'SEED-PAID-001'
  AND NOT EXISTS (
      SELECT 1 FROM subscriptions sub WHERE sub.subscriber_id = s.id
  );

INSERT INTO subscriptions (
    subscriber_id,
    cable_fee,
    internet_fee,
    free_cable_meters,
    total_cable_meters,
    extra_meter_rate,
    modem_cost,
    misc_fee,
    due_day_override,
    created_at,
    updated_at
)
SELECT
    s.id,
    0.00,
    @fee_secondary,
    50.00,
    50.00,
    10.00,
    0.00,
    0.00,
    12,
    NOW(),
    NOW()
FROM subscribers s
WHERE s.account_number = 'SEED-DELAY-001'
  AND NOT EXISTS (
      SELECT 1 FROM subscriptions sub WHERE sub.subscriber_id = s.id
  );

INSERT INTO subscriptions (
    subscriber_id,
    cable_fee,
    internet_fee,
    free_cable_meters,
    total_cable_meters,
    extra_meter_rate,
    modem_cost,
    misc_fee,
    due_day_override,
    created_at,
    updated_at
)
SELECT
    s.id,
    0.00,
    @fee_primary,
    50.00,
    50.00,
    10.00,
    0.00,
    0.00,
    10,
    NOW(),
    NOW()
FROM subscribers s
WHERE s.account_number = 'SEED-REACT-001'
  AND NOT EXISTS (
      SELECT 1 FROM subscriptions sub WHERE sub.subscriber_id = s.id
  );

INSERT INTO subscriptions (
    subscriber_id,
    cable_fee,
    internet_fee,
    free_cable_meters,
    total_cable_meters,
    extra_meter_rate,
    modem_cost,
    misc_fee,
    due_day_override,
    created_at,
    updated_at
)
SELECT
    s.id,
    0.00,
    @fee_tertiary,
    50.00,
    50.00,
    10.00,
    0.00,
    0.00,
    8,
    NOW(),
    NOW()
FROM subscribers s
WHERE s.account_number = 'SEED-TERM-001'
  AND NOT EXISTS (
      SELECT 1 FROM subscriptions sub WHERE sub.subscriber_id = s.id
  );

-- Active and always paying: 3 paid months
INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m2,
    STR_TO_DATE(CONCAT(@m2, '-15'), '%Y-%m-%d'),
    'paid',
    @fee_primary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-PAID-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m2 COLLATE utf8mb4_bin)
  );

INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m1,
    STR_TO_DATE(CONCAT(@m1, '-15'), '%Y-%m-%d'),
    'paid',
    @fee_primary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m1, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m1, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-PAID-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m1 COLLATE utf8mb4_bin)
  );

INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m0,
    STR_TO_DATE(CONCAT(@m0, '-15'), '%Y-%m-%d'),
    'paid',
    @fee_primary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m0, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m0, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m0, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 10 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m0, '-15 08:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-PAID-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m0 COLLATE utf8mb4_bin)
  );

-- Active but delayed by one month: only one open bill
INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m2,
    STR_TO_DATE(CONCAT(@m2, '-12'), '%Y-%m-%d'),
    'paid',
    @fee_secondary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 2 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 2 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-DELAY-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m2 COLLATE utf8mb4_bin)
  );

INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m1,
    STR_TO_DATE(CONCAT(@m1, '-12'), '%Y-%m-%d'),
    'unpaid',
    @fee_secondary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    NULL,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-12 09:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-DELAY-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m1 COLLATE utf8mb4_bin)
  );

-- For reactivation: 2 unpaid months
INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m2,
    STR_TO_DATE(CONCAT(@m2, '-10'), '%Y-%m-%d'),
    'unpaid',
    @fee_primary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    NULL,
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-REACT-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m2 COLLATE utf8mb4_bin)
  );

INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m1,
    STR_TO_DATE(CONCAT(@m1, '-10'), '%Y-%m-%d'),
    'unpaid',
    @fee_primary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    NULL,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-10 10:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 8 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-REACT-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m1 COLLATE utf8mb4_bin)
  );

-- Terminated subscriber with settled bills
INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m2,
    STR_TO_DATE(CONCAT(@m2, '-08'), '%Y-%m-%d'),
    'paid',
    @fee_tertiary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 6 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m2, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 6 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m2, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-TERM-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m2 COLLATE utf8mb4_bin)
  );

INSERT INTO bills (
    subscriber_id,
    billing_month,
    due_date,
    status,
    total_amount,
    penalty_amount,
    generated_at,
    paid_at,
    created_at,
    updated_at
)
SELECT
    s.id,
    @m1,
    STR_TO_DATE(CONCAT(@m1, '-08'), '%Y-%m-%d'),
    'paid',
    @fee_tertiary,
    0.00,
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 6 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m1, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY),
    DATE_SUB(STR_TO_DATE(CONCAT(@m1, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 6 DAY),
    DATE_ADD(STR_TO_DATE(CONCAT(@m1, '-08 11:00:00'), '%Y-%m-%d %H:%i:%s'), INTERVAL 1 DAY)
FROM subscribers s
WHERE s.account_number = 'SEED-TERM-001'
  AND NOT EXISTS (
    SELECT 1 FROM bills b WHERE b.subscriber_id = s.id AND b.billing_month = (@m1 COLLATE utf8mb4_bin)
  );

INSERT INTO bill_items (
    bill_id,
    item_type,
    description,
    quantity,
    unit_price,
    line_total,
    metadata_json,
    created_at
)
SELECT
    b.id,
    'service_package',
    'Monthly Package Fee',
    1.00,
    b.total_amount,
    b.total_amount,
    '{}',
    b.created_at
FROM bills b
INNER JOIN subscribers s ON s.id = b.subscriber_id
WHERE s.account_number IN ('SEED-PAID-001', 'SEED-DELAY-001', 'SEED-REACT-001', 'SEED-TERM-001')
  AND NOT EXISTS (
      SELECT 1 FROM bill_items bi WHERE bi.bill_id = b.id
  );

INSERT INTO payments (
    bill_id,
    subscriber_id,
    amount_paid,
    paid_at,
    or_number,
    received_by,
    status,
    notes,
    created_at
)
SELECT
    b.id,
    b.subscriber_id,
    ROUND(b.total_amount + b.penalty_amount, 2),
    COALESCE(b.paid_at, DATE_ADD(b.generated_at, INTERVAL 1 DAY), NOW()),
    CONCAT('SD-', REPLACE(s.account_number, '-', ''), '-', REPLACE(b.billing_month, '-', '')),
    @seed_user_id,
    'posted',
    'Seeded payment history',
    COALESCE(b.paid_at, DATE_ADD(b.generated_at, INTERVAL 1 DAY), NOW())
FROM bills b
INNER JOIN subscribers s ON s.id = b.subscriber_id
WHERE s.account_number IN ('SEED-PAID-001', 'SEED-DELAY-001', 'SEED-TERM-001')
  AND b.status = 'paid'
  AND @seed_user_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM payments p WHERE p.bill_id = b.id AND p.status = 'posted'
  );

INSERT INTO disconnection_events (
    subscriber_id,
    triggered_by,
    bill_count_overdue,
    disconnected_at,
    reactivation_fee_rate,
    reactivation_fee_amount,
    reactivated_at,
    reactivated_by,
    notes,
    created_at
)
SELECT
    s.id,
    @seed_user_id,
    2,
    DATE_SUB(NOW(), INTERVAL 7 DAY),
    NULL,
    NULL,
    NULL,
    NULL,
    'Seeded scenario: marked for reactivation due to 2 unpaid months.',
    NOW()
FROM subscribers s
WHERE s.account_number = 'SEED-REACT-001'
  AND NOT EXISTS (
      SELECT 1
      FROM disconnection_events d
      WHERE d.subscriber_id = s.id
        AND d.notes = 'Seeded scenario: marked for reactivation due to 2 unpaid months.'
  );

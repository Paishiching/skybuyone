-- Demo EMI and warranty data for every active product.
-- Safe to run more than once: existing warranty values and EMI plans are kept.
-- Run this after importing the database and using the products table.

SET @has_warranty_column := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'warranty'
);
SET @add_warranty_sql := IF(
    @has_warranty_column = 0,
    'ALTER TABLE products ADD COLUMN warranty VARCHAR(190) NULL',
    'SELECT 1'
);
PREPARE add_warranty_column FROM @add_warranty_sql;
EXECUTE add_warranty_column;
DEALLOCATE PREPARE add_warranty_column;

CREATE TABLE IF NOT EXISTS product_emi_plans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    bank_name VARCHAR(150) NOT NULL,
    tenure_months SMALLINT UNSIGNED NOT NULL,
    fee_percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    INDEX product_emi_plans_product_active_sort_idx (product_id, is_active, sort_order),
    CONSTRAINT product_emi_plans_product_id_foreign
        FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
);

UPDATE products
SET warranty = '1 Year', updated_at = CURRENT_TIMESTAMP
WHERE deleted_at IS NULL
  AND (warranty IS NULL OR TRIM(warranty) = '');

-- Add sample plans only when a product has no EMI plans yet.
INSERT INTO product_emi_plans
    (product_id, bank_name, tenure_months, fee_percentage, is_active, sort_order, created_at, updated_at)
SELECT
    p.id,
    demo.bank_name,
    demo.tenure_months,
    demo.fee_percentage,
    1,
    demo.sort_order,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
FROM products AS p
CROSS JOIN (
    SELECT 'AB Bank Limited' AS bank_name, 3 AS tenure_months, 3.09 AS fee_percentage, 1 AS sort_order
    UNION ALL SELECT 'AB Bank Limited', 6, 4.71, 2
    UNION ALL SELECT 'AB Bank Limited', 9, 6.95, 3
    UNION ALL SELECT 'AB Bank Limited', 12, 9.29, 4
    UNION ALL SELECT 'AB Bank Limited', 18, 12.99, 5
    UNION ALL SELECT 'AB Bank Limited', 24, 18.34, 6
    UNION ALL SELECT 'Bank Asia Limited', 3, 3.09, 7
    UNION ALL SELECT 'Bank Asia Limited', 6, 4.71, 8
    UNION ALL SELECT 'Bank Asia Limited', 9, 6.95, 9
    UNION ALL SELECT 'Bank Asia Limited', 12, 9.29, 10
    UNION ALL SELECT 'Bank Asia Limited', 18, 12.99, 11
    UNION ALL SELECT 'Bank Asia Limited', 24, 18.34, 12
    UNION ALL SELECT 'City Bank Limited', 3, 3.09, 13
    UNION ALL SELECT 'City Bank Limited', 6, 4.71, 14
    UNION ALL SELECT 'City Bank Limited', 9, 6.95, 15
    UNION ALL SELECT 'City Bank Limited', 12, 9.29, 16
    UNION ALL SELECT 'City Bank Limited', 18, 12.99, 17
    UNION ALL SELECT 'City Bank Limited', 24, 18.34, 18
) AS demo
WHERE p.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1
      FROM product_emi_plans AS existing
      WHERE existing.product_id = p.id
  );

-- Give the AC sample a known capacity so the room estimate can be compared with the item being ordered.
INSERT INTO product_specifications
    (product_id, name, value, sort_order, created_at, updated_at)
SELECT
    p.id,
    'AC Capacity',
    '1.5 Ton',
    COALESCE((SELECT MAX(existing.sort_order) + 1 FROM product_specifications AS existing WHERE existing.product_id = p.id), 1),
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
FROM products AS p
WHERE p.slug = 'air-conditioner-sample-5'
  AND NOT EXISTS (
      SELECT 1
      FROM product_specifications AS existing
      WHERE existing.product_id = p.id
        AND existing.name = 'AC Capacity'
  );

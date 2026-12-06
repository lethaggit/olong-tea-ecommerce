-- Run as OLONG_APP to check the five project tables and show evidence for the report.
WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK
SET LINESIZE 160
SET PAGESIZE 50
COLUMN table_name FORMAT A24
COLUMN tablespace_name FORMAT A16
COLUMN constraint_name FORMAT A30

SELECT SYS_CONTEXT('USERENV', 'SESSION_USER') AS schema_user,
       SYS_CONTEXT('USERENV', 'CON_NAME') AS pdb
FROM dual;

SELECT table_name, tablespace_name
FROM user_tables
WHERE table_name IN ('PRODUCT_CATEGORIES', 'PRODUCTS', 'CUSTOMERS', 'ORDERS', 'ORDER_ITEMS')
ORDER BY table_name;

SELECT table_name, constraint_name, constraint_type, status
FROM user_constraints
WHERE table_name IN ('PRODUCT_CATEGORIES', 'PRODUCTS', 'CUSTOMERS', 'ORDERS', 'ORDER_ITEMS')
  AND generated = 'USER NAME'
ORDER BY table_name, constraint_type, constraint_name;

SELECT 'PRODUCT_CATEGORIES' AS table_name, COUNT(*) AS record_count FROM product_categories
UNION ALL SELECT 'PRODUCTS', COUNT(*) FROM products
UNION ALL SELECT 'CUSTOMERS', COUNT(*) FROM customers
UNION ALL SELECT 'ORDERS', COUNT(*) FROM orders
UNION ALL SELECT 'ORDER_ITEMS', COUNT(*) FROM order_items;

DECLARE
    table_count NUMBER;
    min_rows NUMBER;
    key_count NUMBER;
    empty_orders NUMBER;
BEGIN
    SELECT COUNT(*) INTO table_count
    FROM user_tables
    WHERE table_name IN ('PRODUCT_CATEGORIES', 'PRODUCTS', 'CUSTOMERS', 'ORDERS', 'ORDER_ITEMS')
      AND tablespace_name = 'OLONG_DATA';

    SELECT MIN(record_count) INTO min_rows
    FROM (
        SELECT COUNT(*) AS record_count FROM product_categories
        UNION ALL SELECT COUNT(*) FROM products
        UNION ALL SELECT COUNT(*) FROM customers
        UNION ALL SELECT COUNT(*) FROM orders
        UNION ALL SELECT COUNT(*) FROM order_items
    );

    SELECT COUNT(*) INTO key_count
    FROM user_constraints
    WHERE table_name IN ('PRODUCT_CATEGORIES', 'PRODUCTS', 'CUSTOMERS', 'ORDERS', 'ORDER_ITEMS')
      AND constraint_type IN ('P', 'R') AND status = 'ENABLED' AND validated = 'VALIDATED';

    SELECT COUNT(*) INTO empty_orders
    FROM orders o
    WHERE NOT EXISTS (SELECT 1 FROM order_items i WHERE i.order_id = o.id);

    IF SYS_CONTEXT('USERENV', 'SESSION_USER') <> 'OLONG_APP'
       OR table_count <> 5 OR min_rows < 5 OR key_count <> 9 OR empty_orders > 0 THEN
        RAISE_APPLICATION_ERROR(-20006, 'Schema verification failed. Check owner, tablespace, keys and sample counts.');
    END IF;
END;
/

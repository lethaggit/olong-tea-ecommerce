-- SQL Developer: connect as OLONG_APP to 127.0.0.1:1522/FREEPDB1 and press F5.
-- Change this order code to check another order placed from the website.
DEFINE web_order_code = 'OL-01M7WQK124YHXRT6QMZ4C6DYQE'
WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK
SET VERIFY OFF
SET LINESIZE 170
SET PAGESIZE 80
SET TAB OFF
SET SERVEROUTPUT ON
COLUMN schema_user FORMAT A14
COLUMN pdb FORMAT A14
COLUMN order_code FORMAT A30
COLUMN recipient_name FORMAT A28
COLUMN recipient_phone FORMAT A14
COLUMN status FORMAT A12
COLUMN ordered_vn FORMAT A19
COLUMN product_name FORMAT A30
COLUMN sku FORMAT A16

SELECT USER AS schema_user, SYS_CONTEXT('USERENV','CON_NAME') AS pdb FROM dual;

PROMPT === Order header committed by Laravel ===
SELECT id, order_code, recipient_name, recipient_phone, status,
       TO_CHAR(FROM_TZ(ordered_at, 'UTC') AT TIME ZONE 'Asia/Ho_Chi_Minh', 'DD/MM/YYYY HH24:MI:SS') AS ordered_vn
FROM orders WHERE order_code = '&web_order_code';

PROMPT === Order items and prices saved at checkout ===
SELECT i.product_name, i.quantity, i.unit_price, i.quantity * i.unit_price AS line_total
FROM order_items i JOIN orders o ON o.id = i.order_id
WHERE o.order_code = '&web_order_code'
ORDER BY i.id;

PROMPT === Number of rows, quantity and order total ===
SELECT COUNT(*) AS item_rows, SUM(i.quantity) AS total_quantity,
       SUM(i.quantity * i.unit_price) AS order_total
FROM order_items i JOIN orders o ON o.id = i.order_id
WHERE o.order_code = '&web_order_code';

PROMPT === Current inventory after the order ===
SELECT p.sku, p.stock_quantity
FROM products p JOIN order_items i ON i.product_id = p.id
JOIN orders o ON o.id = i.order_id
WHERE o.order_code = '&web_order_code'
ORDER BY p.id;

DECLARE
    header_count NUMBER;
    item_count NUMBER;
BEGIN
    SELECT COUNT(*) INTO header_count FROM orders WHERE order_code = '&web_order_code';
    SELECT COUNT(*) INTO item_count FROM order_items i JOIN orders o ON o.id = i.order_id
    WHERE o.order_code = '&web_order_code';
    IF header_count <> 1 OR item_count < 1 THEN
        RAISE_APPLICATION_ERROR(-20200, 'The committed web order or its items are missing.');
    END IF;
    DBMS_OUTPUT.PUT_LINE('PASS: one committed order header and its items are present in Oracle.');
END;
/
UNDEFINE web_order_code

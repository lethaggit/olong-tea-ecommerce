@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
SET SERVEROUTPUT ON
SELECT owner, table_name, tablespace_name FROM dba_tables
WHERE owner IN ('OLONG_APP', 'OLONG_COPY') ORDER BY table_name, owner;
DECLARE
    source_count NUMBER;
    target_count NUMBER;
    differences NUMBER;
    invalid_objects NUMBER;
    bad_constraints NUMBER;
    TYPE table_names IS TABLE OF VARCHAR2(30);
    tables_to_check table_names := table_names('PRODUCT_CATEGORIES','PRODUCTS','CUSTOMERS','ORDERS','ORDER_ITEMS');
BEGIN
    FOR i IN 1 .. tables_to_check.COUNT LOOP
        EXECUTE IMMEDIATE 'SELECT COUNT(*) FROM olong_app.' || tables_to_check(i) INTO source_count;
        EXECUTE IMMEDIATE 'SELECT COUNT(*) FROM olong_copy.' || tables_to_check(i) INTO target_count;
        -- Compare CLOB by its content rather than using MINUS directly on CLOB.
        IF tables_to_check(i) = 'PRODUCTS' THEN
            SELECT COUNT(*) INTO differences
            FROM olong_app.products a FULL OUTER JOIN olong_copy.products b ON b.id = a.id
            WHERE a.id IS NULL OR b.id IS NULL
               OR a.category_id <> b.category_id OR a.sku <> b.sku OR a.name <> b.name
               OR a.slug <> b.slug OR DBMS_LOB.COMPARE(a.description,b.description) <> 0
               OR DECODE(a.image_path,b.image_path,0,1) <> 0 OR a.weight_grams <> b.weight_grams
               OR a.price <> b.price OR a.stock_quantity <> b.stock_quantity OR a.is_active <> b.is_active;
        ELSE
            EXECUTE IMMEDIATE 'SELECT COUNT(*) FROM ('
                || 'SELECT * FROM olong_app.' || tables_to_check(i)
                || ' MINUS SELECT * FROM olong_copy.' || tables_to_check(i) || ')'
                INTO differences;
        END IF;
        IF source_count <> target_count OR differences <> 0 THEN
            RAISE_APPLICATION_ERROR(-20110, 'Import mismatch in ' || tables_to_check(i));
        END IF;
        DBMS_OUTPUT.PUT_LINE(tables_to_check(i) || ': source=' || source_count
            || ', imported=' || target_count || ', differences=' || differences);
    END LOOP;
    SELECT COUNT(*) INTO invalid_objects FROM dba_objects
    WHERE owner = 'OLONG_COPY' AND status <> 'VALID';
    SELECT COUNT(*) INTO bad_constraints FROM dba_constraints
    WHERE owner = 'OLONG_COPY' AND (status <> 'ENABLED' OR validated <> 'VALIDATED');
    IF invalid_objects <> 0 OR bad_constraints <> 0 THEN
        RAISE_APPLICATION_ERROR(-20111, 'Imported objects or constraints are invalid.');
    END IF;
    DBMS_OUTPUT.PUT_LINE('PASS: schema data, objects and constraints verified.');
END;
/
-- Pump account is only used during the demonstration.
ALTER USER olong_pump ACCOUNT LOCK;
SET ECHO OFF

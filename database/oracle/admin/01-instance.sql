@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
SELECT instance_name, status, logins FROM v$instance;
SELECT name, open_mode, log_mode FROM v$database;

SHUTDOWN IMMEDIATE;
STARTUP NOMOUNT;
SELECT instance_name, status FROM v$instance;
ALTER DATABASE MOUNT;
SELECT name, open_mode FROM v$database;
ALTER DATABASE OPEN READ ONLY;
DECLARE
    pdb_mode VARCHAR2(20);
BEGIN
    SELECT open_mode INTO pdb_mode FROM v$pdbs WHERE name = 'FREEPDB1';
    IF pdb_mode <> 'MOUNTED' AND pdb_mode <> 'READ ONLY' THEN
        EXECUTE IMMEDIATE 'ALTER PLUGGABLE DATABASE FREEPDB1 CLOSE IMMEDIATE';
    END IF;
    IF pdb_mode <> 'READ ONLY' THEN
        EXECUTE IMMEDIATE 'ALTER PLUGGABLE DATABASE FREEPDB1 OPEN READ ONLY';
    END IF;
END;
/
SET SERVEROUTPUT ON
SELECT name, open_mode FROM v$database;
ALTER SESSION SET CONTAINER = FREEPDB1;
SET SERVEROUTPUT ON
SELECT name, open_mode FROM v$pdbs;
SELECT COUNT(*) AS products_read_in_read_only FROM olong_app.products;
BEGIN
    EXECUTE IMMEDIATE 'UPDATE olong_app.products SET price = price WHERE id = 1';
    RAISE_APPLICATION_ERROR(-20101, 'Expected READ ONLY to reject the update.');
EXCEPTION
    WHEN OTHERS THEN
        IF SQLCODE <> -16000 THEN RAISE; END IF;
        DBMS_OUTPUT.PUT_LINE('EXPECTED ORA-16000: write blocked in READ ONLY mode.');
END;
/
ALTER SESSION SET CONTAINER = CDB$ROOT;
SHUTDOWN IMMEDIATE;
STARTUP RESTRICT;
SELECT instance_name, status, logins FROM v$instance;
ALTER SYSTEM DISABLE RESTRICTED SESSION;
DECLARE
    pdb_mode VARCHAR2(20);
BEGIN
    SELECT open_mode INTO pdb_mode FROM v$pdbs WHERE name = 'FREEPDB1';
    IF pdb_mode = 'MOUNTED' THEN
        EXECUTE IMMEDIATE 'ALTER PLUGGABLE DATABASE FREEPDB1 OPEN';
    END IF;
END;
/
ALTER PLUGGABLE DATABASE FREEPDB1 SAVE STATE;
SELECT instance_name, status, logins FROM v$instance;
SELECT name, open_mode FROM v$database;
SELECT name, open_mode, restricted FROM v$pdbs;
SET ECHO OFF

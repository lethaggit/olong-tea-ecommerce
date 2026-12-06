@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
SHUTDOWN IMMEDIATE;
STARTUP MOUNT;
ALTER DATABASE ARCHIVELOG;
ALTER DATABASE OPEN;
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
SELECT name, log_mode, open_mode FROM v$database;
ALTER SESSION SET CONTAINER = FREEPDB1;
CREATE TABLESPACE olong_recovery
DATAFILE '/opt/oracle/oradata/olong_recovery01.dbf' SIZE 16M
AUTOEXTEND ON NEXT 8M MAXSIZE 128M;
ALTER USER olong_app QUOTA 64M ON olong_recovery;
CREATE TABLE olong_app.recovery_probe (
    id NUMBER PRIMARY KEY,
    note VARCHAR2(80 CHAR) NOT NULL
) TABLESPACE olong_recovery;
INSERT INTO olong_app.recovery_probe VALUES (1, 'Row committed BEFORE RMAN backup');
COMMIT;
COLUMN file_name FORMAT A65
SELECT file_id, tablespace_name, file_name FROM dba_data_files
WHERE tablespace_name = 'OLONG_RECOVERY';
SET ECHO OFF

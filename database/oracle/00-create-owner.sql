-- Run in the target PDB as SYSTEM or SYSDBA, in SQL*Plus or SQL Developer (F5).
WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK
SET ECHO OFF
SET VERIFY OFF
ACCEPT olong_schema_password CHAR PROMPT 'New OLONG_APP password (12–30 letters, digits or underscores): ' HIDE

DECLARE
    owner_password VARCHAR2(128) := q'~&olong_schema_password~';
    file_destination VARCHAR2(4000);
    system_file VARCHAR2(4000);
    datafile_clause VARCHAR2(4100);
    existing_objects NUMBER;
BEGIN
    IF SYS_CONTEXT('USERENV', 'CON_NAME') IN ('CDB$ROOT', 'PDB$SEED') THEN
        RAISE_APPLICATION_ERROR(-20001, 'Connect to a writable PDB before creating OLONG_APP.');
    END IF;

    IF owner_password IS NULL OR NOT REGEXP_LIKE(owner_password, '^[A-Za-z][A-Za-z0-9_]{11,29}$', 'c') THEN
        RAISE_APPLICATION_ERROR(-20002, 'Use 12 to 30 letters, digits or underscores, starting with a letter.');
    END IF;

    SELECT COUNT(*) INTO existing_objects
    FROM (
        SELECT username FROM dba_users WHERE username = 'OLONG_APP'
        UNION ALL
        SELECT tablespace_name FROM dba_tablespaces WHERE tablespace_name = 'OLONG_DATA'
    );
    IF existing_objects > 0 THEN
        RAISE_APPLICATION_ERROR(-20003, 'OLONG_APP or OLONG_DATA already exists. This script provisions a fresh schema.');
    END IF;

    SELECT value INTO file_destination FROM v$parameter WHERE name = 'db_create_file_dest';
    IF file_destination IS NOT NULL THEN
        datafile_clause := '';
    ELSE
        SELECT file_name INTO system_file
        FROM dba_data_files
        WHERE tablespace_name = 'SYSTEM' AND ROWNUM = 1;

        IF SUBSTR(system_file, 1, 1) = '+' THEN
            RAISE_APPLICATION_ERROR(-20004, 'Set DB_CREATE_FILE_DEST in the PDB for Oracle ASM.');
        END IF;

        datafile_clause := DBMS_ASSERT.ENQUOTE_LITERAL(
            SUBSTR(system_file, 1, GREATEST(INSTR(system_file, '/', -1), INSTR(system_file, CHR(92), -1)))
            || 'olong_data01.dbf'
        );
    END IF;

    EXECUTE IMMEDIATE 'CREATE TABLESPACE OLONG_DATA DATAFILE ' || datafile_clause
        || ' SIZE 64M AUTOEXTEND ON NEXT 16M MAXSIZE 512M';
    EXECUTE IMMEDIATE 'CREATE USER OLONG_APP IDENTIFIED BY '
        || DBMS_ASSERT.ENQUOTE_NAME(owner_password, FALSE)
        || ' DEFAULT TABLESPACE OLONG_DATA TEMPORARY TABLESPACE TEMP QUOTA 256M ON OLONG_DATA';
    EXECUTE IMMEDIATE 'GRANT CREATE SESSION, CREATE TABLE, CREATE SEQUENCE, CREATE TRIGGER TO OLONG_APP';
END;
/

UNDEFINE olong_schema_password
SELECT username, default_tablespace FROM dba_users WHERE username = 'OLONG_APP';
SELECT tablespace_name, file_name, autoextensible FROM dba_data_files WHERE tablespace_name = 'OLONG_DATA';

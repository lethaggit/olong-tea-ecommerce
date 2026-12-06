@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
ALTER DATABASE RENAME FILE '/opt/oracle/oradata/olong_demo01.dbf'
TO '/opt/oracle/oradata/olong-lab-moved/olong_demo01.dbf';
ALTER TABLESPACE olong_demo ONLINE;
COLUMN file_name FORMAT A78
SELECT tablespace_name, file_name, bytes / 1024 / 1024 AS mb, autoextensible
FROM dba_data_files WHERE tablespace_name = 'OLONG_DEMO';
SELECT tablespace_name, status, contents
FROM dba_tablespaces WHERE tablespace_name LIKE 'OLONG%';
DROP TABLESPACE olong_demo INCLUDING CONTENTS AND DATAFILES;
SELECT COUNT(*) AS dropped_tablespace_remaining
FROM dba_tablespaces WHERE tablespace_name = 'OLONG_DEMO';
SET ECHO OFF

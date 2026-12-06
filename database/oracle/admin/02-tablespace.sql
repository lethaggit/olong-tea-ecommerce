@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;

CREATE TABLESPACE olong_demo
DATAFILE '/opt/oracle/oradata/olong_demo01.dbf' SIZE 16M
AUTOEXTEND ON NEXT 8M MAXSIZE 128M;
ALTER DATABASE DATAFILE '/opt/oracle/oradata/olong_demo01.dbf' RESIZE 24M;
ALTER DATABASE DATAFILE '/opt/oracle/oradata/olong_demo01.dbf' AUTOEXTEND OFF;
SELECT tablespace_name, bytes / 1024 / 1024 AS mb, autoextensible
FROM dba_data_files WHERE tablespace_name = 'OLONG_DEMO';

ALTER DATABASE DATAFILE '/opt/oracle/oradata/olong_demo01.dbf'
AUTOEXTEND ON NEXT 8M MAXSIZE 128M;
-- Oracle Free supports relocating a datafile while its tablespace is offline.
ALTER TABLESPACE olong_demo OFFLINE NORMAL;
SELECT tablespace_name, status FROM dba_tablespaces WHERE tablespace_name = 'OLONG_DEMO';
-- The runner now moves the file at the operating system level, then runs 02b.
SET ECHO OFF

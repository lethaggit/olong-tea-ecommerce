@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
CREATE ROLE olong_read_role;
GRANT SELECT ON olong_app.products TO olong_read_role;
GRANT SELECT ON olong_app.product_categories TO olong_read_role;
CREATE USER olong_viewer NO AUTHENTICATION
DEFAULT TABLESPACE olong_data TEMPORARY TABLESPACE temp;
GRANT CREATE SESSION TO olong_viewer;
GRANT olong_read_role TO olong_viewer;
ALTER USER olong_viewer ACCOUNT LOCK;
SELECT username, account_status FROM dba_users WHERE username = 'OLONG_VIEWER';
ALTER USER olong_viewer ACCOUNT UNLOCK;
SELECT grantee, granted_role, default_role FROM dba_role_privs WHERE grantee = 'OLONG_VIEWER';
SELECT role, owner, table_name, privilege FROM role_tab_privs WHERE role = 'OLONG_READ_ROLE';
SET ECHO OFF

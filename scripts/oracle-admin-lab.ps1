param(
    [ValidateSet('All', 'Prepare', 'Instance', 'Tablespace', 'Security', 'Recovery', 'DataPump')]
    [string]$Step = 'All'
)

$ErrorActionPreference = 'Stop'
$container = 'olong-oracle-lab'
$projectRoot = Split-Path $PSScriptRoot -Parent
$evidenceDir = Join-Path $projectRoot 'docs/oracle/evidence'
New-Item -ItemType Directory -Force -Path $evidenceDir | Out-Null
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$secrets = [System.Collections.Generic.List[string]]::new()

function New-LabPassword {
    $value = 'Ol9_' + [guid]::NewGuid().ToString('N').Substring(0,24)
    $secrets.Add($value)
    return $value
}

function Save-Evidence([string]$Name, $Lines) {
    $text = ($Lines | ForEach-Object { "$_" }) -join "`n"
    foreach ($secret in $secrets) {
        $text = $text.Replace($secret, '[REDACTED]')
    }
    $record = "Captured $([DateTimeOffset]::Now.ToString('o')) from container $container`n`n$text`n"
    [System.IO.File]::WriteAllText((Join-Path $evidenceDir "$Name.txt"), $record, [System.Text.UTF8Encoding]::new($false))
    Write-Output $text
}

function Invoke-LabSql([string]$Name, [string]$Sql) {
    $inputSql = @(
        'SET ECHO OFF'
        'SET VERIFY OFF'
        'WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK'
        'WHENEVER OSERROR EXIT FAILURE ROLLBACK'
        $Sql
        'EXIT SUCCESS'
    ) -join "`n"
    $lines = $inputSql | docker exec -i -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 $container sqlplus -s -L / as sysdba 2>&1
    $status = $LASTEXITCODE
    Save-Evidence $Name $lines
    if ($status -ne 0 -or ($lines -join "`n") -match '(?m)^(ORA-|SP2-)') {
        throw "SQL failed in $Name. See its evidence log."
    }
}

function Invoke-LabRman([string]$Name, [string]$Script) {
    $lines = docker exec -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 $container rman target / cmdfile="/tmp/olong-course/admin/$Script" 2>&1
    $status = $LASTEXITCODE
    Save-Evidence $Name $lines
    if ($status -ne 0 -or ($lines -join "`n") -match 'RMAN-00569|RMAN-03002') {
        throw "RMAN failed in $Name. See its evidence log."
    }
}

function Invoke-Viewer([string]$Name, [string]$Password, [string]$Sql, [string]$ExpectedError = '') {
    $inputSql = @(
        'SET ECHO OFF'
        'SET VERIFY OFF'
        'WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK'
        "CONNECT OLONG_VIEWER/`"$Password`"@//127.0.0.1:1521/FREEPDB1"
        'SET LINESIZE 140'
        'SET PAGESIZE 80'
        'SET TAB OFF'
        'SET SERVEROUTPUT ON'
        'COLUMN connected_user FORMAT A20'
        'COLUMN role FORMAT A24'
        $Sql
        'EXIT SUCCESS'
    ) -join "`n"
    $lines = $inputSql | docker exec -i -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 $container sqlplus -s -L /nolog 2>&1
    $status = $LASTEXITCODE
    Save-Evidence $Name $lines
    if ($ExpectedError) {
        if (($lines -join "`n") -notmatch $ExpectedError) {
            throw "Expected $ExpectedError in $Name."
        }
    } elseif ($status -ne 0 -or ($lines -join "`n") -match '(?m)^(ORA-|SP2-)') {
        throw "Viewer verification failed in $Name."
    }
}

if ($Step -in @('All','Prepare')) {
    $existing = docker ps -a --filter "name=^/$container$" --format '{{.Names}}'
    if (-not $existing) {
        $env:ORACLE_PWD = New-LabPassword
        try {
            docker run -d --name $container --publish 127.0.0.1:1523:1521 --volume olong-oracle-lab-data:/opt/oracle/oradata --shm-size 1g --env ORACLE_PWD --env INIT_SGA_SIZE=768 --env INIT_PGA_SIZE=256 container-registry.oracle.com/database/free:latest
            if ($LASTEXITCODE -ne 0) { throw 'Could not create the lab container.' }
        } finally { Remove-Item Env:ORACLE_PWD -ErrorAction SilentlyContinue }
    } else {
        docker start $container | Out-Null
        if ($LASTEXITCODE -ne 0) { throw 'Could not start the lab container.' }
    }
    $deadline = [DateTime]::UtcNow.AddMinutes(8)
    do {
        $health = docker inspect --format '{{.State.Health.Status}}' $container
        if ($health -eq 'healthy') { break }
        if ([DateTime]::UtcNow -gt $deadline) { throw 'Oracle lab startup timed out. Check docker logs.' }
        Start-Sleep -Seconds 5
    } while ($true)
}

# Check the exact container and its independent data volume before executing lab SQL.
$inspection = docker inspect $container | ConvertFrom-Json
if ($LASTEXITCODE -ne 0) { throw 'Run the Prepare step to create the lab first.' }
if ($inspection.Name -ne '/olong-oracle-lab' -or
    -not ($inspection.Mounts | Where-Object { $_.Name -eq 'olong-oracle-lab-data' -and $_.Destination -eq '/opt/oracle/oradata' })) {
    throw 'The isolated lab container and data volume do not match.'
}
docker exec $container mkdir -p /tmp/olong-course /opt/oracle/oradata/olong-lab-moved /opt/oracle/oradata/olong-lab-backup /opt/oracle/oradata/olong-lab-pump
if ($LASTEXITCODE -ne 0) { throw 'Could not create lab directories.' }
docker cp (Join-Path $projectRoot 'database/oracle/.') "${container}:/tmp/olong-course"
if ($LASTEXITCODE -ne 0) { throw 'Could not copy lab scripts.' }

if ($Step -in @('All','Prepare')) {
    $schemaPassword = New-LabPassword
    $ownerSql = (Get-Content -Raw -LiteralPath (Join-Path $projectRoot 'database/oracle/00-create-owner.sql')) -replace '(?m)^ACCEPT olong_schema_password[^\r\n]*', "DEFINE olong_schema_password = $schemaPassword"
    Invoke-LabSql 'phase-04-00-prepare' @"
CREATE TABLE sys.olong_lab_marker (purpose VARCHAR2(30) PRIMARY KEY);
INSERT INTO sys.olong_lab_marker VALUES ('OLONG_COURSE_LAB');
COMMIT;
ALTER SESSION SET CONTAINER = FREEPDB1;
$ownerSql
CONNECT OLONG_APP/"$schemaPassword"@//127.0.0.1:1521/FREEPDB1
@/tmp/olong-course/01-create-schema.sql
@/tmp/olong-course/02-seed-data.sql
@/tmp/olong-course/03-verify-schema.sql
"@
}

if ($Step -in @('All','Instance')) {
    Invoke-LabSql 'phase-04-01-instance' '@/tmp/olong-course/admin/01-instance.sql'
}

if ($Step -in @('All','Tablespace')) {
    Invoke-LabSql 'phase-04-02-tablespace' '@/tmp/olong-course/admin/02-tablespace.sql'
    docker exec $container mv --no-clobber /opt/oracle/oradata/olong_demo01.dbf /opt/oracle/oradata/olong-lab-moved/olong_demo01.dbf
    if ($LASTEXITCODE -ne 0) { throw 'Could not move the offline demonstration datafile.' }
    Save-Evidence 'phase-04-02-datafile-move' @('mv --no-clobber /opt/oracle/oradata/olong_demo01.dbf /opt/oracle/oradata/olong-lab-moved/olong_demo01.dbf', 'Operating system move completed successfully.')
    Invoke-LabSql 'phase-04-02-tablespace-online' '@/tmp/olong-course/admin/02b-tablespace-online.sql'
}

if ($Step -in @('All','Security')) {
    Invoke-LabSql 'phase-04-03-security' '@/tmp/olong-course/admin/03-security.sql'
    $viewerPassword = New-LabPassword
    Invoke-LabSql 'phase-04-03-viewer-password' @"
@/tmp/olong-course/admin/00-assert-lab.sql
ALTER SESSION SET CONTAINER = FREEPDB1;
ALTER USER olong_viewer IDENTIFIED BY "$viewerPassword";
"@
    Invoke-Viewer 'phase-04-03-role-access' $viewerPassword @'
SELECT USER AS connected_user FROM dual;
SELECT role FROM session_roles;
SELECT COUNT(*) AS allowed_products FROM olong_app.products;
BEGIN
    EXECUTE IMMEDIATE 'UPDATE olong_app.products SET price = price WHERE id = 1';
    RAISE_APPLICATION_ERROR(-20120, 'Read-only role unexpectedly allowed UPDATE.');
EXCEPTION
    WHEN OTHERS THEN
        IF SQLCODE NOT IN (-1031, -41900) THEN RAISE; END IF;
        DBMS_OUTPUT.PUT_LINE('EXPECTED privilege denial: ' || SQLERRM);
END;
/
'@
    Invoke-LabSql 'phase-04-03-restricted-on' @'
@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER PLUGGABLE DATABASE FREEPDB1 CLOSE IMMEDIATE;
ALTER PLUGGABLE DATABASE FREEPDB1 OPEN RESTRICTED;
SELECT name, open_mode, restricted FROM v$pdbs;
SET ECHO OFF
'@
    try {
        Invoke-Viewer 'phase-04-03-restricted-denied' $viewerPassword 'SELECT USER FROM dual;' 'ORA-01035'
    } finally {
        Invoke-LabSql 'phase-04-03-restricted-off' @'
ALTER PLUGGABLE DATABASE FREEPDB1 CLOSE IMMEDIATE;
ALTER PLUGGABLE DATABASE FREEPDB1 OPEN;
SELECT name, open_mode, restricted FROM v$pdbs;
'@
    }
    Invoke-LabSql 'phase-04-03-role-revoke' @'
@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
REVOKE olong_read_role FROM olong_viewer;
SET ECHO OFF
'@
    Invoke-Viewer 'phase-04-03-role-denied' $viewerPassword 'SELECT COUNT(*) FROM olong_app.products;' 'ORA-00942|ORA-01031'
    Invoke-LabSql 'phase-04-03-security-cleanup' @'
@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
DROP USER olong_viewer;
DROP ROLE olong_read_role;
SET ECHO OFF
'@
}

if ($Step -in @('All','Recovery')) {
    Invoke-LabSql 'phase-04-04-recovery-prepare' '@/tmp/olong-course/admin/04-recovery-prepare.sql'
    Invoke-LabRman 'phase-04-04-rman-backup' '05-recovery-backup.rman'
    Invoke-LabSql 'phase-04-04-after-backup' @'
@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
INSERT INTO olong_app.recovery_probe VALUES (2, 'Row committed AFTER RMAN backup; requires redo recovery');
COMMIT;
SELECT * FROM olong_app.recovery_probe ORDER BY id;
ALTER SESSION SET CONTAINER = CDB$ROOT;
ALTER SYSTEM ARCHIVE LOG CURRENT;
ALTER SESSION SET CONTAINER = FREEPDB1;
ALTER DATABASE DATAFILE '/opt/oracle/oradata/olong_recovery01.dbf' OFFLINE;
SET ECHO OFF
'@
    # Only the fixed practice datafile in the checked lab is moved out of its registered path.
    $missingPath = '/opt/oracle/oradata/olong-lab-backup/olong_recovery01_' + [guid]::NewGuid().ToString('N') + '.missing'
    $lines = docker exec $container mv --no-clobber /opt/oracle/oradata/olong_recovery01.dbf $missingPath 2>&1
    if ($LASTEXITCODE -ne 0) { throw 'Could not move the practice datafile.' }
    $missing = docker exec $container test ! -f /opt/oracle/oradata/olong_recovery01.dbf
    if ($LASTEXITCODE -ne 0) { throw 'The practice datafile is still present.' }
    Save-Evidence 'phase-04-04-datafile-missing' @("Moved the lab datafile to $missingPath",'test ! -f /opt/oracle/oradata/olong_recovery01.dbf: PASSED')
    Invoke-LabSql 'phase-04-04-unavailable' @'
@/tmp/olong-course/admin/00-assert-lab.sql
ALTER SESSION SET CONTAINER = FREEPDB1;
SET SERVEROUTPUT ON
DECLARE
    row_count NUMBER;
BEGIN
    EXECUTE IMMEDIATE 'SELECT COUNT(*) FROM olong_app.recovery_probe' INTO row_count;
    RAISE_APPLICATION_ERROR(-20131, 'Expected the offline datafile to be unavailable.');
EXCEPTION
    WHEN OTHERS THEN
        IF SQLCODE <> -376 THEN RAISE; END IF;
        DBMS_OUTPUT.PUT_LINE('EXPECTED ORA-00376: practice datafile is unavailable before restore.');
END;
/
'@
    Invoke-LabRman 'phase-04-04-rman-restore' '06-recovery-restore.rman'
    Invoke-LabSql 'phase-04-04-recovered' @'
@/tmp/olong-course/admin/00-assert-lab.sql
SET ECHO ON
ALTER SESSION SET CONTAINER = FREEPDB1;
ALTER DATABASE DATAFILE '/opt/oracle/oradata/olong_recovery01.dbf' ONLINE;
SET SERVEROUTPUT ON
SELECT * FROM olong_app.recovery_probe ORDER BY id;
SELECT file_id, status, online_status FROM dba_data_files WHERE tablespace_name = 'OLONG_RECOVERY';
DECLARE
    rows_recovered NUMBER;
BEGIN
    SELECT COUNT(*) INTO rows_recovered FROM olong_app.recovery_probe
    WHERE id IN (1,2);
    IF rows_recovered <> 2 THEN RAISE_APPLICATION_ERROR(-20130, 'Recovery lost the post-backup row.'); END IF;
    DBMS_OUTPUT.PUT_LINE('PASS: both rows recovered, including the committed row after backup.');
END;
/
DROP TABLE olong_app.recovery_probe PURGE;
DROP TABLESPACE olong_recovery INCLUDING CONTENTS AND DATAFILES;
SET ECHO OFF
'@
}

if ($Step -in @('All','DataPump')) {
    Invoke-LabSql 'phase-04-05-datapump-prepare' '@/tmp/olong-course/admin/07-datapump-prepare.sql'
    $pumpPassword = New-LabPassword
    Invoke-LabSql 'phase-04-05-pump-password' @"
@/tmp/olong-course/admin/00-assert-lab.sql
ALTER SESSION SET CONTAINER = FREEPDB1;
ALTER USER olong_pump IDENTIFIED BY "$pumpPassword";
"@
    foreach ($operation in @('export','import')) {
        $parameters = @(
            "userid=OLONG_PUMP/$pumpPassword@//127.0.0.1:1521/FREEPDB1"
            'directory=OLONG_PUMP_DIR'
            'dumpfile=olong_schema.dmp'
            "logfile=olong_$operation.log"
            'logtime=all'
            'metrics=yes'
        )
        if ($operation -eq 'export') {
            $parameters += 'schemas=OLONG_APP'
            $tool = 'expdp'
        } else {
            $parameters += @('remap_schema=OLONG_APP:OLONG_COPY','remap_tablespace=OLONG_DATA:OLONG_COPY_DATA','exclude=USER')
            $tool = 'impdp'
        }
        $parameters -join "`n" | docker exec -i $container bash -c 'umask 077; cat > /tmp/olong-pump.par'
        if ($LASTEXITCODE -ne 0) { throw 'Could not write Data Pump parameters.' }
        try {
            $lines = docker exec -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 $container $tool parfile=/tmp/olong-pump.par 2>&1
            $status = $LASTEXITCODE
            Save-Evidence "phase-04-05-$operation" $lines
            if ($status -ne 0 -or ($lines -join "`n") -match 'ORA-\d{5}') {
                throw "Data Pump $operation failed. See its evidence log."
            }
        } finally {
            docker exec $container rm -f -- /tmp/olong-pump.par
        }
    }
    Invoke-LabSql 'phase-04-05-import-verified' '@/tmp/olong-course/admin/08-datapump-verify.sql'
}

Write-Output "Completed $Step. Evidence is in docs/oracle/evidence."

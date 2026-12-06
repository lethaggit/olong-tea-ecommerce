$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path $PSScriptRoot -Parent
$outputDir = Join-Path $projectRoot 'docs/oracle/evidence'
New-Item -ItemType Directory -Force -Path $outputDir | Out-Null
$envFile = Join-Path $projectRoot '.env'
$config = @{}
foreach ($line in Get-Content -LiteralPath $envFile) {
    if ($line -match '^(DB_[A-Z_]+)=(.*)$') {
        $config[$Matches[1]] = $Matches[2].Trim('"')
    }
}
if ($config.DB_CONNECTION -ne 'oracle' -or $config.DB_USERNAME -ne 'OLONG_APP') {
    throw 'Use the project Oracle configuration for OLONG_APP.'
}
$container = 'olong-oracle'
docker exec $container mkdir -p /tmp/olong-course
if ($LASTEXITCODE -ne 0) { throw 'Start olong-oracle before running the queries.' }
docker cp (Join-Path $projectRoot 'database/oracle/04-business-queries.sql') "${container}:/tmp/olong-course/04-business-queries.sql"
if ($LASTEXITCODE -ne 0) { throw 'Could not copy query script.' }
$OutputEncoding = [System.Text.UTF8Encoding]::new($false)
$sql = @(
    'SET ECHO OFF'
    'SET VERIFY OFF'
    'WHENEVER SQLERROR EXIT SQL.SQLCODE ROLLBACK'
    "CONNECT OLONG_APP/`"$($config.DB_PASSWORD)`"@//127.0.0.1:1521/$($config.DB_SERVICE_NAME)"
    "SELECT USER AS schema_user, SYS_CONTEXT('USERENV','CON_NAME') AS pdb FROM dual;"
    '@/tmp/olong-course/04-business-queries.sql'
    'EXIT SUCCESS'
)
$result = $sql | docker exec -i -e NLS_LANG=AMERICAN_AMERICA.AL32UTF8 $container sqlplus -s -L /nolog 2>&1
$status = $LASTEXITCODE
$log = $result -join "`n"
$log = $log.Replace($config.DB_PASSWORD, '[REDACTED]')
$record = "Captured $([DateTimeOffset]::Now.ToString('o')) from container $container`n`n$log`n"
[System.IO.File]::WriteAllText((Join-Path $outputDir 'phase-03-queries.txt'), $record, [System.Text.UTF8Encoding]::new($false))
Write-Output $log
if ($status -ne 0 -or $log -match '(?m)^(ORA-|SP2-)') { throw 'Oracle query execution failed. See phase-03-queries.txt.' }

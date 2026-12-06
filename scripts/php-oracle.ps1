if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    throw 'PHP is not on PATH.'
}

$oracleHome = Join-Path $env:LOCALAPPDATA 'OlongOracle'
$originalPath = $env:Path
$originalScanDir = $env:PHP_INI_SCAN_DIR

try {
    $oracleClientDir = $env:ORACLE_CLIENT_DIR
    if (-not $oracleClientDir) {
        $oracleClientDir = Join-Path $oracleHome 'instantclient_19_32'
    }
    if (Test-Path -LiteralPath (Join-Path $oracleClientDir 'oci.dll')) {
        $env:Path = "$oracleClientDir;$originalPath"
    }

    php --ri oci8 2>$null | Out-Null
    if ($LASTEXITCODE -ne 0) {
        # PHP subprocesses started by Composer and artisan serve also load this INI.
        $iniDir = Join-Path $oracleHome 'php-ini'
        New-Item -Path $iniDir -ItemType Directory -Force | Out-Null
        Set-Content -LiteralPath (Join-Path $iniDir 'oci8.ini') -Value 'extension=php_oci8_19.dll' -Encoding Ascii
        $env:PHP_INI_SCAN_DIR = "$originalScanDir;$iniDir"

        php --ri oci8 2>$null | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw 'PHP could not load OCI8. Enable a matching OCI8 DLL and set ORACLE_CLIENT_DIR to the directory with oci.dll.'
        }
    }

    php @args
    exit $LASTEXITCODE
} finally {
    $env:Path = $originalPath
    $env:PHP_INI_SCAN_DIR = $originalScanDir
}

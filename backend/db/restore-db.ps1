# Restores a backup produced by backup-db.ps1 into a target database.
# Dry-run by default -- prints what it would do and exits WITHOUT
# touching anything. Pass -Force to actually run the restore, since this
# overwrites every table in the target database with the backup's
# contents.
#
# Usage:
#   .\restore-db.ps1 -BackupZip "D:\Xaamp\mysql_backups\Dms-Noose\dms_db_2026-08-14_020000.zip"
#       (dry run -- shows what would happen)
#   .\restore-db.ps1 -BackupZip "...\dms_db_2026-08-14_020000.zip" -Force
#       (actually restores into dms_db)
#   .\restore-db.ps1 -BackupZip "...\dms_db_2026-08-14_020000.zip" -TargetDatabase dms_db_test -Force
#       (restores into a different database instead -- e.g. to verify a
#       backup is good without touching the real one)

param(
    [Parameter(Mandatory = $true)][string]$BackupZip,
    [string]$TargetDatabase = "dms_db",
    [switch]$Force
)

$ErrorActionPreference = "Stop"

$MysqlExePath = "D:\Xaamp\mysql\bin\mysql.exe"
$MysqlHost = "127.0.0.1"
$MysqlPort = "3308"
$MysqlUser = "root"
$MysqlPassword = ""  # matches backend/config/config.php

if (-not (Test-Path $BackupZip)) {
    Write-Error "Backup file not found: $BackupZip"
    exit 1
}

$tempDir = Join-Path $env:TEMP ("dms_db_restore_" + [System.Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Path $tempDir | Out-Null
try {
    Expand-Archive -Path $BackupZip -DestinationPath $tempDir -Force
    $sqlFile = Get-ChildItem -Path $tempDir -Filter "*.sql" | Select-Object -First 1
    if (-not $sqlFile) {
        Write-Error "No .sql file found inside $BackupZip"
        exit 1
    }

    if (-not $Force) {
        Write-Output "DRY RUN -- would restore '$($sqlFile.Name)' ($([math]::Round($sqlFile.Length / 1KB, 1)) KB) into database '$TargetDatabase'."
        Write-Output "This would OVERWRITE every table currently in '$TargetDatabase'. Re-run with -Force to actually do it."
        exit 0
    }

    Write-Output "Restoring '$($sqlFile.Name)' into '$TargetDatabase'..."

    $passwordArg = if ($MysqlPassword) { "-p$MysqlPassword" } else { $null }
    $mysqlArgsList = @("-h", $MysqlHost, "-P", $MysqlPort, "-u", $MysqlUser)
    if ($passwordArg) { $mysqlArgsList += $passwordArg }

    # The dump itself is just CREATE TABLE/INSERT statements scoped to
    # whichever database mysql is connected to -- it never assumes the
    # target database already exists, so this does.
    $createDbArgs = $mysqlArgsList + @("-e", "CREATE DATABASE IF NOT EXISTS ``$TargetDatabase``")
    & $MysqlExePath @createDbArgs
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Could not create/verify target database '$TargetDatabase' (exit code $LASTEXITCODE)"
        exit 1
    }

    $mysqlArgsList += $TargetDatabase

    # cmd.exe's own `<` redirection streams the file straight into
    # mysql.exe's stdin without PowerShell re-encoding it in between --
    # same reasoning as --result-file on the backup side, just the
    # restore-side equivalent.
    $quotedExe = '"' + $MysqlExePath + '"'
    $quotedArgs = ($mysqlArgsList | ForEach-Object { '"' + $_ + '"' }) -join ' '
    $quotedSql = '"' + $sqlFile.FullName + '"'
    cmd /c "$quotedExe $quotedArgs < $quotedSql"

    if ($LASTEXITCODE -ne 0) {
        Write-Error "mysql restore failed with exit code $LASTEXITCODE"
        exit 1
    }

    Write-Output "Restore complete."
} finally {
    Remove-Item -Path $tempDir -Recurse -Force -ErrorAction SilentlyContinue
}

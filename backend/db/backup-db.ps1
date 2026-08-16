# Dumps dms_db to a timestamped, zipped .sql backup, then prunes backups
# older than $RetentionDays. Meant to run both manually (for a one-off
# backup before a risky change) and on a schedule (see
# register-backup-task.ps1, which wires this into Windows Task Scheduler
# for a daily automatic run).
#
# Output goes OUTSIDE htdocs on purpose -- a .sql dump sitting inside the
# web root would be one misconfigured Apache rule away from being
# publicly downloadable. $BackupDir below is a sibling of the XAMPP
# install, never served by Apache.

$ErrorActionPreference = "Stop"

$MysqldumpPath = "D:\Xaamp\mysql\bin\mysqldump.exe"
$MysqlHost = "127.0.0.1"
$MysqlPort = "3308"
$MysqlUser = "root"
$MysqlPassword = ""  # matches backend/config/config.php -- keep these two in sync if this ever changes
$Database = "dms_db"

$BackupDir = "D:\Xaamp\mysql_backups\Dms-Noose"
$RetentionDays = 30

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$timestamp = Get-Date -Format "yyyy-MM-dd_HHmmss"
$sqlFile = Join-Path $BackupDir "dms_db_$timestamp.sql"
$zipFile = Join-Path $BackupDir "dms_db_$timestamp.zip"

$mysqldumpArgs = @(
    "-h", $MysqlHost,
    "-P", $MysqlPort,
    "-u", $MysqlUser,
    "--single-transaction",   # consistent snapshot without locking the InnoDB tables for the dump's duration
    "--routines",
    "--triggers",
    "--result-file=$sqlFile", # mysqldump writes the file itself, in its own encoding -- avoids PowerShell redirection's UTF-16 default mangling a UTF-8 SQL dump
    $Database
)
if ($MysqlPassword) { $mysqldumpArgs = @("-p$MysqlPassword") + $mysqldumpArgs }

& $MysqldumpPath @mysqldumpArgs
if ($LASTEXITCODE -ne 0) {
    Write-Error "mysqldump failed with exit code $LASTEXITCODE"
    exit 1
}

$sqlSize = (Get-Item $sqlFile).Length
if ($sqlSize -lt 1024) {
    # A real dump of this schema is tens of KB minimum -- a near-empty
    # file means mysqldump silently produced garbage (e.g. bad
    # credentials returning just a header). Fail loudly instead of
    # rotating in a useless "backup" that would fail silently at
    # restore time, potentially months from now.
    Write-Error "Backup file is suspiciously small ($sqlSize bytes) -- aborting. Left $sqlFile in place for inspection."
    exit 1
}

Compress-Archive -Path $sqlFile -DestinationPath $zipFile -Force
Remove-Item $sqlFile

Get-ChildItem -Path $BackupDir -Filter "dms_db_*.zip" |
    Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$RetentionDays) } |
    Remove-Item -Force

Write-Output "Backup complete: $zipFile ($([math]::Round((Get-Item $zipFile).Length / 1KB, 1)) KB)"

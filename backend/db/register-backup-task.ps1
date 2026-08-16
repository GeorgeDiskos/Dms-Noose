# One-time setup: registers a Windows Scheduled Task that runs
# backup-db.ps1 once a day. Re-running this script updates the existing
# task in place (safe to run again after editing the schedule below).
#
# Run this once, manually, from an elevated or regular PowerShell prompt
# (elevation isn't required for a per-user task):
#   powershell -ExecutionPolicy Bypass -File .\register-backup-task.ps1

$ErrorActionPreference = "Stop"

$TaskName = "Dms-Noose DB Backup"
$ScriptPath = Join-Path $PSScriptRoot "backup-db.ps1"

$action = New-ScheduledTaskAction -Execute "powershell.exe" `
    -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$ScriptPath`""

$trigger = New-ScheduledTaskTrigger -Daily -At "02:00"

$settings = New-ScheduledTaskSettingsSet `
    -StartWhenAvailable `
    -DontStopOnIdleEnd `
    -ExecutionTimeLimit (New-TimeSpan -Minutes 30)

Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Force | Out-Null

Write-Output "Scheduled task '$TaskName' registered: runs backup-db.ps1 daily at 02:00."
Write-Output "Verify any time with: Get-ScheduledTask -TaskName '$TaskName' | Get-ScheduledTaskInfo"
Write-Output "Run it immediately to test with: Start-ScheduledTask -TaskName '$TaskName'"

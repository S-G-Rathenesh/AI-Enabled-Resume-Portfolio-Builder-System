<#
PowerShell helper to import the database schema for Build-it (Resume Builder) into MySQL (XAMPP).
Usage examples:
  - Run with defaults (assumes E:\xampp\mysql\bin\mysql.exe and empty root password):
      .\setup-db.ps1
  - Provide a root password:
      .\setup-db.ps1 -Password "yourRootPass"
  - Use mysql in PATH:
      .\setup-db.ps1 -MysqlExe "mysql"
#>

param(
    [string]$MysqlExe = 'E:\xampp\mysql\bin\mysql.exe',
    [string]$User = 'root',
    [string]$Password = '',
    [string]$SqlFile = "$(Split-Path -Parent $MyInvocation.MyCommand.Definition)\..\database\schema.sql"
)

Write-Host "Using SQL file: $SqlFile"
if (!(Test-Path $SqlFile)) {
    Write-Error "SQL file not found: $SqlFile"
    exit 1
}

if (!(Test-Path $MysqlExe)) {
    Write-Host "MySQL executable not found at $MysqlExe. Trying 'mysql' from PATH..."
    $MysqlExe = 'mysql'
}

try {
    if ($Password -ne '') {
        $cmd = "`"$MysqlExe`" -u $User -p$Password < `"$SqlFile`""
    } else {
        $cmd = "`"$MysqlExe`" -u $User < `"$SqlFile`""
    }
    Write-Host "Running: $cmd"
    # Use cmd.exe to ensure input redirection works reliably on Windows
    $fullCmd = "/c $cmd"
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = 'cmd.exe'
    $psi.Arguments = $fullCmd
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $psi.UseShellExecute = $false
    $p = [System.Diagnostics.Process]::Start($psi)
    $out = $p.StandardOutput.ReadToEnd()
    $err = $p.StandardError.ReadToEnd()
    $p.WaitForExit()
    if ($p.ExitCode -ne 0) {
        Write-Error "mysql returned exit code $($p.ExitCode)"
        if ($out) { Write-Host $out }
        if ($err) { Write-Error $err }
        exit $p.ExitCode
    }
    Write-Host "Database schema imported successfully."
    if ($out) { Write-Host $out }
} catch {
    Write-Error "Failed to run mysql: $_"
    exit 1
}

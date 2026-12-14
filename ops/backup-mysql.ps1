param(
    [string]$OutputDirectory = $env:BACKUP_DIRECTORY,
    [int]$RetentionDays = 30
)

$ErrorActionPreference = 'Stop'
if ([string]::IsNullOrWhiteSpace($OutputDirectory)) { throw 'Set BACKUP_DIRECTORY to an encrypted backup destination.' }
New-Item -ItemType Directory -Force -Path $OutputDirectory | Out-Null
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$dump = Join-Path $OutputDirectory "helpconnect-$stamp.sql"
$encrypted = "$dump.gpg"

& mysqldump --single-transaction --routines --triggers --hex-blob --host=$env:DB_HOST --port=$env:DB_PORT --user=$env:DB_USERNAME --password=$env:DB_PASSWORD $env:DB_DATABASE | Out-File -Encoding utf8 $dump
if ($LASTEXITCODE -ne 0) { throw 'mysqldump failed.' }
& gpg --batch --yes --trust-model always --recipient $env:BACKUP_GPG_RECIPIENT --output $encrypted --encrypt $dump
if ($LASTEXITCODE -ne 0) { Remove-Item -LiteralPath $dump -Force; throw 'GPG encryption failed.' }
Remove-Item -LiteralPath $dump -Force
Get-ChildItem -LiteralPath $OutputDirectory -Filter '*.sql.gpg' | Where-Object LastWriteTime -lt (Get-Date).AddDays(-$RetentionDays) | Remove-Item -Force
Write-Output "Encrypted backup created: $encrypted"

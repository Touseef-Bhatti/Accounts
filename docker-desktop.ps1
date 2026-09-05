param(
    [ValidateSet('up', 'stop', 'start', 'status', 'logs', 'down')]
    [string]$Action = 'up'
)
$ErrorActionPreference = 'Stop'
$projectRoot = $PSScriptRoot
$desktopEnv = Join-Path $projectRoot 'docker/.env.desktop'

if (!(Test-Path -LiteralPath $desktopEnv)) {
    if ($Action -ne 'up') { throw 'Run .\docker-desktop.ps1 up first.' }
    $rootPassword = [guid]::NewGuid().ToString('N')
    $loginPassword = [guid]::NewGuid().ToString('N')
    $config = @"
# Private local Docker settings. Do not commit or share this file.
APP_NAME="Bhatti Export Documents"
DB_NAME=bhatti_accounts
DB_USER=bhatti
DB_PASS=
MYSQL_DATABASE=bhatti_accounts
MYSQL_USER=bhatti
MYSQL_PASSWORD=
MYSQL_ROOT_PASSWORD=$rootPassword
AUTHORIZED_EMAILS=admin@example.com
DESKTOP_LOGIN_PASSWORD=$loginPassword
MAIL_FROM_ADDRESS=noreply@bhatti.local
MAIL_FROM_NAME="Bhatti Export Documents"
OTP_EXPIRY_MINUTES=15
OTP_LENGTH=6
SESSION_LIFETIME=7200
"@
    [IO.File]::WriteAllText($desktopEnv, $config, [Text.UTF8Encoding]::new($false))
}

# Explicit context, file, env file and project prevent ambient Compose overrides.
$composeArgs = @('--context', 'desktop-linux', 'compose', '--project-name', 'bhatti-accounts-desktop', '--env-file', $desktopEnv, '-f', (Join-Path $projectRoot 'compose.desktop.yml'))
switch ($Action) {
    'up' { & docker @composeArgs up -d --build --wait --wait-timeout 240 }
    'stop' { & docker @composeArgs stop }
    'start' { & docker @composeArgs start --wait }
    'status' { & docker @composeArgs ps }
    'logs' { & docker @composeArgs logs --tail 100 }
    'down' { & docker @composeArgs down }
}
exit $LASTEXITCODE

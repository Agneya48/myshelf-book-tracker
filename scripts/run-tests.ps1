# Runs MyShelf's PHPUnit tests with a dedicated test server.
# Intended to speed up local testing on Windows, by auto-starting the test server with a single command

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$previousEnv = $env:MYSHELF_ENV
$server = $null
$exitCode = 1

# Don't accidentally reuse an existing server.
if (Get-NetTCPConnection -LocalPort 8001 -State Listen -ErrorAction SilentlyContinue) {
    throw "Port 8001 is already in use. Stop the existing server first."
}

try {
    $env:MYSHELF_ENV = 'testing' # Ensure correct database is used, testing instead of dev

    $server = Start-Process -FilePath (Get-Command php).Source `
        -ArgumentList '-S', '127.0.0.1:8001' `
        -WorkingDirectory $project -NoNewWindow -PassThru

    Start-Sleep -Seconds 1

    if ($server.HasExited -or -not (Get-NetTCPConnection -LocalPort 8001 -State Listen -ErrorAction SilentlyContinue)) {
        throw "PHP testing server failed to start."
    }

    Push-Location $project
    try {
        composer test
        $exitCode = $LASTEXITCODE
    }
    finally {
        Pop-Location
    }
}
finally {
    if ($server -and -not $server.HasExited) {
        Stop-Process -Id $server.Id -ErrorAction SilentlyContinue
    }

    $env:MYSHELF_ENV = $previousEnv
}

exit $exitCode

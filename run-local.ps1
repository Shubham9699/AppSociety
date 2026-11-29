# Starts SocityApp on http://127.0.0.1:8000 using the XAMPP PHP installation.
#
# Usage:   .\run-local.ps1              start the server
#          .\run-local.ps1 test         run the test suite
#          .\run-local.ps1 migrate      any other artisan command

$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path $php)) {
    throw "PHP was not found at $php. Install XAMPP or update the PHP path in run-local.ps1."
}

Set-Location $PSScriptRoot

if ($args.Count -eq 0) {
    & $php artisan serve --host=127.0.0.1 --port=8000
} else {
    & $php artisan @args
}

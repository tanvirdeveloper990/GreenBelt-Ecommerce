param([int]$Port = 8770)

$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$previewDb = Join-Path ([System.IO.Path]::GetTempPath()) ("storefront-preview-" + [guid]::NewGuid() + ".sqlite")
$previewNames = 'APP_ENV', 'APP_URL', 'APP_CONFIG_CACHE', 'APP_ROUTES_CACHE', 'DB_CONNECTION', 'DB_DATABASE', 'CACHE_STORE', 'SESSION_DRIVER'
$previous = @{}
foreach ($name in $previewNames) { $previous[$name] = [Environment]::GetEnvironmentVariable($name) }

try {
    New-Item -ItemType File -Path $previewDb | Out-Null
    $env:APP_ENV = 'local'
    $env:APP_URL = "http://127.0.0.1:$Port"
    $env:APP_CONFIG_CACHE = "$previewDb.config"
    $env:APP_ROUTES_CACHE = "$previewDb.routes"
    $env:DB_CONNECTION = 'sqlite'
    $env:DB_DATABASE = $previewDb
    $env:CACHE_STORE = 'array'
    $env:SESSION_DRIVER = 'array'

    php artisan migrate --force --seed --seeder='Database\Seeders\StorefrontPreviewSeeder'
    if ($LASTEXITCODE -ne 0) { throw "Could not prepare preview data." }

    php artisan serve --host=127.0.0.1 --port=$Port --no-reload
} finally {
    foreach ($name in $previewNames) { [Environment]::SetEnvironmentVariable($name, $previous[$name]) }
    Remove-Item -LiteralPath $previewDb -ErrorAction SilentlyContinue
}

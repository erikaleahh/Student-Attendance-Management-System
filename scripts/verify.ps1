param(
    [switch]$Live,
    [string]$FrontendUrl = 'https://tendancestudentsystem.vercel.app',
    [string]$BackendUrl = 'https://student-attendance-management-system-production-cd86c1b8.up.railway.app'
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot

function Assert-True([bool]$Condition, [string]$Message) {
    if (-not $Condition) {
        throw "Verification failed: $Message"
    }
    Write-Host "  [PASS] $Message" -ForegroundColor Green
}

Write-Host "`n=== 1. Backend Lint & Tests ===" -ForegroundColor Cyan
Push-Location "$root\backend"
try {
    php vendor/bin/pint --test
    if ($LASTEXITCODE -ne 0) { throw "Pint lint check failed." }
    php artisan test
    if ($LASTEXITCODE -ne 0) { throw "Pest test suite failed." }
} finally {
    Pop-Location
}

Write-Host "`n=== 2. Frontend Typecheck & Build ===" -ForegroundColor Cyan
Push-Location "$root\frontend"
try {
    npm run build
    if ($LASTEXITCODE -ne 0) { throw "Frontend build failed." }
} finally {
    Pop-Location
}

if ($Live) {
    Write-Host "`n=== 3. Live Deployment Verification ===" -ForegroundColor Cyan

    # Frontend HTML + headers + Railway URL check
    $fe = Invoke-WebRequest -Uri $FrontendUrl -UseBasicParsing
    Assert-True ($fe.StatusCode -eq 200) "Vercel returns HTTP 200"
    Assert-True ($fe.Headers['X-Content-Type-Options'] -eq 'nosniff') "Vercel sets X-Content-Type-Options: nosniff"
    Assert-True ($fe.Headers['X-Frame-Options'] -eq 'DENY') "Vercel sets X-Frame-Options: DENY"
    Assert-True ([bool]$fe.Headers['Content-Security-Policy']) "Vercel sets Content-Security-Policy"

    $jsMatch = [regex]::Match($fe.Content, 'src="(/assets/index-[^"]+\.js)"')
    Assert-True $jsMatch.Success "Vercel HTML references built Vite bundle"
    $js = (Invoke-WebRequest -Uri ($FrontendUrl.TrimEnd('/') + $jsMatch.Groups[1].Value) -UseBasicParsing).Content
    $apiHost = ([uri]$BackendUrl).Host
    Assert-True ($js -match [regex]::Escape($apiHost)) "Vercel bundle points to Railway backend ($apiHost)"

    # Backend public endpoint + CORS + security headers
    $be = Invoke-WebRequest -Uri "$($BackendUrl.TrimEnd('/'))/api/register-options" -Headers @{
        Origin = $FrontendUrl
        Accept = 'application/json'
    } -UseBasicParsing
    Assert-True ($be.StatusCode -eq 200) "Railway /api/register-options returns HTTP 200"
    Assert-True ($be.Headers['Access-Control-Allow-Origin'] -eq $FrontendUrl) "Railway CORS allows $FrontendUrl"
    Assert-True ($be.Headers['X-Content-Type-Options'] -eq 'nosniff') "Railway sets X-Content-Type-Options: nosniff"
    Assert-True ($be.Headers['X-Frame-Options'] -eq 'DENY') "Railway sets X-Frame-Options: DENY"

    # Unauthenticated /api/me returns 401
    $meStatus = 0
    try {
        Invoke-WebRequest -Uri "$($BackendUrl.TrimEnd('/'))/api/me" -Headers @{ Accept = 'application/json' } -UseBasicParsing | Out-Null
    } catch {
        $meStatus = [int]$_.Exception.Response.StatusCode
    }
    Assert-True ($meStatus -eq 401) "Railway /api/me rejects unauthenticated requests with 401"

    # Rate limit check using disposable email so real accounts are unaffected
    $stamp = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
    $testEmail = "ratelimit-$stamp@example.com"
    for ($i = 1; $i -le 5; $i++) {
        $code = 0
        try {
            Invoke-WebRequest -Method Post -Uri "$($BackendUrl.TrimEnd('/'))/api/login" -ContentType 'application/json' -Headers @{
                Origin = $FrontendUrl
                Accept = 'application/json'
            } -Body (@{ email = $testEmail; password = 'wrong' } | ConvertTo-Json) -UseBasicParsing | Out-Null
        } catch {
            $code = [int]$_.Exception.Response.StatusCode
        }
        Assert-True ($code -eq 422) "Login attempt $i/5 returns 422"
    }

    $throttled = 0
    try {
        Invoke-WebRequest -Method Post -Uri "$($BackendUrl.TrimEnd('/'))/api/login" -ContentType 'application/json' -Headers @{
            Origin = $FrontendUrl
            Accept = 'application/json'
        } -Body (@{ email = $testEmail; password = 'wrong' } | ConvertTo-Json) -UseBasicParsing | Out-Null
    } catch {
        $throttled = [int]$_.Exception.Response.StatusCode
    }
    Assert-True ($throttled -eq 429) "Login attempt 6 returns 429 Too Many Requests"
}

Write-Host "`nAll verifications passed!" -ForegroundColor Green

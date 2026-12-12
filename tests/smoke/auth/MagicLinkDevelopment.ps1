param(
    [string] $AppRoot = (Join-Path $PSScriptRoot '..\..\..\..\cirebonweb-app'),
    [string] $Php = 'C:\xampp\php\php.exe',
    [string] $MySql = 'C:\xampp\mysql\bin\mysql.exe',
    [string] $DatabaseUser = 'root'
)

$ErrorActionPreference = 'Stop'
$baseUrl = 'http://127.0.0.1:8081'
$suffix = [Guid]::NewGuid().ToString('N').Substring(0, 12)
$username = 'mltest' + $suffix
$email = $username + '@example.invalid'

function Query-Demo([string] $Sql) {
    $result = & $MySql --no-defaults --host=127.0.0.1 --user=$DatabaseUser --database=cirebonweb_app -N -B -e $Sql 2>$null
    if ($LASTEXITCODE -ne 0) { throw 'Query to the local demo database failed.' }
    return $result
}

function Invoke-Demo($Session, [string] $Path, [hashtable] $Body) {
    $request = @{
        Uri = "$baseUrl/$Path"
        WebSession = $Session
        UseBasicParsing = $true
        TimeoutSec = 10
    }
    if ($null -ne $Body) {
        $request.Method = 'POST'
        $request.Body = $Body
    }
    try { return Invoke-WebRequest @request }
    catch { throw ('Demo HTTP request failed ({0}).' -f [int] $_.Exception.Response.StatusCode) }
}

function Get-Csrf($Response) {
    $csrf = [regex]::Match($Response.Content, 'name="csrf_test_name"\s+value="([^"]+)"')
    if (!$csrf.Success) { throw 'CSRF field not found.' }
    return $csrf.Groups[1].Value
}

$null = Get-Command Invoke-WebRequest
$listener = Get-NetTCPConnection -State Listen -LocalPort 25
if (@($listener).Count -ne 1 -or $listener.LocalAddress -ne '127.0.0.1' -or
    (Get-Process -Id $listener.OwningProcess).ProcessName -ne 'Papercut.Service') {
    throw 'Expected existing PaperCut service bound to 127.0.0.1:25. No mail was sent.'
}

$null = Query-Demo 'SELECT 1'
$appRoot = (Resolve-Path -LiteralPath $AppRoot).Path
$oldApp = $env:CRB_SMOKE_APP
$oldUser = $env:CRB_SMOKE_USER
$session = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
$session.UserAgent = 'Mozilla/5.0 CORE-Development-Smoke'
try {
    $form = Invoke-Demo $session 'magic-link'
    if ($form.Content -notmatch 'id="magicForm"') { throw 'Magic Link form was not rendered.' }

    $env:CRB_SMOKE_APP = $appRoot
    $env:CRB_SMOKE_USER = $username
    & $Php (Join-Path $PSScriptRoot 'CreateMagicLinkUser.php')
    if ($LASTEXITCODE -ne 0) { throw 'Could not provision disposable account.' }
    $id = Query-Demo "SELECT id FROM users WHERE username='$username' AND active=1"
    if ($id -notmatch '^\d+$') { throw 'Disposable account was not provisioned.' }
    $message = Invoke-Demo $session 'magic-link' @{ csrf_test_name = Get-Csrf $form; email = $email }
    if ($message.Content -notmatch 'Kembali ke login' -or $message.Content -match 'id="magicForm"') {
        throw 'Magic Link confirmation page was not rendered.'
    }
    if ((Query-Demo "SELECT status FROM log_email WHERE email='$email' ORDER BY id DESC LIMIT 1") -ne '1') {
        throw 'APP did not record successful delivery to PaperCut.'
    }
    Write-Output 'PASS: GET form and POST confirmation; PaperCut accepted the message.'

    $token = Query-Demo "SELECT secret FROM auth_identities WHERE user_id=$id AND type='magic-link'"
    if ($token -notmatch '^[a-zA-Z0-9]{20}$') { throw 'Expected one temporary Magic Link token.' }
    $null = Invoke-Demo $session "verify-magic-link?token=$token"
    $login = Invoke-Demo $session 'login'
    if ($login.BaseResponse.ResponseUri.AbsolutePath -eq '/login' -or
        (Query-Demo "SELECT COUNT(*) FROM auth_identities WHERE user_id=$id AND type='magic-link'") -ne '0') {
        throw 'Verification did not authenticate and consume the token.'
    }
    $null = Invoke-Demo $session 'logout'
    $guest = [Microsoft.PowerShell.Commands.WebRequestSession]::new()
    $guest.UserAgent = $session.UserAgent
    $null = Invoke-Demo $guest "verify-magic-link?token=$token"
    if ((Invoke-Demo $guest 'login').BaseResponse.ResponseUri.AbsolutePath -ne '/login') {
        throw 'Reusing the consumed token authenticated a guest.'
    }
    Write-Output 'PASS: token authenticates once; replay does not authenticate.'
} finally {
    $env:CRB_SMOKE_APP = $oldApp
    $env:CRB_SMOKE_USER = $oldUser
    $id = Query-Demo "SELECT id FROM users WHERE username='$username'"
    if ($id -match '^\d+$') {
        $tokenClause = if ($token -match '^[a-zA-Z0-9]{20}$') { " OR identifier='$token'" } else { '' }
        $null = Query-Demo "START TRANSACTION; DELETE FROM auth_logins WHERE user_id=$id OR identifier='$email'$tokenClause; DELETE FROM auth_sesi WHERE user_id=$id; DELETE FROM log_email WHERE email='$email'; DELETE FROM users WHERE id=$id AND username='$username'; COMMIT;"
    }
}
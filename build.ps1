$ErrorActionPreference = 'Stop'

$repositoryRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$moduleDirectory = Join-Path $repositoryRoot 'universalfeeds'
$releaseDirectory = Join-Path $repositoryRoot 'release'
$archivePath = Join-Path $releaseDirectory 'universalfeeds-1.0.0.zip'

if (-not (Test-Path -LiteralPath (Join-Path $moduleDirectory 'universalfeeds.php'))) {
    throw 'The universalfeeds module source is missing.'
}

New-Item -ItemType Directory -Path $releaseDirectory -Force | Out-Null
if (Test-Path -LiteralPath $archivePath) {
    Remove-Item -LiteralPath $archivePath -Force
}

& tar.exe -a -cf $archivePath -C $repositoryRoot universalfeeds
if ($LASTEXITCODE -ne 0) {
    throw 'Could not create the module archive.'
}

$entries = & tar.exe -tf $archivePath
if ($LASTEXITCODE -ne 0 -or $entries -notcontains 'universalfeeds/universalfeeds.php') {
    throw 'The module archive failed its layout check.'
}

$hash = (Get-FileHash -Algorithm SHA256 -LiteralPath $archivePath).Hash
Write-Output "Created $archivePath"
Write-Output "SHA256 $hash"

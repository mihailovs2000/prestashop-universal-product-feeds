$ErrorActionPreference = 'Stop'

$repositoryRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$moduleDirectory = Join-Path $repositoryRoot 'universalfeeds'
$releaseDirectory = Join-Path $repositoryRoot 'release'
$moduleEntryPoint = Join-Path $moduleDirectory 'universalfeeds.php'

if (-not (Test-Path -LiteralPath $moduleEntryPoint)) {
    throw 'The universalfeeds module source is missing.'
}

$moduleSource = Get-Content -LiteralPath $moduleEntryPoint -Raw
if ($moduleSource -notmatch "\`$this->version\s*=\s*'([^']+)'" ) {
    throw 'Could not determine the module version.'
}
$version = $Matches[1]
$archivePath = Join-Path $releaseDirectory "universalfeeds-$version.zip"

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

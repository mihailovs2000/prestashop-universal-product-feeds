$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$outputPath = Join-Path $root 'universalfeeds\logo.png'
$bitmap = New-Object System.Drawing.Bitmap 128, 128
$graphics = [System.Drawing.Graphics]::FromImage($bitmap)
$graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
$graphics.Clear([System.Drawing.Color]::Transparent)

$blue = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(34, 84, 163))
$white = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::White)
$pale = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(223, 234, 255))
$green = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(37, 165, 105))
$orange = New-Object System.Drawing.SolidBrush ([System.Drawing.Color]::FromArgb(239, 155, 45))
$whitePen = New-Object System.Drawing.Pen ([System.Drawing.Color]::White), 5

$graphics.FillRectangle($blue, 0, 20, 128, 88)
$graphics.FillRectangle($blue, 20, 0, 88, 128)
$graphics.FillEllipse($blue, 0, 0, 40, 40)
$graphics.FillEllipse($blue, 88, 0, 40, 40)
$graphics.FillEllipse($blue, 0, 88, 40, 40)
$graphics.FillEllipse($blue, 88, 88, 40, 40)
$graphics.FillRectangle($white, 31, 24, 66, 80)
$graphics.FillRectangle($pale, 78, 24, 19, 20)
$graphics.FillRectangle($blue, 44, 55, 41, 7)
$graphics.FillRectangle($green, 44, 71, 41, 7)
$graphics.FillRectangle($orange, 44, 87, 29, 7)
$graphics.FillEllipse($green, 19, 92, 24, 24)
$graphics.DrawEllipse($whitePen, 19, 92, 24, 24)
$graphics.FillEllipse($orange, 85, 92, 24, 24)
$graphics.DrawEllipse($whitePen, 85, 92, 24, 24)

$bitmap.Save($outputPath, [System.Drawing.Imaging.ImageFormat]::Png)
$whitePen.Dispose()
$blue.Dispose()
$white.Dispose()
$pale.Dispose()
$green.Dispose()
$orange.Dispose()
$graphics.Dispose()
$bitmap.Dispose()

Write-Output "Created $outputPath"

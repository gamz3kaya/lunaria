# Builds release\lunaria-<date>.zip : everything the live server needs, nothing it must not have.
# Usage (PowerShell):   .\scripts\build_release.ps1
$root = Split-Path -Parent $PSScriptRoot
$out  = Join-Path $root "release"
$stage = Join-Path $out "stage"
$zip   = Join-Path $out ("lunaria-" + (Get-Date -Format "yyyyMMdd-HHmm") + ".zip")
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
New-Item -ItemType Directory -Force $stage | Out-Null

function Copy-Tree($rel, [string[]]$exclude = @()) {
    $src = Join-Path $root $rel; $dst = Join-Path $stage $rel
    robocopy $src $dst /E /NFL /NDL /NJH /NJS /NP /XD $exclude | Out-Null
}
Copy-Item (Join-Path $root ".htaccess") $stage
Copy-Tree "public"  @("_v1")
Copy-Tree "app"
Copy-Tree "content"
# database: only the schema and the photo list. NEVER the local SQLite file (it holds your test users).
New-Item -ItemType Directory -Force (Join-Path $stage "database") | Out-Null
Copy-Item (Join-Path $root "database\schema.sql")  (Join-Path $stage "database")
Copy-Item (Join-Path $root "database\photos.json") (Join-Path $stage "database")
New-Item -ItemType Directory -Force (Join-Path $stage "storage") | Out-Null
Set-Content (Join-Path $stage "storage\.htaccess") "Require all denied" -Encoding ascii

# things that must never ship
Get-ChildItem $stage -Recurse -Force -Include "config.local.php","*.sqlite","*.log" | Remove-Item -Force
Get-ChildItem (Join-Path $stage "public\uploads") -Recurse -File -Exclude ".htaccess" -ErrorAction SilentlyContinue | Remove-Item -Force
foreach ($d in "avatars","stories") { New-Item -ItemType Directory -Force (Join-Path $stage "public\uploads\$d") | Out-Null }

$size = (Get-ChildItem $stage -Recurse -File | Measure-Object Length -Sum).Sum / 1MB
"{0:N0} MB staged in {1}" -f $size, $stage
if (Test-Path $zip) { Remove-Item $zip }
Compress-Archive -Path (Join-Path $stage "*") -DestinationPath $zip -CompressionLevel Optimal
"Release: $zip  ({0:N0} MB)" -f ((Get-Item $zip).Length / 1MB)
"Next: unzip on the server (or upload the stage folder by FTP), copy app\config.local.example.php to app\config.local.php and edit it."
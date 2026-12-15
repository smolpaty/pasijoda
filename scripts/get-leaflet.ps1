# Downloads the Leaflet map libraries into public/vendor/leaflet so the app does not need unpkg.com.
# Run once from the project folder:  powershell -ExecutionPolicy Bypass -File scripts\get-leaflet.ps1
# Safe to run again. The map tiles still come from OpenStreetMap, so the map needs internet.
$ErrorActionPreference = 'Stop'
$dir = Join-Path $PSScriptRoot '..\public\vendor\leaflet'
New-Item -ItemType Directory -Force -Path $dir, (Join-Path $dir 'images') | Out-Null
$lf = 'https://unpkg.com/leaflet@1.9.4/dist'
$mc = 'https://unpkg.com/leaflet.markercluster@1.5.3/dist'
$files = @(
  @{ u = "$lf/leaflet.js";  f = 'leaflet.js' },
  @{ u = "$lf/leaflet.css"; f = 'leaflet.css' },
  @{ u = "$lf/images/layers.png";         f = 'images\layers.png' },
  @{ u = "$lf/images/layers-2x.png";      f = 'images\layers-2x.png' },
  @{ u = "$lf/images/marker-icon.png";    f = 'images\marker-icon.png' },
  @{ u = "$lf/images/marker-icon-2x.png"; f = 'images\marker-icon-2x.png' },
  @{ u = "$lf/images/marker-shadow.png";  f = 'images\marker-shadow.png' },
  @{ u = "$mc/leaflet.markercluster.js";  f = 'leaflet.markercluster.js' },
  @{ u = "$mc/MarkerCluster.css";         f = 'MarkerCluster.css' },
  @{ u = "$mc/MarkerCluster.Default.css"; f = 'MarkerCluster.Default.css' }
)
foreach ($x in $files) {
  $out = Join-Path $dir $x.f
  Invoke-WebRequest -Uri $x.u -OutFile $out -UseBasicParsing
  Write-Host ('ok  ' + $x.f + '  ' + (Get-Item $out).Length + ' bytes')
}
Write-Host 'Done. Reload the app: pages now use public/vendor/leaflet.'

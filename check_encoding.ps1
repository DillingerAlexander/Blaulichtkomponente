$bytes = [System.IO.File]::ReadAllBytes('c:/Users/IT/OneDrive - RIV IT/Dokumente/coding/Blaulichtkomponente/deploy.ps1')
$text = [System.Text.Encoding]::UTF8.GetString($bytes)
$lines = $text -split "`n"
for ($i = 0; $i -lt $lines.Length; $i++) {
    $line = $lines[$i]
    for ($j = 0; $j -lt $line.Length; $j++) {
        $c = [int][char]$line[$j]
        if ($c -gt 127) {
            $ctx = $line.Substring([Math]::Max(0,$j-5), [Math]::Min(20,$line.Length - [Math]::Max(0,$j-5)))
            Write-Host ("Line " + ($i+1) + " col " + $j + " U+" + $c.ToString("X4") + " in: " + $ctx)
        }
    }
}
Write-Host "Done."

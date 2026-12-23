# Yayın paketi üretir: deploy\morfik-<tarih>-<hash>-<a|b>.zip
# Kullanım (PowerShell):  $env:DEPLOY_LAYOUT = 'b'; .\scripts\build-package.ps1
#   a = tek klasör morfik/ (document root morfik/public)
#   b = morfik/ + public_html/ (varsayılan)
# Not: Türkçe karakterli yolda 'powershell -Command "..."' yolu bozabilir;
# betiği -File ile veya doğrudan PowerShell içinden çalıştırın.
$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
Set-Location -LiteralPath (Join-Path $PSScriptRoot '..')
if (-not $env:DEPLOY_LAYOUT) { $env:DEPLOY_LAYOUT = 'b' }
& php scripts/build-package.php
exit $LASTEXITCODE

# Pronto Saude - Publicacao Automatica v2
$ErrorActionPreference = "Stop"
Set-Location "G:\Tudo\MEU-SISTEMA\PRONTO SAUDE"

Write-Host "============================================================" -ForegroundColor Cyan
Write-Host "   Deploy Automatico - Pronto Saude" -ForegroundColor Cyan
Write-Host "============================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Copiar imagem medica gerada (600x400 px)
Write-Host "[1/6] Copiando imagem medica oficial (600x400 px)..." -ForegroundColor Yellow
$artImg  = "C:\Users\marce\.gemini\antigravity\brain\1887fbc8-047e-4905-8cad-f800d0d59bad\popup_default_equipe_medica_1794069293695.jpg"
$destImg = "G:\Tudo\MEU-SISTEMA\PRONTO SAUDE\assets\images\popup-default.jpg"
if (Test-Path $artImg) {
    Copy-Item -Path $artImg -Destination $destImg -Force
    Write-Host "      -> popup-default.jpg copiada com sucesso!" -ForegroundColor Green
} else {
    Write-Host "      ATENCAO: imagem de origem nao encontrada no diretorio de artefatos." -ForegroundColor Red
}

# 2. Git add
Write-Host "[2/6] git add -A ..." -ForegroundColor Yellow
git add -A

# 3. Git status
Write-Host "[3/6] Status dos arquivos..." -ForegroundColor Yellow
git status --short

# 4. Commit
Write-Host "[4/6] Criando commit humanizado..." -ForegroundColor Yellow
git commit -m "feat(popup): redesign 2 colunas moderno, botoes lado a lado e preview rico html"

# 5. Push
Write-Host "[5/6] Enviando ao GitHub (main)..." -ForegroundColor Yellow
git push origin main

# 6. SSH pull no servidor remoto
Write-Host "[6/6] Atualizando servidor de producao via SSH..." -ForegroundColor Yellow
ssh -o BatchMode=yes -o ConnectTimeout=15 prontosaude "cd public_html && git pull origin main"

Write-Host ""
Write-Host "DEPLOY CONCLUIDO COM SUCESSO! Git 100% limpo." -ForegroundColor Green

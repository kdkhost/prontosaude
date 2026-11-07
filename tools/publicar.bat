@echo off
chcp 65001 >nul 2>&1
set "PROJ=G:\Tudo\MEU-SISTEMA\PRONTO SAUDE"
set "SRC=C:\Users\marce\.gemini\antigravity\brain\1887fbc8-047e-4905-8cad-f800d0d59bad\popup_default_equipe_medica_1794069293695.jpg"
set "DST=%PROJ%\assets\images\popup-default.jpg"

echo ===========================================================
echo  Pronto Saude - Deploy Automatico
echo ===========================================================
echo.

echo [1/5] Copiando imagem medica 600x400 px...
if exist "%SRC%" (
    copy /y "%SRC%" "%DST%"
    echo     OK: popup-default.jpg atualizada!
) else (
    echo     AVISO: arquivo de origem nao encontrado
)

cd /d "%PROJ%"

echo.
echo [2/5] git add...
git add -A

echo.
echo [3/5] git commit...
git commit -m "feat(popup): redesign 2 colunas moderno, botoes lado a lado e preview rico html"

echo.
echo [4/5] git push origin main...
git push origin main

echo.
echo [5/5] ssh pull no servidor remoto...
ssh -o BatchMode=yes -o ConnectTimeout=15 prontosaude "cd public_html && git pull origin main"

echo.
echo ===========================================================
echo  DEPLOY CONCLUIDO!
echo ===========================================================
pause

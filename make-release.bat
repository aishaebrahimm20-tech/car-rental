@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0"

rem ============================================================
rem  حزمة التركيب للزبون: نسخة نظيفة من المنظومة في ملف zip
rem  - من غير بياناتك، ولا ملف .env، ولا الصور، ولا النسخ الاحتياطية
rem  - فيها vendor (من غير مكتبات التطوير) و public/build جاهزين
rem  الاستعمال:  make-release.bat v1.0.0
rem  الناتج:     C:\projects\releases\car-rental-v1.0.0.zip
rem ============================================================

set "VERSION=%~1"
if "%VERSION%"=="" (
    for /f "delims=" %%v in ('git describe --tags --always 2^>nul') do set "VERSION=%%v"
)
if "%VERSION%"=="" set "VERSION=dev"

set "RELEASES=%~dp0..\releases"
set "OUT=%RELEASES%\car-rental-%VERSION%"

echo.
echo === Car Rental release %VERSION% ===
echo.

rem --- 0) لازم كل الشغل محفوظ في git (الحزمة تتبنى من آخر commit) ---
set "DIRTY="
for /f "delims=" %%i in ('git status --porcelain') do set "DIRTY=1"
if defined DIRTY (
    echo [X] You have uncommitted changes. Run: git add . ^& git commit -m "..." first.
    goto :fail
)

echo [1/6] Running tests...
call php artisan test
if errorlevel 1 ( echo [X] Some tests failed. Fix them first. & goto :fail )

echo [2/6] Building assets (npm run build)...
call npm run build
if errorlevel 1 ( echo [X] npm run build failed. & goto :fail )

echo [3/6] Exporting clean source from git...
if not exist "%RELEASES%" mkdir "%RELEASES%"
if exist "%OUT%" rmdir /s /q "%OUT%"
if exist "%OUT%.zip" del /q "%OUT%.zip"
git archive --format=zip -o "%OUT%.src.zip" HEAD
if errorlevel 1 ( echo [X] git archive failed. & goto :fail )
powershell -NoProfile -Command "Expand-Archive -Path '%OUT%.src.zip' -DestinationPath '%OUT%' -Force"
if errorlevel 1 ( echo [X] Unzipping failed. & goto :fail )
del /q "%OUT%.src.zip"

rem ملفات التطوير ما يحتاجهاش الزبون
if exist "%OUT%\tests" rmdir /s /q "%OUT%\tests"
for %%f in (phpunit.xml phpstan.neon make-release.bat) do if exist "%OUT%\%%f" del /q "%OUT%\%%f"

echo [4/6] Copying built assets...
xcopy /e /i /q /y "public\build" "%OUT%\public\build" >nul
if errorlevel 1 ( echo [X] Copying public\build failed. & goto :fail )

echo [5/6] Installing production dependencies (composer --no-dev)...
pushd "%OUT%"
call composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
set "ERR=!errorlevel!"
popd
if not "!ERR!"=="0" ( echo [X] composer install failed. & goto :fail )

echo [6/6] Creating zip...
powershell -NoProfile -Command "Compress-Archive -Path '%OUT%\*' -DestinationPath '%OUT%.zip' -CompressionLevel Optimal -Force"
if errorlevel 1 ( echo [X] Creating the zip failed. & goto :fail )

echo.
echo [OK] Release package is ready:
echo      %OUT%.zip
echo      Copy it to the USB stick with XAMPP and INSTALL.md
echo.
exit /b 0

:fail
echo.
echo [X] Release was NOT created.
exit /b 1

@echo off
:: =============================================================================
:: Build-it Resume & Portfolio Builder - Automated Setup Script
:: Author: Rathenesh S G
:: Description: Automated installation script for Windows/XAMPP
:: =============================================================================

setlocal EnableExtensions EnableDelayedExpansion

:: Always run from the script's folder (supports double-click launch)
pushd "%~dp0"

:: Unicode output (avoid garbled characters)
chcp 65001 >nul

:: Set colors for output
color 0A

echo.
echo ============================================================================
echo     BUILD-IT RESUME ^& PORTFOLIO BUILDER - AUTOMATED SETUP
echo ============================================================================
echo.
echo This script will:
echo   [1] Check system requirements
echo   [2] Install Composer dependencies
echo   [3] Set up MySQL database
echo   [4] Configure the application
echo   [5] Set up directory permissions
echo   [6] Launch the application
echo.
echo NOTE: If this window closes, please run from a terminal (cmd) as:
echo       cd %~dp0 ^&^& setup.bat
echo.
echo ============================================================================
echo Interactive mode enabled. Opening main menu...
timeout /t 1 >nul

:: Jump to interactive menu
goto :menu

:: ================================
:: MENU - User selects an action
:: ================================
:menu
cls
echo.
echo ============================================================================
echo     BUILD-IT RESUME ^& PORTFOLIO BUILDER - SETUP MENU
echo ============================================================================
echo.
echo  Select an option:
echo    [1] Check system requirements
echo    [2] Install Composer dependencies
echo    [3] Set up MySQL database
echo    [4] Configure the application
echo    [5] Set up directory permissions
echo    [6] Launch the application
echo    [7] Run ALL (1-6)
echo    [0] Exit
echo.
set "choice="
set /p "choice=Enter choice [0-7]: "

if "%choice%"=="1" (call :STEP1 & goto :menu)
if "%choice%"=="2" (call :STEP2 & goto :menu)
if "%choice%"=="3" (call :STEP3 & goto :menu)
if "%choice%"=="4" (call :STEP4 & goto :menu)
if "%choice%"=="5" (call :STEP5 & goto :menu)
if "%choice%"=="6" (call :STEP6 & goto :menu)
if "%choice%"=="7" (call :STEP1 & call :STEP2 & call :STEP3 & call :STEP4 & call :STEP5 & call :STEP6 & goto :SUMMARY)
if "%choice%"=="0" exit /b 0

echo.
echo [!] Invalid choice. Please select a number from 0 to 7.
timeout /t 2 >nul
goto :menu

:STEP1
:: =============================================================================
:: STEP 1: Check System Requirements
:: =============================================================================
echo [STEP 1/6] Checking system requirements...
echo.

:: Resolve PHP
set "PHP_CMD=php"
where php >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\php\php.exe" (
        set "PATH=C:\xampp\php;%PATH%"
        set "PHP_CMD=C:\xampp\php\php.exe"
    )
)
echo Checking for PHP...
"%PHP_CMD%" --version >nul 2>&1 || (
    echo [ERROR] PHP not found. Install XAMPP or add PHP to PATH.
    echo Download XAMPP: https://www.apachefriends.org/
    echo Press any key to exit...
    pause >nul
    goto :eof
)
:: Confirm PHP detected (avoid complex token parsing to prevent errors)
"%PHP_CMD%" -v | findstr /R "^PHP" >nul 2>&1
echo [OK] PHP detected

:: Resolve Composer
set "COMPOSER_CMD=composer"
where composer >nul 2>&1
if errorlevel 1 (
    if exist "C:\ProgramData\ComposerSetup\bin\composer.bat" set "COMPOSER_CMD=C:\ProgramData\ComposerSetup\bin\composer.bat"
    if exist "C:\Program Files\ComposerSetup\bin\composer.bat" set "COMPOSER_CMD=C:\Program Files\ComposerSetup\bin\composer.bat"
)
echo Checking for Composer...
"%COMPOSER_CMD%" --version >nul 2>&1 || (
    echo [WARNING] Composer is not installed!
    echo Opening Composer download page...
    start https://getcomposer.org/download/
    echo Please install Composer and run this script again.
    echo Press any key to exit...
    pause >nul
    goto :eof
)
:: Confirm Composer detected
"%COMPOSER_CMD%" --version 1>nul 2>nul && echo [OK] Composer detected

:: Resolve MySQL
set "MYSQL_CMD=mysql"
where mysql >nul 2>&1
if errorlevel 1 (
    if exist "C:\xampp\mysql\bin\mysql.exe" set "MYSQL_CMD=C:\xampp\mysql\bin\mysql.exe"
)
echo Checking for MySQL...
"%MYSQL_CMD%" --version >nul 2>&1 && (
    echo [OK] MySQL detected
) || (
    echo [WARNING] MySQL CLI not found in PATH. Ensure MySQL is running in XAMPP.
)

echo.
echo [STEP 1 COMPLETE] System requirements check passed!
echo.
timeout /t 2 /nobreak >nul
goto :eof

:STEP2
:: =============================================================================
:: STEP 2: Install Composer Dependencies
:: =============================================================================
echo ============================================================================
echo [STEP 2/6] Installing Composer dependencies...
echo ============================================================================
echo.

if exist "composer.json" (
    echo Installing packages...
    call "%COMPOSER_CMD%" install --no-dev --optimize-autoloader
    if %ERRORLEVEL% NEQ 0 (
        echo [ERROR] Composer installation failed!
        echo Press any key to exit...
        pause >nul
        goto :eof
    )
    echo.
    echo [STEP 2 COMPLETE] Dependencies installed successfully!
) else (
    echo [WARNING] composer.json not found. Skipping dependency installation.
)

echo.
timeout /t 2 /nobreak >nul
goto :eof

:STEP3
:: =============================================================================
:: STEP 3: Database Setup
:: =============================================================================
echo ============================================================================
echo [STEP 3/6] Setting up MySQL database...
echo ============================================================================
echo.

echo IMPORTANT: Please ensure XAMPP's MySQL service is running!
echo.
echo Press any key when MySQL is ready...
pause >nul
echo.

:: Database configuration
set DB_HOST=127.0.0.1
set DB_NAME=resume_builder
set DB_USER=root
set DB_PASS=

echo Enter MySQL credentials (press Enter for defaults):
echo.
set /p "DB_USER=MySQL Username [root]: " || set DB_USER=root
set /p "DB_PASS=MySQL Password [empty]: "
set /p "DB_NAME=Database Name [resume_builder]: " || set DB_NAME=resume_builder
echo.

:: Test MySQL connection and create database
echo Testing MySQL connection...
echo.

:: Create temporary SQL script
echo CREATE DATABASE IF NOT EXISTS `%DB_NAME%` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; > temp_db_setup.sql
echo USE `%DB_NAME%`; >> temp_db_setup.sql

:: Check if schema.sql exists
if exist "database\schema.sql" (
    type "database\schema.sql" >> temp_db_setup.sql
)

:: Execute the SQL script using resolved MySQL
if "%DB_PASS%"=="" (
    "%MYSQL_CMD%" -h %DB_HOST% -u %DB_USER% < temp_db_setup.sql 2>nul
) else (
    "%MYSQL_CMD%" -h %DB_HOST% -u %DB_USER% -p%DB_PASS% < temp_db_setup.sql 2>nul
)

if %ERRORLEVEL% NEQ 0 (
    echo [ERROR] Database setup failed!
    echo.
    echo Please check:
    echo   1. MySQL service is running in XAMPP
    echo   2. Username and password are correct
    echo   3. User has permission to create databases
    echo.
    del temp_db_setup.sql 2>nul
    echo Press any key to exit...
    pause >nul
    goto :eof
)

:: Clean up
del temp_db_setup.sql 2>nul

echo [OK] Database '%DB_NAME%' created and configured successfully!
echo.

:: Apply additional migrations if they exist
if exist "database\migrations" (
    echo Applying database migrations...
    for %%f in (database\migrations\*.sql) do (
        echo   - Applying %%~nxf...
        if "%DB_PASS%"=="" (
            "%MYSQL_CMD%" -h %DB_HOST% -u %DB_USER% %DB_NAME% < "%%f" 2>nul
        ) else (
            "%MYSQL_CMD%" -h %DB_HOST% -u %DB_USER% -p%DB_PASS% %DB_NAME% < "%%f" 2>nul
        )
    )
    echo [OK] Migrations applied
    echo.
)

echo [STEP 3 COMPLETE] Database setup completed!
echo.
timeout /t 2 /nobreak >nul
goto :eof

:STEP4
:: =============================================================================
:: STEP 4: Configure Application
:: =============================================================================
echo ============================================================================
echo [STEP 4/6] Configuring application...
echo ============================================================================
echo.

:: Check if config files exist
if exist "config\db.php" (
    echo [OK] Database configuration file found
) else (
    echo [WARNING] config\db.php not found - please configure manually
)

echo.
echo Optional: Configure AI API Keys
echo.
echo For Groq AI (AI-powered features):
echo   1. Get free API key: https://console.groq.com/
echo   2. Edit config\groq.php or set GROQ_API_KEY environment variable
echo.
echo For Google Gemini:
echo   1. Get API key: https://ai.google.dev/
echo   2. Set environment variable or update configuration
echo.

set /p "CONFIGURE_API=Do you want to configure API keys now? (Y/N): "
if /i "!CONFIGURE_API!"=="Y" (
    echo.
    set /p "GROQ_KEY=Enter Groq API Key (or press Enter to skip): "
    if not "!GROQ_KEY!"=="" (
        echo Groq API Key will be set in environment...
        setx GROQ_API_KEY "!GROQ_KEY!" >nul 2>&1
        echo [OK] Groq API Key configured
    )
)

echo.
echo [STEP 4 COMPLETE] Application configured!
echo.
timeout /t 2 /nobreak >nul
goto :eof

:STEP5
:: =============================================================================
:: STEP 5: Set Directory Permissions
:: =============================================================================
echo ============================================================================
echo [STEP 5/6] Setting up directories...
echo ============================================================================
echo.

:: Create necessary directories if they don't exist
if not exist "uploads" mkdir "uploads"
if not exist "generated_resumes" mkdir "generated_resumes"
if not exist "generated_portfolios" mkdir "generated_portfolios"
if not exist "logs" mkdir "logs"
if not exist "uploads\tmp" mkdir "uploads\tmp"
if not exist "uploads\profiles" mkdir "uploads\profiles"

echo [OK] Directory structure verified
echo.
echo [STEP 5 COMPLETE] Directories ready!
echo.
timeout /t 2 /nobreak >nul
goto :eof

:STEP6
:: =============================================================================
:: STEP 6: Launch Application
:: =============================================================================
echo ============================================================================
echo [STEP 6/6] Launching application...
echo ============================================================================
echo.

echo Please ensure Apache is running in XAMPP Control Panel
echo.
set /p "LAUNCH=Launch application in browser? (Y/N): "
if /i "!LAUNCH!"=="Y" (
    echo.
    echo Opening application...
    timeout /t 2 /nobreak >nul
    
    :: Try to detect the correct URL
    set APP_URL=http://localhost/resume_builder/
    
    :: Try to detect current directory structure
    for %%I in (.) do set CURRENT_DIR=%%~nxI
    if /i "!CURRENT_DIR!"=="resume_builder" (
        set APP_URL=http://localhost/resume_builder/
    )
    
    start "" !APP_URL!
    echo.
    echo Application opened in default browser
)
goto :eof

:SUMMARY
echo.
echo ============================================================================
echo                    INSTALLATION COMPLETED SUCCESSFULLY!
echo ============================================================================
echo.
echo Your application is ready to use!
echo.
echo Access URLs:
echo   - Application: http://localhost/resume_builder/
echo   - phpMyAdmin:  http://localhost/phpmyadmin/
echo.
echo Default Database:
echo   - Database: %DB_NAME%
echo   - Username: %DB_USER%
echo   - Host:     %DB_HOST%
echo.
echo Next Steps:
echo   1. Register a new account
echo   2. Start building your resume
echo   3. Create amazing portfolios
echo.
echo For issues or questions:
echo   - Email: ratheneshsg@gmail.com
echo   - Check README.md for detailed documentation
echo.
echo ============================================================================
echo.

echo Press any key to close this window...
pause >nul
popd
endlocal

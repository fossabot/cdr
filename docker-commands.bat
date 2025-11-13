@echo off
setlocal enabledelayedexpansion

:: Load environment variables from .env file
if exist .env (
    for /F "tokens=*" %%i in (.env) do set %%i
)

:: Set default values
if not defined CONTAINER_PHP set CONTAINER_PHP=%APP_NAME%_web
if not defined CONTAINER_REDIS set CONTAINER_REDIS=%APP_NAME%_redis_cache

:: Help function
:help
echo Available commands:
echo   help                 Display this help message
echo   docker-build         Build docker services
echo   start                Start docker services
echo   restart              Restart docker services
echo   stop                 Stop docker services
echo   status               Show status of docker services
echo   cli                  Enter PHP container shell
echo   logs                 Show logs of all services
echo   composer             Run Composer command in PHP container
echo   laminas              Run Laminas command in PHP container
echo   clear-config-cache   Clear Laminas config cache
echo   clear-redis-cache    Clear Redis cache
echo   clear-all-cache      Clear all caches (Laminas config and Redis)
goto :eof

:: Main logic
if "%1"=="" goto help
if "%1"=="help" goto help

if "%1"=="docker-build" (
    echo Building docker services...
    docker-compose build
    goto :eof
)

if "%1"=="start" (
    echo Starting docker services...
    docker-compose up -d
    goto :eof
)

if "%1"=="restart" (
    echo Restarting docker services...
    docker-compose restart
    goto :eof
)

if "%1"=="stop" (
    echo Stopping docker services...
    docker-compose down
    goto :eof
)

if "%1"=="status" (
    docker-compose ps
    goto :eof
)

if "%1"=="cli" (
    echo Entering PHP container...
    docker exec -it %CONTAINER_PHP% sh
    goto :eof
)

if "%1"=="logs" (
    docker-compose logs
    goto :eof
)

if "%1"=="composer" (
    docker exec -it %CONTAINER_PHP% composer %2 %3 %4 %5 %6 %7 %8 %9
    goto :eof
)

if "%1"=="laminas" (
    docker exec -it %CONTAINER_PHP% php vendor/bin/laminas %2 %3 %4 %5 %6 %7 %8 %9
    goto :eof
)

if "%1"=="clear-config-cache" (
    echo Clearing Laminas config cache...
    docker exec -it %CONTAINER_PHP% composer clear-config-cache
    echo Config cache cleared
    goto :eof
)

if "%1"=="clear-redis-cache" (
    echo Clearing Redis cache...
    docker exec -it %CONTAINER_REDIS% redis-cli FLUSHALL
    echo Redis cache cleared
    goto :eof
)

if "%1"=="clear-all-cache" (
    call :clear-config-cache
    call :clear-redis-cache
    echo All caches cleared
    goto :eof
)

echo Unknown command. Use 'help' to see available commands.
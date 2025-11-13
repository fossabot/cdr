#!/bin/bash

# Array of directories to check
DIRECTORIES=(
    "/usr/local/DATA"
    "/usr/local/DATA/CDR"
    "/usr/local/DATA/CDR/PGW1"
    "/usr/local/DATA/CDR/PGW2"
    "/usr/local/DATA/FEED"
    "/usr/local/DATA/bin"
    "/home/DATA-CDR"
    "/home/DATA-CDR/PROCESADOS"
    "/tmp/cdr-processing"
    "/var/log/cdr_sync"
)

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to check if running as root
check_root() {
    if [ "$(id -u)" != "0" ]; then
        echo -e "${RED}Este script debe ejecutarse como root${NC}"
        exit 1
    fi
}

# Function to verify and fix permissions
check_and_fix_permissions() {
    local path="$1"
    local issues_found=0

    # Skip if path doesn't exist
    if [ ! -e "$path" ]; then
        echo -e "${YELLOW}Warning: $path no existe. Creándolo...${NC}"
        if [[ "$path" == *.log ]]; then
            touch "$path" || {
                echo -e "${RED}Error: No se pudo crear el archivo $path${NC}"
                return 1
            }
        else
            mkdir -p "$path" || {
                echo -e "${RED}Error: No se pudo crear el directorio $path${NC}"
                return 1
            }
        fi
    }

    # Get current ownership
    current_owner=$(stat -c '%U' "$path")
    current_group=$(stat -c '%G' "$path")
    current_perms=$(stat -c '%a' "$path")

    echo -e "\nVerificando $path:"
    echo "Propietario actual: $current_owner"
    echo "Grupo actual: $current_group"
    echo "Permisos actuales: $current_perms"

    # Check owner
    if [ "$current_owner" != "usrdolphin" ]; then
        echo -e "${YELLOW}Cambiando propietario a usrdolphin${NC}"
        chown usrdolphin "$path"
        issues_found=1
    fi

    # Check group
    if [ "$current_group" != "cdr" ]; then
        echo -e "${YELLOW}Cambiando grupo a cdr${NC}"
        chgrp cdr "$path"
        issues_found=1
    fi

    # Check permissions
    # For directories: 775 (drwxrwxr-x)
    # For files: 664 (rw-rw-r--)
    if [ -d "$path" ]; then
        if [ "$current_perms" != "775" ]; then
            echo -e "${YELLOW}Configurando permisos 775 para el directorio${NC}"
            chmod 775 "$path"
            issues_found=1
        fi
    else
        if [ "$current_perms" != "664" ]; then
            echo -e "${YELLOW}Configurando permisos 664 para el archivo${NC}"
            chmod 664 "$path"
            issues_found=1
        fi
    fi

    # Verify if path is writable by usrdolphin
    if su - usrdolphin -c "test -w '$path'" ; then
        echo -e "${GREEN}✓ $path es escribible por usrdolphin${NC}"
    else
        echo -e "${RED}✗ $path NO es escribible por usrdolphin${NC}"
        issues_found=1
    fi

    # Final status
    if [ $issues_found -eq 0 ]; then
        echo -e "${GREEN}✓ Permisos correctos para $path${NC}"
    else
        echo -e "${YELLOW}Se realizaron cambios en $path${NC}"
    fi

    return $issues_found
}

main() {
    check_root

    echo "Iniciando verificación de permisos..."
    local total_issues=0

    for dir in "${DIRECTORIES[@]}"; do
        check_and_fix_permissions "$dir"
        total_issues=$((total_issues + $?))
    done

    # Special handling for parent directories to ensure proper access
    echo -e "\nVerificando permisos de directorios padres..."
    parent_dirs=(
        "/usr/local"
        "/usr"
        "/home"
    )

    for dir in "${parent_dirs[@]}"; do
        current_perms=$(stat -c '%a' "$dir")
        if [ "$current_perms" != "755" ] && [ "$current_perms" != "775" ]; then
            echo -e "${YELLOW}Ajustando permisos de $dir a 755${NC}"
            chmod 755 "$dir"
            total_issues=$((total_issues + 1))
        fi
    done

    if [ $total_issues -eq 0 ]; then
        echo -e "\n${GREEN}✓ Todos los permisos están correctamente configurados${NC}"
    else
        echo -e "\n${YELLOW}Se realizaron $total_issues cambios en los permisos${NC}"
    fi
}

# Run main function
main
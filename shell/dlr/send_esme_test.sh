#!/bin/bash

# Variables de configuración DLR
DLR_OUTPUT_DIR="/usr/src/core/dlrs"
ZABBIX_LOG="/var/log/esme-zabbix-metrics.log"
ENABLE_CSV_OUTPUT=true
ENABLE_DB_INSERT=true
MIN_DISK_SPACE_MB=500

dest=$1
msisdn=$2
smppid=$3
txt=$4
smsc_id=$5
dlr=$6

echo "TEST2 $dlr $dest $msisdn $smppid $smsc_id" >> /usr/src/core/logs/send_esme.log

host="10.1.129.202"
dbname="dbcdrdolphin"
user="postgres"
pass=""

echo "test $dest $msisdn" >> /usr/src/core/logs/esme.log

# Función para crear directorio DLR si no existe
ensure_dlr_directory() {
    if [ ! -d "$DLR_OUTPUT_DIR" ]; then
        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: Creando directorio DLR: $DLR_OUTPUT_DIR" >> /usr/src/core/logs/esme.log
        mkdir -p "$DLR_OUTPUT_DIR"
        if [ $? -ne 0 ]; then
            echo "$(date '+%Y-%m-%d %H:%M:%S') ERROR: No se pudo crear directorio DLR: $DLR_OUTPUT_DIR" >> /usr/src/core/logs/esme.log
            echo "$(date +%s) esme.dlr.directory.error 1" >> "$ZABBIX_LOG"
            return 1
        fi
    fi
    return 0
}

# Función para verificar espacio en disco
check_disk_space() {
    # Primero asegurar que el directorio existe
    if ! ensure_dlr_directory; then
        return 1
    fi

    local available_mb=$(df "$DLR_OUTPUT_DIR" | awk 'NR==2 {print int($4/1024)}')

    # Enviar métrica a Zabbix
    echo "$(date +%s) esme.disk.available.mb $available_mb" >> "$ZABBIX_LOG"

    if [ "$available_mb" -lt "$MIN_DISK_SPACE_MB" ]; then
        echo "$(date +%s) esme.disk.space.critical 1" >> "$ZABBIX_LOG"
        echo "$(date '+%Y-%m-%d %H:%M:%S') ERROR: Espacio insuficiente. Disponible: ${available_mb}MB, Requerido: ${MIN_DISK_SPACE_MB}MB" >> /usr/src/core/logs/esme.log
        return 1
    else
        echo "$(date +%s) esme.disk.space.critical 0" >> "$ZABBIX_LOG"
        return 0
    fi
}

# Función para escribir DLR a CSV
write_dlr_csv() {
    local origin=$1
    local destination=$2
    local status_id=$3
    local system_id=$4
    local unique_id=$5
    local ope_dest=$6

    if [ "$ENABLE_CSV_OUTPUT" != "true" ]; then
        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: CSV output deshabilitado" >> /usr/src/core/logs/esme.log
        return 0
    fi

    if ! check_disk_space; then
        echo "$(date +%s) esme.dlr.records.skipped 1" >> "$ZABBIX_LOG"
        return 1
    fi

    local CSV_FILENAME="dlr-$(date '+%Y%m%d%H%M').csv"
    local CSV_PATH="$DLR_OUTPUT_DIR/$CSV_FILENAME"

    # Si el archivo no existe, crear con headers
    if [ ! -f "$CSV_PATH" ]; then
        echo "origin,destination,status_id,system_id,unique_id,ope_dest,timestamp" > "$CSV_PATH"
        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: Creado nuevo archivo CSV: $CSV_FILENAME" >> /usr/src/core/logs/esme.log
    fi

    # Escribir registro
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo "$origin,$destination,$status_id,$system_id,$unique_id,$ope_dest,$timestamp" >> "$CSV_PATH"

    if [ $? -eq 0 ]; then
        echo "$(date +%s) esme.dlr.records.written 1" >> "$ZABBIX_LOG"
        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: Registro DLR escrito a CSV: $CSV_FILENAME" >> /usr/src/core/logs/esme.log
        return 0
    else
        echo "$(date +%s) esme.dlr.records.error 1" >> "$ZABBIX_LOG"
        echo "$(date '+%Y-%m-%d %H:%M:%S') ERROR: Fallo al escribir registro DLR a CSV" >> /usr/src/core/logs/esme.log
        return 1
    fi
}

# Función para insertar DLR a base de datos
write_dlr_db() {
    local origin=$1
    local destination=$2
    local status_id=$3
    local system_id=$4
    local unique_id=$5
    local ope_dest=$6

    if [ "$ENABLE_DB_INSERT" != "true" ]; then
        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: DB insert deshabilitado" >> /usr/src/core/logs/esme.log
    else
        local dt=$(date '+%Y-%m-%d %H:%M:%S')

        # Insertar en sms_envios
        PGPASSWORD=$pass psql -h $host -U $user -d $dbname -c \
        "INSERT INTO public.sms_envios (smsc_id, nro_origen, nro_destino, operador_destino, timestamp, unique_id)
        VALUES ('$system_id','$origin', '$destination', '$ope_dest', '$dt', '$unique_id');" 2>/dev/null

        # Insertar en dlr_results (servidor principal)
        PGPASSWORD=$pass psql -h $host -U $user -d $dbname -c \
        "INSERT INTO dlr_results (origin, destination, status_id, system_id, unique_id)
         VALUES ('$origin', '$destination', $status_id, '$system_id', '$unique_id');" 2>/dev/null

        # Insertar en dlr_results (servidor secundario)
        PGPASSWORD=$pass psql -h 10.1.129.201 -U $user -d $dbname -c \
        "INSERT INTO dlr_results (origin, destination, status_id, system_id, unique_id, ope_dest)
         VALUES ('$origin', '$destination', $status_id, '$system_id', '$unique_id', '$ope_dest');" 2>/dev/null

        echo "$(date '+%Y-%m-%d %H:%M:%S') INFO: Registro DLR insertado en BD" >> /usr/src/core/logs/esme.log
    fi

    # Crear archivo CSV SIEMPRE (independientemente de si BD está habilitada o no)
    if ! ensure_dlr_directory; then
        return 1
    fi

    local CSV_FILENAME="dlr-$(date '+%Y%m%d%H%M').csv"
    local CSV_PATH="$DLR_OUTPUT_DIR/$CSV_FILENAME"

    # Si el archivo no existe, crear con headers
    if [ ! -f "$CSV_PATH" ]; then
        echo "origin,destination,status_id,system_id,unique_id,ope_dest,timestamp" > "$CSV_PATH"
    fi

    # Escribir registro
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo "$origin,$destination,$status_id,$system_id,$unique_id,$ope_dest,$timestamp" >> "$CSV_PATH"
}

function urldecode() { : "${*//+/ }"; echo -e "${_//%/\\x}"; }

function urlencode() {
    old_lc_collate=$LC_COLLATE
    LC_COLLATE=C

    local length="${#1}"
    for (( i = 0; i < length; i++ )); do
        local c="${1:$i:1}"
        case $c in
            [a-zA-Z0-9.~_-]) printf '%s' "$c" ;;
            *) printf '%%%02X' "'$c" ;;
        esac
    done

    LC_COLLATE=$old_lc_collate
}

function send_m3ua() {
    txt=$(urldecode "$txt")
    txt=`echo $txt | iconv -f ISO-8859-1 -t utf-8`

    result=`curl -s -G "http://localhost:5557/send_sms?msisdn=$dest&origen=$msisdn" --data-urlencode "text=$txt"`

    if [[ "$result" =~ ^accepted.* ]]; then
        smsid=${result:15}
        /bin/mysql -D smpp_server -e "INSERT INTO id_lookup (smpp_id,sms_id) VALUES ('$smppid','$smsid')"
    fi

    # ✅ CORREGIDO: Generar unique_id con microsegundos
    timestamp=$(date '+%s%6N')
    unique_id="${msisdn}${dest}${timestamp}"

    # Solo insertar en DB, el CSV se crea después
    write_dlr_db "$msisdn" "$dest" "0" "$smsc_id" "$unique_id" "26"

    dt=`date '+%Y-%m-%d %H:%M:%S'`
    echo $dt $dest $msisdn "26" $result "$txt" >> /usr/src/core/logs/esme.log
}

function send_smpp() {
    local network=$1
    u="${txt//+/ }"
    txt=`printf '%b' "${u//%/\\x}"`
    enc=`urlencode "$txt"`
    mask=3
    # ✅ CORREGIDO: Generar unique_id con microsegundos
    timestamp=$(date '+%s%6N')
    unique_id="${msisdn}${dest}${timestamp}"
    url="http://localhost/dlr.php?status_id=%d&destination=%p&origin=%P&smpp_id=%F&reference_number=$unique_id&smsc_id=$smsc_id&original_smpp_id=$smppid"
    encoded_url=`urlencode "$url"`

    # Solo insertar en DB, el CSV se crea después
    write_dlr_db "$msisdn" "$dest" "0" "$smsc_id" "$unique_id" "$network"

    port=0
    case $network in
    20) #"ENTEL"
        port=17002
    ;;
    21) #"CLARO"
        port=15002
    ;;
    22) #"MOVISTAR"
        port=14502
    ;;
    24) #"BITEL"
        port=13002
    ;;
    25) #"INCACEL"
    ;;
    26) #"DOLPHIN"
    ;;
    27) #"CUY"
        port=15002
    ;;
    28) #"INCACEL"
    ;;
    29) #"SUMA"
        port=17002
    ;;
    *) #"ERROR: MSISDN $1 no reconocido"
    ;;
    esac

    result=`curl -s "http://localhost:$port/cgi-bin/sendsms?user=temiandu&pass=t3m1andu&from=$msisdn&to=$dest&text=$enc&dlr-mask=$mask&dlr-url=$encoded_url"`
    dt=`date '+%Y-%m-%d %H:%M:%S'`
    echo $dt $dest $msisdn $network $result $smsc_id "$txt" >> /usr/src/core/logs/send_esme.log
}

# Normalización de números
if [[ "$dest" =~ ^%2B2624.* ]]; then
  dest="%2B"${dest:7}
fi
if [[ "$dest" =~ ^%2B2622.* ]]; then
  dest="%2B"${dest:7}
fi
if [[ "$dest" =~ ^%2B.* ]]; then
  dest=${dest:3}
fi
if [[ "$msisdn" =~ ^%2B.* ]]; then
  msisdn=${msisdn:3}
fi

# Verificar enrutamiento y ejecutar función apropiada
has_route=$(/bin/mysql -N -D smpp_server -e "SELECT COUNT(*) FROM smpp_route WHERE '$dest' REGEXP regex")
if [ "$has_route" -gt 0 ]; then
    # ✅ CORREGIDO: Usar send_m3ua en lugar de send_esme (función inexistente)
    send_m3ua
else
    network=`curl -s "http://172.30.1.250/routepath/v3/operator?number=$dest"`
    if [[ "$network" == "26" ]]; then
        send_m3ua
    else
        send_smpp "$network"
    fi
fi
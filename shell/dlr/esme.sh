#!/bin/bash

dest=$1
msisdn=$2
smppid=$3
txt=$4
smsc_id=$5

# Variables de configuración DLR
DLR_OUTPUT_DIR="/usr/src/core/dlrs"
ZABBIX_LOG="/var/log/esme-zabbix-metrics.log"
ENABLE_CSV_OUTPUT=true
ENABLE_DB_INSERT=false
MIN_DISK_SPACE_MB=500  # Espacio mínimo requerido en MB



host="10.1.129.202"
dbname="dbcdrdolphin"
user="postgres"
pass=""

echo "test $dest $msisdn" >> /usr/src/core/logs/esme.log

# Función para verificar espacio en disco
check_disk_space() {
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

	dt=`date '+%Y-%m-%d %H:%M:%S'`
	echo $dt $dest $msisdn $network $result "$txt">> /usr/src/core/logs/esme.log
}

function send_smpp() {
	local network=$1
	u="${txt//+/ }"
	txt=`printf '%b' "${u//%/\\x}"`
	enc=`urlencode "$txt"`
	mask=3
	timestamp=$(date '+%y%m%d%H%M%S%3N')
	unique_id="${msisdn}${dest}${timestamp}"
	url="http://localhost/dlr.php?status_id=%d&destination=%p&origin=%P&smpp_id=%F&reference_number=$unique_id&smsc_id=$smsc_id&original_smpp_id=$smppid"
	encoded_url=`urlencode "$url"`

	# Escribir a archivo DLR en lugar de insertar directamente en DB
	if [ "$ENABLE_CSV_OUTPUT" = true ]; then
		if check_disk_space; then
			CSV_FILENAME="dlr-$(date '+%Y%m%d%H%M').csv"
			echo "$msisdn,$dest,0,$unique_id,$(date '+%Y/%m/%d %H:%M:%S')" >> "$DLR_OUTPUT_DIR/$CSV_FILENAME"
			echo "$(date +%s) esme.dlr.records.written 1" >> "$ZABBIX_LOG"
		else
			echo "$(date +%s) esme.dlr.records.skipped 1" >> "$ZABBIX_LOG"
		fi
	fi

	# Mantener inserción original como backup si está habilitada
	if [ "$ENABLE_DB_INSERT" = true ]; then
		PGPASSWORD=$pass psql -h $host -U $user -d $dbname -c \
		"INSERT INTO dlr_results (origin, destination, status_id, unique_id)
	 		VALUES ('$msisdn', '$dest', 0, '$unique_id');"
	fi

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
	echo $dt $dest $msisdn $network $result $smsc_id "$txt">> /usr/src/core/logs/esme.log
}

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

network=`curl -s "http://172.30.1.250/routepath/v3/operator?number=$dest"`
if [[ "$network" == "26" ]]; then
  send_m3ua
else
  send_smpp "$network"
fi
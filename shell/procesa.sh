#!/bin/bash

# Configuration variables
DIR="/usr/local/DATA"
DATA="${DIR}/CDR"
OUTDIR="${DIR}/FEED"
ASN2TXT="${DIR}/bin/asn2txt"
FECHA=$(date -d '-0 day' '+%Y%m%d')
PROCESADOS="/home/DATA-CDR/PROCESADOS/${FECHA}"
LOGFILE="/var/log/cdr_sync/cdr-csv-processing.log"
CSVNAME="/tmp/csvname.$$"
ZABBIX_LOG="/var/log/cdr_sync/cdr-csv-zabbix-metrics.log"

# Critical environment variables from original script
export LD_LIBRARY_PATH="/usr/lib:/usr/local/lib:/usr/etc/lib:."
export PATH="/usr/bin:/usr/local/bin:/bin:/usr/local/DATA/bin:."
export OSLICDIR=/usr/local/DATA/bin

# Basic validation thresholds
MIN_CSV_SIZE=100  # bytes
MIN_VALID_LINES=2

# Function for logging
log_message() {
    local level="$1"
    local message="$2"
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    echo "[${timestamp}] [${level}] ${message}" >> "${LOGFILE}"

    # Also print to stderr if error
    if [[ "${level}" == "ERROR" ]]; then
        echo "[${timestamp}] [${level}] ${message}" >&2
    fi
}

# Enhanced Zabbix metrics logging
log_zabbix_metric() {
    local metric_name="$1"
    local value="$2"
    local timestamp=$(date +%s)
    echo "$timestamp cdr.$metric_name $value" >> "${ZABBIX_LOG}"
}

# Process CDR file
process_cdr() {
    local cdr="$1"
    local start_time=$(date +%s)

    # Initial validation
    if [[ ! -f "${cdr}" ]]; then
        log_message "ERROR" "CDR file not found: ${cdr}"
        log_zabbix_metric "process.error" "1"
        return 3
    fi

    log_message "INFO" "Processing CDR file: ${cdr}"

    # Create PROCESADOS directory if it doesn't exist
    mkdir -p "${PROCESADOS}"

    # Convert CDR to CSV using original command structure
    "${ASN2TXT}" "${cdr}" -schema "${DIR}/bin/*.asn1" -in ber -config "${DIR}/bin/asn1config.xml" \
        -decodeheaders ts-32-297 -out csv -prefix -outdir "${OUTDIR}" | fgrep '.csv' > "${CSVNAME}"

    local conversion_status=$?
    if [[ ${conversion_status} -ne 0 ]]; then
        log_message "ERROR" "ASN2TXT conversion failed for: ${cdr}"
        log_zabbix_metric "conversion.error" "1"
        rm -f "${CSVNAME}"
        return 1
    fi

    # Get original CSV name
    local ORIGINALCSV
    ORIGINALCSV=$(cat "${CSVNAME}")
    if [[ -z "${ORIGINALCSV}" ]]; then
        log_message "ERROR" "No CSV file was generated for: ${cdr}"
        log_zabbix_metric "conversion.error" "1"
        rm -f "${CSVNAME}"
        return 1
    fi

    # CSV Repair process from original script
    local CDRFILE
    CDRFILE=$(echo "${ORIGINALCSV}" | awk -F / '{print $NF}' | sed 's/.csv//g')
    local malformed_count
    malformed_count=$(grep -c "^," "${OUTDIR}/${ORIGINALCSV}")

    if [[ ${malformed_count} -gt 0 ]]; then
        log_message "INFO" "Repairing malformed CSV: ${ORIGINALCSV}"
        grep -v "^," "${OUTDIR}/${ORIGINALCSV}" > "${OUTDIR}/${CDRFILE}.repaired.csv"
        mv "${OUTDIR}/${ORIGINALCSV}" ~usrdolphin/ATHONET
        ORIGINALCSV="${CDRFILE}.repaired.csv"
        log_zabbix_metric "csv.repaired" "1"
    fi

    # Basic CSV validation
    if [[ ! -f "${OUTDIR}/${ORIGINALCSV}" ]]; then
        log_message "ERROR" "Generated CSV not found: ${ORIGINALCSV}"
        log_zabbix_metric "validation.error" "1"
        rm -f "${CSVNAME}"
        return 2
    fi

    local file_size
    if [[ "$OSTYPE" == "darwin"* ]]; then
        file_size=$(stat -f%z "${OUTDIR}/${ORIGINALCSV}")
    else
        file_size=$(stat --printf="%s" "${OUTDIR}/${ORIGINALCSV}")
    fi

    if [[ ${file_size} -lt ${MIN_CSV_SIZE} ]]; then
        log_message "ERROR" "Generated CSV too small: ${ORIGINALCSV} (${file_size} bytes)"
        log_zabbix_metric "validation.error" "1"
        rm -f "${CSVNAME}"
        return 2
    fi

    # Count lines in CSV
    local line_count
    line_count=$(wc -l < "${OUTDIR}/${ORIGINALCSV}")
    if [[ ${line_count} -lt ${MIN_VALID_LINES} ]]; then
        log_message "ERROR" "Too few lines in CSV: ${ORIGINALCSV} (${line_count} lines)"
        log_zabbix_metric "validation.error" "1"
        rm -f "${CSVNAME}"
        return 2
    fi

    # Move processed CDR with delay (from original script)
    (
        sleep 2
        if mv "${cdr}" "${PROCESADOS}"; then
            log_message "INFO" "Moved processed file to: ${PROCESADOS}/$(basename "${cdr}")"
        else
            log_message "ERROR" "Failed to move processed file: ${cdr}"
            log_zabbix_metric "move.error" "1"
        fi
    ) &

    # Calculate and log processing time
    local end_time=$(date +%s)
    local processing_time=$((end_time - start_time))
    log_zabbix_metric "processing.time" "${processing_time}"
    log_zabbix_metric "csv.lines" "${line_count}"
    log_zabbix_metric "csv.size" "${file_size}"

    # Output the CSV filename (needed by the calling process)
    echo "${ORIGINALCSV}"

    rm -f "${CSVNAME}"
    return 0
}

# Main execution
main() {
    if [[ -z "$1" ]]; then
        log_message "ERROR" "No CDR file specified"
        echo "Usage: $0 <cdr_file>" >&2
        exit 1
    fi

    # Process file
    process_cdr "$1"
    local status=$?

    # Final status logging
    log_zabbix_metric "final.status" "${status}"

    exit ${status}
}

# Run main function with all arguments
main "$@"
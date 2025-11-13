Aquí está la versión actualizada del archivo **MCPtt-Huawei.md** que refleja los cambios en la estructura de la tabla y el mapeo de campos:

```markdown
# Manual de Configuración: Procesador CDR Huawei MCPtt

## 1. Preparación del Entorno en Rocky Linux 9

### Requisitos previos
```bash
# Actualizar el sistema
sudo dnf update -y

# Instalar dependencias necesarias para el procesamiento de archivos 7z
sudo dnf install -y p7zip p7zip-plugins
```

## 2. Configuración para la Biblioteca Archive7z

```bash
# Dentro del directorio de tu proyecto
composer require gemorroj/archive7z
```

### Verificación de Requisitos
La biblioteca gemorroj/archive7z requiere tener instalado p7zip en el sistema:

```bash
# Verificar que p7zip esté disponible
7z --help
```

## 3. Estructura de Base de Datos PostgreSQL

### Creación del Esquema y Tablas
```sql
-- Crear esquema específico
CREATE SCHEMA mcptt_cdr;

-- Tabla para metadatos de archivos (estructura estandarizada)
CREATE TABLE mcptt_cdr.mcptt_files_metadata (
    id serial4 NOT NULL,
    filename varchar(255) NOT NULL,
    file_date date NOT NULL,
    file_size bigint NOT NULL,
    processed_at timestamp DEFAULT CURRENT_TIMESTAMP NULL,
    status varchar(50) NOT NULL,
    records_total int DEFAULT 0 NULL,
    records_inserted int DEFAULT 0 NULL,
    records_error int DEFAULT 0 NULL,
    processing_time_seconds numeric(10, 2) DEFAULT 0 NULL,
    error_message text NULL,
    md5_hash varchar(32) NULL,
    CONSTRAINT mcptt_files_metadata_pkey PRIMARY KEY (id),
    CONSTRAINT mcptt_files_metadata_filename_key UNIQUE (filename)
);

-- Tabla principal para registros CDR (particionada)
CREATE TABLE mcptt_cdr.mcptt_calls (
    id serial NOT NULL,
    svctype TEXT NOT NULL,
    sessionid TEXT NOT NULL,
    caller TEXT NOT NULL,
    callee TEXT,
    starttime TIMESTAMP WITH TIME ZONE NOT NULL,
    endtime TIMESTAMP WITH TIME ZONE NOT NULL,
    result TEXT,
    cause TEXT,
    callingmsisdn TEXT,
    calledmsisdn TEXT,
    caller_cellid TEXT,
    callee_cellid TEXT,
    subtype TEXT,
    callerroam TEXT,
    calleeroam TEXT,
    jointype TEXT,
    encrypttype INTEGER,
    duration INTERVAL GENERATED ALWAYS AS (endtime - starttime) STORED,
    file_id INTEGER REFERENCES mcptt_cdr.mcptt_files_metadata(id),
    CONSTRAINT mcptt_calls_pkey PRIMARY KEY (id, starttime),
    CONSTRAINT mcptt_calls_unique UNIQUE (sessionid, starttime)
) PARTITION BY RANGE (starttime);
```

### Función para Crear Particiones Automáticamente
```sql
CREATE OR REPLACE FUNCTION mcptt_cdr.create_monthly_partitions(
    start_date_str TEXT, 
    end_date_str TEXT
) RETURNS void AS $$
DECLARE
    partition_name TEXT;
    start_date TIMESTAMP WITH TIME ZONE;
    end_date TIMESTAMP WITH TIME ZONE;
    current_date DATE;
    current_year INT;
    current_month INT;
    end_year INT;
    end_month INT;
BEGIN
    -- Validar formato de fechas (YYYY-MM)
    IF start_date_str !~ '^[0-9]{4}-[0-9]{2}$' OR end_date_str !~ '^[0-9]{4}-[0-9]{2}$' THEN
        RAISE EXCEPTION 'Invalid date format. Please use YYYY-MM format.';
    END IF;
    
    -- Extraer año y mes
    current_year := CAST(split_part(start_date_str, '-', 1) AS INT);
    current_month := CAST(split_part(start_date_str, '-', 2) AS INT);
    end_year := CAST(split_part(end_date_str, '-', 1) AS INT);
    end_month := CAST(split_part(end_date_str, '-', 2) AS INT);
    
    -- Validar rangos de mes
    IF current_month < 1 OR current_month > 12 OR end_month < 1 OR end_month > 12 THEN
        RAISE EXCEPTION 'Month must be between 1 and 12.';
    END IF;
    
    -- Validar que la fecha de inicio no sea posterior a la fecha de fin
    IF current_year > end_year OR (current_year = end_year AND current_month > end_month) THEN
        RAISE EXCEPTION 'Start date cannot be after end date.';
    END IF;
    
    WHILE (current_year < end_year OR (current_year = end_year AND current_month <= end_month)) LOOP
        -- Construir el nombre de la partición
        partition_name := 'mcptt_cdr.mcptt_calls_y' || current_year || 'm' || LPAD(current_month::TEXT, 2, '0');
        
        -- Definir fechas de inicio y fin para la partición
        start_date := make_date(current_year, current_month, 1) AT TIME ZONE 'UTC';
        
        -- Calcular el primer día del siguiente mes
        IF current_month = 12 THEN
            end_date := make_date(current_year + 1, 1, 1) AT TIME ZONE 'UTC';
        ELSE
            end_date := make_date(current_year, current_month + 1, 1) AT TIME ZONE 'UTC';
        END IF;
        
        -- Crear la partición
        EXECUTE format(
            'CREATE TABLE IF NOT EXISTS %s PARTITION OF mcptt_cdr.mcptt_calls FOR VALUES FROM (%L) TO (%L)',
            partition_name,
            start_date,
            end_date
        );

        RAISE NOTICE 'Created partition % for range % to %', 
            partition_name, start_date, end_date;
        
        -- Avanzar al siguiente mes
        IF current_month = 12 THEN
            current_year := current_year + 1;
            current_month := 1;
        ELSE
            current_month := current_month + 1;
        END IF;
    END LOOP;
    
    RAISE NOTICE 'Partitioning complete.';
END;
$$ LANGUAGE plpgsql;
```

### Generar Particiones e Índices
```sql
-- Generar particiones para el año actual y siguiente
SELECT mcptt_cdr.create_monthly_partitions('2024-01', '2025-12');

-- Índices para optimizar consultas
CREATE INDEX idx_mcptt_calls_starttime ON mcptt_cdr.mcptt_calls(starttime);
CREATE INDEX idx_mcptt_calls_sessionid ON mcptt_cdr.mcptt_calls(sessionid);
CREATE INDEX idx_mcptt_calls_caller_cellid ON mcptt_cdr.mcptt_calls(caller_cellid);
CREATE INDEX idx_mcptt_calls_file_id ON mcptt_cdr.mcptt_calls(file_id);
```

## 4. Estructura de Archivos MCPtt

Los archivos MCPtt se encuentran en la ruta:
```
D:\dolphin file\file\CDR_eAPP\YYYYMMDD_CDR_eAPP
```

Con formato:
```
CDR_0_*.csv.7z
```

### Estructura del CSV
Los archivos CSV dentro de los archivos comprimidos 7z contienen los siguientes campos:
- SVCTYPE: Tipo de servicio
- SESSIONID: Identificador único de la sesión
- CALLER: Identificador del usuario que inicia la llamada
- CALLEE: Identificador del destinatario
- STARTTIME: Fecha y hora de inicio
- ENDTIME: Fecha y hora de finalización
- RESULT: Resultado de la llamada
- CAUSE: Causa de finalización
- CALLINGMSISDN: Número de teléfono del iniciador
- CALLEDMSISDN: Número de teléfono del destinatario
- CALLER_CELLID: ID de celda del iniciador
- CALLEE_CELLID: ID de celda del destinatario
- SUBTYPE: Subtipo de la llamada
- CALLERROAM: Indicador de roaming del iniciador
- CALLEEROAM: Indicador de roaming del destinatario
- JOINTYPE: Tipo de unión
- ENCRYPTTYPE: Tipo de encriptación

## 5. Configuración del Procesador

### Archivo de Configuración
El archivo de configuración `huawei_mcptt.local.php` contiene los parámetros necesarios para el funcionamiento del procesador:

```php
<?php
// En config/autoload/huawei_mcptt.local.php

return [
    'mcptt' => [
        'source_directory' => '/var/www/html/data/file/CDR_eAPP',
        'processed_directory' => '/var/www/html/data/file/CDR_eAPP/processed',
        'error_directory' => '/var/www/html/data/file/CDR_eAPP/error',
        'temp_directory' => '/var/www/html/data/temp/mcptt',

        // Configuración para DirectoryScannerTrait
        'file_pattern' => '/^CDR_0_.*\.csv$/',
        'file_date_pattern' => null, // La fecha está en el directorio, no en el archivo
        'directory_pattern' => '/^(\d{8})_CDR_eAPP$/',
        'directory_suffix' => '_CDR_eAPP',
        'scan_date_subdirectories' => true, // Escanear subdirectorios de fecha
        'scan_all_subdirs' => true, // Escanear todos los subdirectorios que coincidan con el patrón
        'archive_pattern' => '/^CDR_0_.*\.csv\.7z$/', // Para extracción de archivos comprimidos

        // Configuración para procesamiento
        'batch_size' => 1000,
        'schema' => 'mcptt_cdr',
        'table' => 'mcptt_calls',
        'metadata_table' => 'mcptt_files_metadata',
        'date_format' => 'Y-m-d H:i:s',
        
        // Mapeo de campos del CSV a columnas en la base de datos (utilizando nombres originales)
        'field_map' => [
            'SESSIONID' => 'sessionid',
            'STARTTIME' => 'starttime',
            'ENDTIME' => 'endtime',
            'CALLER' => 'caller',
            'CALLEE' => 'callee',
            'SVCTYPE' => 'svctype',
            'RESULT' => 'result',
            'CAUSE' => 'cause',
            'CALLINGMSISDN' => 'callingmsisdn',
            'CALLEDMSISDN' => 'calledmsisdn',
            'CALLER_CELLID' => 'caller_cellid',
            'CALLEE_CELLID' => 'callee_cellid',
            'SUBTYPE' => 'subtype',
            'CALLERROAM' => 'callerroam',
            'CALLEEROAM' => 'calleeroam',
            'JOINTYPE' => 'jointype',
            'ENCRYPTTYPE' => 'encrypttype'
        ],
        
        // Campos obligatorios (NOT NULL) en la base de datos
        'required_fields' => [
            'sessionid',
            'svctype',
            'caller',
            'starttime',
            'endtime'
        ]
    ],
    
    // Resto de la configuración...
];
```

## 6. Uso del Comando de Procesamiento

El sistema incluye un comando de consola para procesar los archivos MCPtt. Este comando está disponible a través de la interfaz de línea de comandos de Laminas.

### Opciones del Comando

```bash
vendor/bin/laminas huawei:mcptt:process [opciones]
```

Opciones disponibles:

| Opción | Abreviatura | Descripción | Valor predeterminado |
|--------|-------------|-------------|----------------------|
| --date | -d | Procesar archivos para una fecha específica (formato: YYYYMMDD) | - |
| --file | -f | Procesar un archivo específico | - |
| --scan-days | -s | Número de días atrás para escanear archivos pendientes | 7 |
| --force | - | Forzar procesamiento aunque los archivos ya hayan sido procesados | false |

### Ejemplos de Uso

Procesar todos los archivos pendientes de los últimos 7 días:
```bash
vendor/bin/laminas huawei:mcptt:process
```

Procesar archivos de una fecha específica:
```bash
vendor/bin/laminas huawei:mcptt:process --date 20240315
# o usando la forma abreviada
vendor/bin/laminas huawei:mcptt:process -d 20240315
```

Procesar un archivo específico:
```bash
vendor/bin/laminas huawei:mcptt:process --file /var/www/html/data/file/CDR_eAPP/20240315_CDR_eAPP/CDR_0_12345.csv.7z
# o usando la forma abreviada
vendor/bin/laminas huawei:mcptt:process -f /ruta/al/archivo.csv.7z
```

Escanear los últimos 30 días:
```bash
vendor/bin/laminas huawei:mcptt:process --scan-days 30
# o usando la forma abreviada
vendor/bin/laminas huawei:mcptt:process -s 30
```

Forzar el reprocesamiento de archivos:
```bash
vendor/bin/laminas huawei:mcptt:process --force
# o combinado con otras opciones
vendor/bin/laminas huawei:mcptt:process -d 20240315 --force
```

### Configuración en Cron

Para ejecutar automáticamente el procesamiento, puede configurarse una tarea cron:

```bash
# Ejemplo: Procesar archivos cada hora
0 * * * * cd /ruta/al/proyecto && /usr/bin/php vendor/bin/laminas huawei:mcptt:process >> /var/log/mcptt_processor.log 2>&1
```

## 7. Consultas Útiles

### Verificar Procesamiento de Archivos
```sql
SELECT 
    TO_CHAR(file_date, 'YYYY-MM-DD') AS fecha,
    COUNT(*) AS total_archivos,
    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS exitosos,
    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS errores,
    SUM(records_total) AS registros_totales,
    SUM(records_inserted) AS registros_insertados
FROM mcptt_cdr.mcptt_files_metadata
GROUP BY fecha
ORDER BY fecha DESC;
```

### Consultar Llamadas por Fecha
```sql
SELECT 
    DATE_TRUNC('day', starttime) AS fecha,
    COUNT(*) AS total_llamadas,
    COUNT(DISTINCT caller) AS usuarios_unicos,
    AVG(EXTRACT(EPOCH FROM duration)) AS duracion_promedio_segundos
FROM mcptt_cdr.mcptt_calls
WHERE starttime BETWEEN '2024-03-01' AND '2024-03-31'
GROUP BY fecha
ORDER BY fecha DESC;
```

### Consultar Llamadas por Celda
```sql
SELECT 
    caller_cellid,
    COUNT(*) AS total_llamadas,
    COUNT(DISTINCT caller) AS usuarios_unicos
FROM mcptt_cdr.mcptt_calls
WHERE starttime BETWEEN '2024-03-01' AND '2024-03-31'
GROUP BY caller_cellid
ORDER BY total_llamadas DESC
LIMIT 20;
```

## 8. Solución de Problemas Comunes

### Error de Partición
Si encuentras errores relacionados con particiones faltantes, puedes crear manualmente las particiones para los meses requeridos:

```sql
SELECT mcptt_cdr.create_monthly_partitions('2024-01', '2024-12');
```

### Archivos No Procesados
Si algunos archivos no se procesan correctamente:

1. Verifica que el formato del archivo siga el patrón esperado
2. Comprueba los permisos de los directorios
3. Revisa los logs en `/var/log/mcptt_processor.log`
4. Usa la opción `--force` para reprocesar archivos específicos

### Problemas con Fechas
Si hay problemas con la conversión de fechas:

1. Verifica el formato de fechas en los archivos CSV
2. Comprueba la zona horaria configurada en el sistema
3. Asegúrate de que las fechas están en un formato compatible con PostgreSQL

## 9. Integración con Zabbix

El procesador MCPtt está configurado para enviar métricas a Zabbix para su monitoreo. Las métricas incluyen:

- Cantidad de archivos procesados
- Tasa de éxito/error
- Tiempo de procesamiento
- Cantidad de registros insertados

Las alertas se configuran en Zabbix para notificar sobre:

- Errores de procesamiento
- Tiempos de procesamiento anormales
- Ausencia de archivos en períodos esperados

## 10. Historial de Cambios

- **2.0.0** (Marzo 2025):
    - Actualizada estructura de tabla para usar nombres de campos originales del CSV
    - Mejora en el mapeo de campos utilizando configuración en lugar de código duro
    - Optimización del procesamiento con transacciones más eficientes
    - Duración ahora calculada automáticamente como columna generada

- **1.0.0** (Febrero 2025):
    - Versión inicial del procesador
```
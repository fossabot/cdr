# Manual de Uso: Procesador de Alertas OSS Huawei

## Introducción

El Procesador de Alertas OSS Huawei es una herramienta diseñada para importar automáticamente archivos CSV de alertas generados por equipos Huawei a una base de datos PostgreSQL. Este procesador permite el análisis histórico, generación de informes y monitoreo de las alertas del sistema.

## Requisitos del Sistema

- PHP 8.3 o superior
- PostgreSQL 15 o superior
- Laminas/Mezzio Framework
- Extensiones PHP: pcntl, pdo_pgsql

## Configuración

La configuración del procesador se encuentra en el archivo:
```
config/autoload/huawei_oss.global.php
```

### Parámetros de Configuración

| Parámetro | Descripción | Valor Por Defecto |
|-----------|-------------|-------------------|
| `source_directory` | Directorio donde se encuentran los archivos de alertas | `/var/www/html/data/file/OSS_Huawei` |
| `processed_directory` | Directorio donde se mueven los archivos procesados | `/var/www/html/data/file/OSS_Huawei/processed` |
| `error_directory` | Directorio donde se mueven los archivos con errores | `/var/www/html/data/file/OSS_Huawei/error` |
| `file_pattern` | Patrón para identificar archivos a procesar | `/^\d{8}_OSS_Huawei\.csv$/` |
| `file_date_pattern` | Patrón para extraer la fecha del nombre del archivo | `/^(\d{8})_OSS_Huawei\.csv$/` |
| `directory_pattern` | Patrón para identificar directorios por fecha | `null` |
| `directory_suffix` | Sufijo para directorios por fecha | `''` |
| `scan_date_subdirectories` | Indica si se deben escanear subdirectorios por fecha | `false` |
| `scan_all_subdirs` | Indica si se deben escanear todos los subdirectorios | `false` |
| `batch_size` | Número de registros a insertar por lote | 500 |
| `schema` | Esquema de la base de datos | `huawei_oss` |
| `table` | Tabla principal para alertas | `alerts` |
| `metadata_table` | Tabla para metadata de archivos | `metadata_files` |
| `date_format` | Formato de fecha para la base de datos | `Y-m-d H:i:s` |

## Estructura de Directorios

El sistema espera los archivos en la siguiente estructura:
```
/var/www/html/data/file/OSS_Huawei/
├── 20241001_OSS_Huawei.csv
├── 20241002_OSS_Huawei.csv
├── processed/
└── error/
```

## Ejecución del Procesador

### Ejecución Básica (Escaneo de Archivos Pendientes)

Para procesar todos los archivos pendientes de los últimos 7 días:
```bash
vendor/bin/laminas huawei:oss:process
```

### Escanear Archivos Pendientes con Rango Personalizado

Para escanear y procesar archivos pendientes en un rango específico de días:
```bash
vendor/bin/laminas huawei:oss:process --scan-days=30
```

### Procesar Archivos de una Fecha Específica

```bash
vendor/bin/laminas huawei:oss:process --date=YYYYMMDD
```

Ejemplo:
```bash
vendor/bin/laminas huawei:oss:process --date=20241001
```

### Procesar un Archivo Específico

```bash
vendor/bin/laminas huawei:oss:process --file=/ruta/completa/al/archivo.csv
```

### Forzar Reprocesamiento de Archivos

Para procesar nuevamente archivos ya procesados:
```bash
vendor/bin/laminas huawei:oss:process --force
```

Este parámetro puede combinarse con otras opciones:
```bash
vendor/bin/laminas huawei:oss:process --date=20241001 --force
vendor/bin/laminas huawei:oss:process --scan-days=90 --force
```

## Tablas de Base de Datos

El procesador utiliza dos tablas principales:

### huawei_oss.alerts

Tabla particionada por mes que almacena todas las alertas. Los campos principales incluyen:

- `id`: Identificador único
- `processing_flag`: Estado del procesamiento
- `severity`: Severidad de la alerta
- `alarm_id`: ID de la alarma
- `name`: Nombre de la alarma
- `occurred_on`: Fecha y hora en que ocurrió (utilizada para particionamiento)
- `cleared_on`: Fecha y hora en que se resolvió
- `source_file`: Archivo fuente del que se extrajo la alerta

### huawei_oss.metadata_files

Tabla que registra información sobre cada archivo procesado:

- `id`: Identificador único
- `filename`: Nombre del archivo
- `file_date`: Fecha del archivo
- `file_size`: Tamaño en bytes
- `processed_at`: Fecha y hora de procesamiento
- `status`: Estado ('success', 'error')
- `records_total`: Total de registros en el archivo
- `records_inserted`: Registros insertados exitosamente
- `records_error`: Registros con error
- `processing_time_seconds`: Tiempo de procesamiento
- `error_message`: Mensaje de error (si aplica)
- `md5_hash`: Hash MD5 del archivo

## Registros y Monitoreo

### Archivos de Log

Los logs del procesador se almacenan en:
```
/var/www/html/data/logs/oss_huawei_processor.log
```

### Integración con Zabbix

El procesador envía métricas a Zabbix para monitoreo, incluyendo:
- Archivos procesados
- Registros insertados
- Errores encontrados
- Tiempo de procesamiento

Los logs específicos para Zabbix se encuentran en:
```
/var/www/html/data/logs/zabbix_metrics.log
```

## Mantenimiento

### Verificación de Estado

Para verificar el estado del procesamiento, consultar la tabla de metadata:

```sql
SELECT 
    TO_CHAR(file_date, 'YYYY-MM-DD') AS fecha,
    COUNT(*) AS total_archivos,
    SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS exitosos,
    SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) AS errores,
    SUM(records_total) AS registros_totales,
    SUM(records_inserted) AS registros_insertados
FROM huawei_oss.metadata_files
GROUP BY fecha
ORDER BY fecha DESC;
```

### Reprocesamiento de Archivos

#### Usando la opción --force

La forma recomendada para reprocesar archivos es utilizar la opción `--force`:

```bash
# Reprocesar archivos de una fecha específica
vendor/bin/laminas huawei:oss:process --date=20241001 --force

# Reprocesar un archivo específico
vendor/bin/laminas huawei:oss:process --file=/ruta/al/archivo.csv --force

# Reprocesar todos los archivos de los últimos 30 días
vendor/bin/laminas huawei:oss:process --scan-days=30 --force
```

#### Reprocesamiento manual de archivos con error

Alternativamente, para reprocesar archivos con error manualmente:

1. Identificar los archivos con error:
   ```sql
   SELECT filename FROM huawei_oss.metadata_files WHERE status = 'error';
   ```

2. Mover los archivos de la carpeta `error` a la carpeta original.

3. Actualizar el estado en la tabla de metadata:
   ```sql
   DELETE FROM huawei_oss.metadata_files WHERE filename = 'nombre_archivo.csv';
   ```

4. Ejecutar el procesador nuevamente.

## Configuración Recomendada para Cron

Para automatizar el procesamiento, se recomienda agregar la siguiente tarea a crontab:

```
# Procesar archivos pendientes a las 3:00 AM diariamente
0 3 * * * www-data /usr/bin/php /var/www/html/vendor/bin/laminas huawei:oss:process --scan-days=2 >> /var/log/huawei-oss-process.log 2>&1
```

## Solución de Problemas Comunes

### Archivo No Procesado

**Síntoma**: El archivo no aparece en la tabla de metadata.

**Solución**:
1. Verificar que el nombre del archivo siga el patrón correcto (YYYYMMDD_OSS_Huawei.csv)
2. Comprobar permisos de lectura en el archivo
3. Revisar los logs para errores específicos
4. Ejecutar el procesador con verbosidad aumentada: `--verbose`

### Error de Formato de Fecha

**Síntoma**: Error "invalid input syntax for type timestamp".

**Solución**:
1. Verificar el formato de las fechas en el archivo CSV
2. El procesador automáticamente asigna la fecha del archivo para campos vacíos de `occurred_on`

### Error de Inserción

**Síntoma**: El archivo se mueve a la carpeta de errores.

**Solución**:
1. Revisar el mensaje de error en la tabla de metadata
2. Verificar que el archivo CSV tenga todos los encabezados esperados
3. Comprobar que las particiones de la tabla existan para el período correspondiente
4. Verificar si hay problemas con el espacio en disco o conexión a la base de datos

### Archivos No Escaneados

**Síntoma**: Los archivos no se detectan automáticamente.

**Solución**:
1. Verificar que los archivos sigan el patrón configurado en `file_pattern`
2. Comprobar que la configuración de escaneo de directorios es correcta
3. Usar el parámetro `--scan-days` con un valor mayor para ampliar el rango de escaneo

## Contacto y Soporte

Para asistencia con el Procesador de Alertas OSS Huawei, contactar al equipo de soporte en:
- Correo: soporte@empresa.com
- Ticket: sistema-tickets.empresa.com/nuevo

## Historial de Versiones

- **1.1.0** (Marzo 2025):
   - Integración de DirectoryScannerTrait para escaneo automático de archivos pendientes
   - Nueva opción `--scan-days` para personalizar el rango de escaneo
   - Nueva opción `--force` para reprocesamiento de archivos
   - Mejoras en el manejo de errores y registro de metadatos

- **1.0.0** (Febrero 2025):
   - Versión inicial del procesador
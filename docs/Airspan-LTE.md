# Manual de Uso: Procesador de CDR Airspan LTE (Actualizado 2025)

## Introducción

El Procesador de CDR Airspan LTE es una herramienta especializada para importar automáticamente archivos CSV de estadísticas de tráfico generados por equipos Airspan a una base de datos PostgreSQL. Este procesador permite el análisis histórico de tráfico, generación de reportes para el MTC y monitoreo del rendimiento de la red LTE.

La versión actualizada incluye soporte completo para todos los campos presentes en los archivos CSV (49 campos en RB Stats y 97 campos en RB Per QCI Stats), mejorando la precisión y completitud de los datos almacenados.

## Requisitos del Sistema

- PHP 8.3 o superior
- PostgreSQL 15 o superior
- Laminas/Mezzio Framework
- Extensiones PHP: pcntl, pdo_pgsql, zip
- Espacio en disco suficiente para archivos temporales durante la extracción

## Arquitectura del Sistema

El sistema se compone de:

1. **Base de datos PostgreSQL**: Esquemas y tablas particionadas para almacenar los datos
2. **Servicio Procesador**: Encargado de extraer, transformar y cargar los datos
3. **Comando CLI**: Interfaz para ejecutar el procesamiento desde la línea de comandos
4. **Sistema de Logs**: Registro detallado de actividades y errores
5. **Integración con Zabbix**: Métricas en tiempo real para monitoreo

## Configuración

La configuración del procesador se encuentra en el archivo:
```
config/autoload/airspan_lte.global.php
```

### Parámetros de Configuración Principales

| Parámetro | Descripción | Valor Por Defecto |
|-----------|-------------|-------------------|
| `source_directory` | Directorio donde se encuentran los archivos KPI | `/var/www/html/data/file/KPI_Airspan/Stats` |
| `processed_directory` | Directorio donde se mueven los archivos procesados | `/var/www/html/data/file/KPI_Airspan/processed` |
| `error_directory` | Directorio donde se mueven los archivos con errores | `/var/www/html/data/file/KPI_Airspan/error` |
| `temp_directory` | Directorio temporal para extracción de archivos | `/var/www/html/data/file/temp/airspan` |
| `file_pattern` | Patrón para identificar archivos a procesar | `/^VS-NETSPAN_Stats_\d{8}_\d{4}_\d{4}\.zip$/` |
| `directory_pattern` | Patrón para identificar directorios por fecha | `/^(\d{8})_kpi_airspan$/` |
| `directory_suffix` | Sufijo para directorios por fecha | `_kpi_airspan` |
| `batch_size` | Número de registros a insertar por lote | 1000 |
| `schema` | Esquema de la base de datos | `airspan_lte` |
| `metadata_table` | Tabla para metadata de archivos | `metadata_files` |

### Configuración para extracción de ZIP

```php
'zip_settings' => [
    'max_depth' => 5,          // Profundidad máxima de recursión para ZIP anidados
    'csv_patterns' => [        // Patrones para filtrar CSV a procesar
        'vLteRbStatsCsv_',     // Archivos de estadísticas RB
        'vLteRbPerQciStatsCsv_' // Archivos de estadísticas RB por QCI
    ]
]
```

## Estructura de Directorios

El sistema espera los archivos en la siguiente estructura:
```
/var/www/html/data/file/KPI_Airspan/Stats/
├── 20250320_kpi_airspan/
│   ├── VS-NETSPAN_Stats_20250320_0000_0030.zip
│   ├── VS-NETSPAN_Stats_20250320_0030_0100.zip
│   └── ...
├── 20250321_kpi_airspan/
│   ├── VS-NETSPAN_Stats_20250321_0000_0030.zip
│   ├── VS-NETSPAN_Stats_20250321_0030_0100.zip
│   └── ...
├── processed/
└── error/
```

## Tablas de Base de Datos

### airspan_lte.metadata_files

Tabla que registra información sobre cada archivo procesado:
- `id`: Identificador único
- `filename`: Nombre del archivo (incluye directorio de fecha)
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

### airspan_lte.rb_stats

Tabla particionada para estadísticas RB que incluye 49 campos:
- Campos básicos (bsname, softwareversion, cellnumber, etc.)
- Campos de capacidad DL/UL (drbdlthcapacityavg, drbulthcapacityavg, etc.)
- Campos de rendimiento (dlrlcthroughputtotal, ulrlcthroughputtotal, etc.)
- Campos de usuario (uescheddlavg, ueschedulavg, etc.)

### airspan_lte.rb_per_qci_stats

Tabla particionada para estadísticas RB por QCI que incluye 97 campos:
- Campos básicos (bsname, softwareversion, cellnumber, qciindex, etc.)
- Campos PDCP (pdcpsdubiteratedlavg, pdcpsdubitrateuljavg, etc.)
- Campos de handover (hointerenbintrafreqattempts, hointraenbintrafreqattempts, etc.)
- Campos de throughput por QCI (dlrlcthroughputperqci, ulrlcthroughputperqci, etc.)

## Ejecución del Procesador

### Opciones del Comando CLI

```bash
vendor/bin/laminas airspan:lte:process [opciones]
```

| Opción | Abreviatura | Descripción | Valor predeterminado |
|--------|-------------|-------------|----------------------|
| --date | -d | Procesar archivos para una fecha específica (formato: YYYYMMDD) | - |
| --file | -f | Procesar un archivo específico | - |
| --scan-days | -s | Número de días atrás para escanear archivos pendientes | 7 |
| --force | - | Forzar procesamiento aunque los archivos ya hayan sido procesados | false |

### Ejemplos de Uso

Procesar todos los archivos pendientes de los últimos 7 días:
```bash
vendor/bin/laminas airspan:lte:process
```

Procesar archivos de una fecha específica:
```bash
vendor/bin/laminas airspan:lte:process --date=20250320
```

Procesar un archivo específico:
```bash
vendor/bin/laminas airspan:lte:process --file=/var/www/html/data/file/KPI_Airspan/Stats/20250320_kpi_airspan/VS-NETSPAN_Stats_20250320_0000_0030.zip
```

Escanear los últimos 30 días:
```bash
vendor/bin/laminas airspan:lte:process --scan-days=30
```

Forzar el reprocesamiento de archivos:
```bash
vendor/bin/laminas airspan:lte:process --date=20250320 --force
```

## Características del Procesamiento

### Extracción y Procesamiento de ZIP Anidados

El procesador realiza:
1. Extracción del ZIP principal (`VS-NETSPAN_Stats_*.zip`) a un directorio temporal
2. Búsqueda y extracción de ZIP secundarios internos
3. Identificación y procesamiento de archivos CSV específicos
4. Limpieza automática de archivos temporales

### Tratamiento de Datos

- **Clasificación de campos por tipo**: Cada campo se clasifica como numeric, integer, string o timestamp
- **Conversión de tipos**: Cada valor se convierte automáticamente al tipo adecuado
- **Manejo de valores especiales**: Valores como `NIL`, `NaN` o vacíos se convierten apropiadamente
- **Sanitización de strings**: Para evitar problemas con caracteres especiales

### Procesamiento por Lotes

- Los registros se insertan en lotes para mejor rendimiento (`batch_size` configurable)
- Si la inserción por lotes falla, se realiza inserción individual con manejo de errores
- Las transacciones garantizan la integridad de los datos

### Particionamiento Automático

El sistema verifica y crea automáticamente particiones mensuales para:
- `airspan_lte.rb_stats_y[AÑO]m[MES]`
- `airspan_lte.rb_per_qci_stats_y[AÑO]m[MES]`

## Procesamiento de Todos los Campos

Esta versión actualizada garantiza que **todos los campos** presentes en los archivos CSV sean procesados y almacenados correctamente:

- **vLteRbStatsCsv_***: 49 campos procesados y almacenados
- **vLteRbPerQciStatsCsv_***: 97 campos procesados y almacenados

## Logging y Monitoreo

### Archivos de Log

Los logs del procesador se almacenan en:
```
/var/www/html/data/logs/airspan_processor.log
```

### Niveles de Log

- **INFO**: Información general sobre el procesamiento
- **WARNING**: Advertencias no críticas (campos no mapeados, etc.)
- **ERROR**: Errores durante el procesamiento
- **DEBUG**: Información detallada para depuración

### Integración con Zabbix

El procesador envía métricas a Zabbix para monitoreo en tiempo real:
- Archivos procesados/error/omitidos
- Registros insertados/error
- Tiempo de procesamiento
- Uso de recursos

## Configuración Recomendada para Cron

Para automatizar el procesamiento, se recomienda agregar las siguientes tareas a crontab:

```
# Procesar archivos Airspan pendientes a las 3:30 AM diariamente
30 3 * * * www-data /usr/bin/php /var/www/html/vendor/bin/laminas airspan:lte:process --scan-days=2 >> /var/log/airspan-lte-process.log 2>&1

# Reprocesar archivos con error semanalmente (domingos a las 4:00 AM)
0 4 * * 0 www-data /usr/bin/php /var/www/html/vendor/bin/laminas airspan:lte:process --scan-days=7 --force >> /var/log/airspan-lte-reprocess.log 2>&1
```

## Gestión de Particiones

### Visualización de Particiones

```sql
SELECT 
    parent.relname AS parent_table,
    child.relname AS partition,
    pg_size_pretty(pg_relation_size(child.oid)) AS size
FROM pg_inherits
JOIN pg_class parent ON pg_inherits.inhparent = parent.oid
JOIN pg_class child ON pg_inherits.inhrelid = child.oid
JOIN pg_namespace nmsp_parent ON nmsp_parent.oid = parent.relnamespace
JOIN pg_namespace nmsp_child ON nmsp_child.oid = child.relnamespace
WHERE nmsp_parent.nspname = 'airspan_lte'
ORDER BY parent.relname, child.relname;
```

### Creación Manual de Particiones

Si necesita crear particiones manualmente para periodos específicos:

```sql
SELECT airspan_lte.create_month_partition('rb_stats', 'airspan_lte', 2025, 5);
SELECT airspan_lte.create_month_partition('rb_per_qci_stats', 'airspan_lte', 2025, 5);
```

### Archivado de Particiones Antiguas

Para archivos de datos históricos:

```sql
-- Desvincular partición antigua
ALTER TABLE airspan_lte.rb_stats DETACH PARTITION airspan_lte.rb_stats_y2024m01;

-- Opcional: mover a tabla de archivo
CREATE TABLE airspan_lte.rb_stats_archive_2024_01 AS 
SELECT * FROM airspan_lte.rb_stats_y2024m01;

-- Eliminar partición desvinculada después de archivar
DROP TABLE airspan_lte.rb_stats_y2024m01;
```

## Consultas Útiles para Análisis de Datos

### Tráfico Total por eNodeB por Día

```sql
SELECT 
    DATE_TRUNC('day', dateandtimestart) AS day,
    bsname,
    SUM(dlrlcthroughputtotal) AS total_dl_throughput,
    SUM(ulrlcthroughputtotal) AS total_ul_throughput
FROM airspan_lte.rb_stats
WHERE dateandtimestart BETWEEN '2025-03-01' AND '2025-03-31'
GROUP BY day, bsname
ORDER BY day DESC, total_dl_throughput DESC;
```

### Uso de PRB por Celda

```sql
SELECT 
    DATE_TRUNC('day', dateandtimestart) AS day,
    bsname,
    cellnumber,
    AVG(drbdlthcapacityavg) AS avg_dl_prb_usage,
    AVG(drbulthcapacityavg) AS avg_ul_prb_usage,
    MAX(drbdlthcapacityavg) AS max_dl_prb_usage,
    MAX(drbulthcapacityavg) AS max_ul_prb_usage,
    AVG(drbdlthcapacityavg / NULLIF(drbmaxdlthcapacity, 0)) * 100 AS dl_utilization_percent
FROM airspan_lte.rb_stats
WHERE dateandtimestart BETWEEN '2025-03-20' AND '2025-03-21'
GROUP BY day, bsname, cellnumber
ORDER BY day DESC, avg_dl_prb_usage DESC;
```

### Distribución de Tráfico por QCI

```sql
SELECT 
    DATE_TRUNC('day', dateandtimestart) AS day,
    qciindex,
    SUM(dlrlcthroughputperqci) AS total_dl_throughput_mbps,
    SUM(ulrlcthroughputperqci) AS total_ul_throughput_mbps
FROM airspan_lte.rb_per_qci_stats
WHERE dateandtimestart BETWEEN '2025-03-20' AND '2025-03-21'
GROUP BY day, qciindex
ORDER BY day DESC, total_dl_throughput_mbps DESC;
```

## Solución de Problemas Comunes

### Error en Extracción de ZIP

**Síntoma**: Error "No se pudo abrir el archivo ZIP" o errores relacionados con la extracción.

**Solución**:
1. Verificar integridad del archivo ZIP: `unzip -t archivo.zip`
2. Comprobar espacio disponible en directorio temporal: `df -h /var/www/html/data/file/temp`
3. Verificar permisos: `ls -la /var/www/html/data/file/temp`
4. Validar extensión PHP ZIP: `php -m | grep zip`

### Error de Partición

**Síntoma**: Error "no partition for value XXX" o "no suitable partition found"

**Solución**:
1. Crear manualmente la partición para el periodo requerido:
   ```sql
   SELECT airspan_lte.create_month_partition('rb_stats', 'airspan_lte', EXTRACT(YEAR FROM CURRENT_DATE)::INTEGER, EXTRACT(MONTH FROM CURRENT_DATE)::INTEGER);
   ```
2. Verificar que la función de particionamiento esté instalada:
   ```sql
   SELECT * FROM pg_proc WHERE proname = 'create_month_partition';
   ```

### Errores en Conversión de Datos

**Síntoma**: Error "invalid input syntax for type numeric" u otros errores de conversión.

**Solución**:
1. Activar el modo debug para ver los valores problemáticos:
   ```bash
   vendor/bin/laminas airspan:lte:process --file=/ruta/al/archivo.zip --debug
   ```
2. Revisar el log para identificar los registros con problema:
   ```bash
   tail -n 100 /var/www/html/data/logs/airspan_processor.log
   ```
3. Si es necesario, ajustar la función de sanitización de valores en el servicio.

### Archivos Escaneados pero No Procesados

**Síntoma**: Los ZIP se detectan pero no se procesan los CSV internos.

**Solución**:
1. Verificar que los patrones de CSV en la configuración coincidan con los archivos reales:
   ```bash
   unzip -l archivo.zip | grep -E "vLteRbStatsCsv_|vLteRbPerQciStatsCsv_"
   ```
2. Aumentar la profundidad de recursión si hay múltiples niveles de ZIP:
   ```php
   'max_depth' => 5 // Aumentar según la estructura de los archivos
   ```

## Consideraciones de Rendimiento

Para optimizar el rendimiento del procesador:

1. **Aumentar tamaño de batch**: Incrementar `batch_size` para reducir consultas a la base de datos
   ```php
   'batch_size' => 5000 // Aumentar para mejor rendimiento con suficiente memoria
   ```

2. **Configuración PostgreSQL**: Ajustar parámetros para inserción masiva
   ```
   work_mem = 16MB
   maintenance_work_mem = 512MB
   max_wal_size = 4GB
   ```

3. **Paralelización**: Si necesita procesar grandes volúmenes, considere ejecutar múltiples procesadores en paralelo (diferentes fechas o archivos)

## Historial de Cambios

### Versión 2.0.0 (Abril 2025)
- **Cambio mayor**: Soporte para todos los 49 campos en `rb_stats` y 97 campos en `rb_per_qci_stats`
- Procesamiento por lotes mejorado para mejor rendimiento
- Clasificación y conversión automática de tipos de datos
- Verificación y creación automática de particiones
- Manejo robusto de valores especiales y nulos

### Versión 1.2.0 (Marzo 2025)
- Estructura de tablas modificada para usar nombres de campos originales en minúsculas
- Particionamiento basado en `dateandtimestart`
- Implementación de tratamiento automático de valores numéricos vacíos
- Vistas de compatibilidad para mantener funcionalidad con componentes existentes

### Versión 1.1.0 (Febrero 2025)
- Manejo de nombres de archivo únicos
- Optimización de índices
- Documentación detallada de la base de datos

### Versión 1.0.0 (Enero 2025)
- Implementación inicial

## Contacto y Soporte

Para asistencia con el Procesador de CDR Airspan LTE, contactar a:

- **Equipo de Soporte**: soporte.tecnologia@empresa.com
- **Sistema de Tickets**: https://tickets.empresa.com (Categoría: CDR/Airspan)
- **Teléfono de Guardia**: +51 999 888 777 (24/7)

## Créditos y Licencia

Desarrollado por el Equipo de Ingeniería de Sistemas
Versión 2.0.0 - Abril 2025
Licencia BSD-3-Clause
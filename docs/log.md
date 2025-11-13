# Manual de Interpretación de Logs del Sistema CDR

## 1. Estructura General de los Logs

El sistema CDR genera cuatro tipos principales de logs:
- Métricas de sincronización en Zabbix (zabbix_sync_metrics.log)
- Métricas de procesamiento en Zabbix (zabbix_cdr_process.log)
- Logs detallados de sincronización (cdr_sync.log)
- Logs de procesamiento CSV (cdr-csv-processing.log)

## 2. Interpretación de Logs de Sincronización (zabbix_sync_metrics.log)

### 2.1 Métricas Principales

- `cdr.sync.running[all]`: Estado de ejecución
    - 1 = proceso en ejecución
    - 0 = proceso detenido

- `cdr.files.processed[PGWx]`: Número de archivos procesados por PGW
- `cdr.files.copy.success[PGWx]`: Archivos copiados exitosamente
- `cdr.files.copy.failed[PGWx]`: Archivos que fallaron en la copia
- `cdr.sync.duration[all]`: Duración total del proceso en segundos
- `cdr.storage.usage[all]`: Uso de almacenamiento

### 2.2 Formato del Timestamp
El timestamp está en formato Unix (ejemplo: 1739045636)

## 3. Interpretación de Logs de Procesamiento (zabbix_cdr_process.log)

### 3.1 Configuración del Proceso
- `batch_size`: Tamaño del lote de procesamiento
- `retry_count`: Número de reintentos configurados
- `parallel_processes`: Procesos paralelos permitidos
- `memory_usage`: Uso de memoria en bytes

### 3.2 Métricas de Procesamiento
- `status`: Código de estado (200 = exitoso)
- `new_records`: Nuevos registros procesados
- `total_files`: Total de archivos en el lote
- `failed_files`: Archivos con fallos
- `processing_time`: Tiempo de procesamiento
- `total_records_inserted`: Total de registros insertados
- `total_files_processed`: Total de archivos procesados
- `total_failed_files`: Total de archivos fallidos
- `total_processing_time`: Tiempo total de procesamiento

## 4. Interpretación de Logs Detallados (cdr_sync.log)

### 4.1 Estructura del Log
Los logs siguen el formato:
```
[FECHA HORA] MENSAJE
```

### 4.2 Fases del Proceso
1. Inicio de sincronización
2. Sincronización por PGW
3. Procesamiento de carpetas (hoy y ayer)
4. Resumen de sincronización
5. Finalización del proceso

### 4.3 Información Clave
- Rutas de origen y destino de los archivos
- Número de archivos copiados
- Errores encontrados
- Total de archivos por PGW
- Duración total del proceso

## 5. Indicadores de Rendimiento Clave (KPIs)

### 5.1 Métricas de Éxito
- Tiempo de sincronización < 20 segundos
- 0 archivos fallidos en copia
- Status 200 en procesamiento
- Memoria utilizada < 10MB

### 5.2 Alertas
Situaciones que requieren atención:
- Tiempos de sincronización > 20 segundos
- Cualquier archivo fallido
- Status diferentes a 200
- Uso de memoria > 8MB

## 6. Problemas Comunes y Soluciones

### 6.1 Fallas en la Sincronización
- Verificar conectividad con PGWs
- Revisar permisos de carpetas
- Validar espacio en disco

### 6.2 Errores de Procesamiento
- Revisar logs de error específicos
- Verificar formato de archivos CDR
- Validar configuración de base de datos

## 7. Buenas Prácticas de Monitoreo

1. Revisar logs diariamente
2. Mantener histórico de métricas
3. Configurar alertas en Zabbix
4. Documentar incidentes y soluciones
5. Realizar backups de logs periódicamente

## 8. Interpretación de Logs de Procesamiento CSV (cdr-csv-processing.log)

### 8.1 Estructura del Log
Los logs siguen el formato:
```
[FECHA HORA] [NIVEL] MENSAJE
```

### 8.2 Información Registrada
- Archivo CDR en procesamiento
- Movimiento de archivos procesados
- Ruta de origen y destino
- Timestamp de cada operación

### 8.3 Nomenclatura de Archivos
Formato: mvnopgw[N]_-_[ID].[FECHA]_-_[HORA]+0000.cdr
Ejemplo: mvnopgw1_-_931542.20250208_-_2010+0000.cdr
- N: Número de PGW (1 o 2)
- ID: Identificador único
- FECHA: Formato YYYYMMDD
- HORA: Formato HHMM

## 9. Ejemplos de Análisis

### 9.1 Ejemplo de Métricas de Sincronización (zabbix_sync_metrics.log)
```
1739045636 cdr.sync.running[all] 1
1739045640 cdr.files.processed[PGW1] 2
1739045640 cdr.files.copy.success[PGW1] 2
1739045640 cdr.files.copy.failed[PGW1] 0
```

### 9.2 Ejemplo de Métricas de Procesamiento (zabbix_cdr_process.log)
```
1739045642 cdr.dolphin.pe cdr_process,status,200
1739045642 cdr.dolphin.pe cdr_process,batch_size,100
1739045642 cdr.dolphin.pe cdr_process,retry_count,3
1739045642 cdr.dolphin.pe cdr_process,memory_usage,6291456
```

### 9.3 Ejemplo de Log de Sincronización (cdr_sync.log)
```
[2025-02-08 15:13:56] === Iniciando proceso de sincronización: 2025-02-08 15:13:56 ===
[2025-02-08 15:14:00] Sincronizando carpeta de hoy: [PGW1] 2025/02/08
[2025-02-08 15:14:03] Copiados 2 archivos a /usr/local/DATA/CDR/PGW1 (Errores: 0)
```

### 9.4 Ejemplo de Log de Procesamiento CSV (cdr-csv-processing.log)
```
[2025-02-08 15:16:02] [INFO] Processing CDR file: /usr/local/DATA/CDR/PGW1/mvnopgw1_-_931542.20250208_-_2010+0000.cdr
[2025-02-08 15:16:03] [INFO] Moved processed file to: /home/DATA-CDR/PROCESADOS/20250208/mvnopgw1_-_931542.20250208_-_2010+0000.cdr
```

### 9.5 Análisis de Sincronización Exitosa
```
[2025-02-08 15:13:56] === Iniciando proceso de sincronización ===
[2025-02-08 15:14:11] === Proceso completado en 15 segundos ===
```
Interpretación: Proceso normal, tiempo dentro de parámetros

### 8.2 Métricas de Rendimiento Normal
```
cdr.files.processed[PGW1] 2
cdr.files.copy.success[PGW1] 2
cdr.files.copy.failed[PGW1] 0
```
Interpretación: Todos los archivos procesados correctamente
# Servicios del Sistema CDR

## 1. Servicios de Procesamiento

### CdrFileProcessor
Procesa archivos CDR y los convierte a CSV.

Características:
- Valida archivos de entrada (<100MB)
- Ejecuta script de conversión `/usr/local/DATA/bin/procesa.sh`
- Genera y valida archivos CSV
- Extrae fechas de nombres de archivo
- Maneja logs y métricas

Configuración:
```php
const PROCESS_SCRIPT = '/usr/local/DATA/bin/procesa.sh';
const TMP_DIR = '/tmp/cdr-processing/';
const FEED_DIR = '/usr/local/DATA/FEED/';
const MIN_CSV_SIZE = 10;
const MAX_FILE_SIZE = 104857600; // 100MB
```

### CdrBatchProcessor
Procesa lotes de archivos CDR.

Funcionalidades:
- Procesamiento por lotes
- Sistema de reintentos
- Métricas por PGW
- Integración con Zabbix
- Manejo de transacciones DB

Métricas generadas:
- Registros insertados
- Archivos procesados
- Archivos fallidos
- Tiempo de procesamiento

### CsvDatabaseProcessor
Inserta datos CSV en la base de datos.

Configuración:
```php
const BATCH_SIZE = 100;
```

Características:
- Procesamiento por lotes
- Detección de duplicados (hash SHA-256)
- Transformación de datos
- Manejo de errores y logs

## 2. Servicios de Reportes

### CdrPgwCompareService
Genera reportes comparativos de PGWs.

Funcionalidad:
- Compara datos entre servidores
- Genera Excel con análisis
- Métricas hora por hora
- Totales y comparaciones

Símbolos de comparación:
- ✓ Coinciden
- ❌ Difieren
- - Sin datos

### CdrCallsReportService
Genera reportes de llamadas.

Características:
- Análisis por hora
- Comparación entre servidores
- Formato Excel
- Métricas detalladas

### CdrSmscReportService
Genera reportes de SMS.

Funcionalidades:
- Análisis horario
- Comparaciones entre servidores
- Generación de Excel
- Métricas y totales

## 3. Estructura de Datos

### Estados de CDR
```sql
0: Pendiente
1: Convertido a CSV
2: En Proceso
3: Completado
4: Error en Conversión
5: Error en Inserción
```

### Campos Principales
- descripcioncdr: Nombre del archivo
- descripcionorigen: PGW origen
- origenip: IP del PGW
- estado: Estado del proceso
- registros: Total de registros
- total_filas_insertadas: Registros insertados

## 4. Flujo de Procesamiento

1. **CdrFileProcessor**
    - Valida archivo CDR
    - Ejecuta conversión
    - Genera CSVs
    - Valida resultados

2. **CdrBatchProcessor**
    - Agrupa archivos
    - Procesa en lotes
    - Maneja reintentos
    - Registra métricas

3. **CsvDatabaseProcessor**
    - Lee archivos CSV
    - Transforma datos
    - Detecta duplicados
    - Inserta en DB

4. **Servicios de Reporte**
    - Consultan datos
    - Comparan servidores
    - Generan Excel
    - Envían por email

## 5. Integración Zabbix

### Métricas Enviadas
- cdr.conversion: Métricas de conversión
- cdr.insertion: Métricas de inserción
- cdr.metrics: Métricas por PGW
- cdr.metrics_total: Métricas globales

### Formato de Métricas
```php
[
    'pgw' => string,
    'new_records' => int,
    'total_files' => int,
    'failed_files' => int,
    'processing_time' => float,
    'timestamp' => int
]
```

## 6. Consideraciones Operativas

### Directorios
- /usr/local/DATA/bin/: Scripts
- /usr/local/DATA/CDR/: CDRs
- /usr/local/DATA/FEED/: CSVs
- /tmp/cdr-processing/: Temporales

### Validaciones
- Tamaño máximo CDR: 100MB
- Tamaño mínimo CSV: 10 bytes
- Columnas PGW: 134
- Columnas SGW: 112

### Manejo de Errores
- Reintentos configurable
- Logging detallado
- Métricas de error
- Rollback transaccional

### Rendimiento
- Procesamiento por lotes
- Caché de archivos
- Optimización de inserción
- Control de duplicados
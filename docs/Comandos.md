# Documentación Sistema CDR - Comandos

## Comandos Principales

### 1. ProcessCdrCommand
```bash
dolphin:cdr:process
```
Procesa archivos CDR desde directorios PGW con soporte para procesamiento paralelo.

Opciones:
- `--dry-run`: Ejecuta sin realizar cambios
- `--batch-size (-b)`: Número de archivos por lote (default: 100)
- `--retry-count (-r)`: Intentos de reintento para archivos fallidos (default: 3)
- `--parallel (-p)`: Número de procesos paralelos (max: 4)

### 2. ProcessCdrToCsvCommand
```bash
dolphin:cdr:convert-csv
```
Convierte archivos CDR a formato CSV.
- Procesa 20 archivos pendientes por ejecución
- Registra métricas detalladas en Zabbix
- Estados: 0=Pendiente, 1=Procesado, 4=Error

### 3. InsertCsvToDatabaseCommand
```bash
dolphin:cdr:insert-csv
```
Inserta datos de archivos CSV en la base de datos.
- Procesa 500 archivos pendientes por vez
- Estados: 1=Pendiente, 2=En Proceso, 3=Completado, 5=Error
- Soporta archivos normales y reparados

### 4. Comandos de Reportes

#### PgwReportCommand
```bash
dolphin:cdr:resume-pgw
```
Genera y envía reporte consolidado de PGW por correo.

#### CallsReportCommand
```bash
dolphin:cdr:resume-calls
```
Genera y envía reporte de llamadas por correo.

#### SmsReportCommand
```bash
dolphin:cdr:resume-SMS
```
Genera y envía reporte de SMS por correo.

## Estados de Archivos

| Estado | Descripción |
|--------|-------------|
| 0 | Pendiente de procesamiento |
| 1 | Convertido a CSV |
| 2 | En proceso de inserción |
| 3 | Completado exitosamente |
| 4 | Error en conversión |
| 5 | Error en inserción |

## Configuración de Logs

### Métricas Zabbix
- cdr.conversion: Detalles de conversión CDR a CSV
- cdr.summary: Resumen de procesamiento
- cdr.error: Registro de errores
- cdr.insertion: Métricas de inserción en DB
- cdr.insertion.summary: Resumen de batch

### Estructura de Directorios
```
/usr/local/DATA/
├── CDR/
│   ├── PGW1/
│   └── PGW2/
└── FEED/
```

## Flujo de Procesamiento

1. **Sincronización**
    - Descarga de archivos CDR
    - Validación inicial
    - Registro en base de datos (estado 0)

2. **Conversión a CSV**
    - Procesamiento de archivos pendientes
    - Generación de CSVs
    - Actualización a estado 1

3. **Inserción en Base de Datos**
    - Procesamiento de CSVs pendientes
    - Validación y deduplicación
    - Actualización a estado 3 (éxito) o 5 (error)

4. **Generación de Reportes**
    - Consolidación de datos
    - Generación de Excel
    - Envío por correo

## Consideraciones de Mantenimiento

- Monitorear directorios de trabajo
- Revisar logs de errores regularmente
- Verificar envío de reportes diarios
- Mantener espacio en disco suficiente
- Monitorear métricas en Zabbix

## Ejemplos de Uso

```bash
# Procesamiento básico
php bin/console dolphin:cdr:process

# Procesamiento paralelo
php bin/console dolphin:cdr:process -p 4 -b 50

# Conversión CSV
php bin/console dolphin:cdr:convert-csv

# Inserción en base de datos
php bin/console dolphin:cdr:insert-csv

# Generación de reportes
php bin/console dolphin:cdr:resume-pgw
php bin/console dolphin:cdr:resume-calls
php bin/console dolphin:cdr:resume-SMS
```
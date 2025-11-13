# Checklist para Implementación de Procesadores CDR

## Para cada módulo
- [ ] Análisis inicial de estructura de datos
- [ ] Diseño de esquema de base de datos
- [ ] Implementación de servicios base
- [ ] Desarrollo de comandos CLI
- [ ] Pruebas de integración
- [ ] Documentación de uso

## 1. Huawei OSS (Completado)
- [x] Esquema de base de datos `huawei_oss`
- [x] Tabla particionada `alerts`
- [x] Tabla de metadata `metadata_files`
- [x] Servicio de procesamiento OssProcessorService
- [x] Comando CLI huawei:oss:process
- [x] Gestión de archivos (procesados/errores)
- [x] Integración con Zabbix
- [x] Manual de usuario

## 2. Huawei MCPtt (En Proceso)
- [x] Esquema de base de datos `mcptt_cdr`
- [x] Tablas para almacenar CDRs (particionadas por mes)
- [x] Tabla de metadata para tracking `mcptt_files_metadata`
- [x] Servicio de procesamiento McpttProcessorService
- [x] Comando CLI huawei:mcptt:process
- [x] Implementar procesamiento de archivos CDR_0_*.csv.7z
- [x] Manejo de errores de procesamiento (duplicados, fechas nulas, formateo de duración)
- [ ] Pruebas con datos reales (Parcial - Requiere verificación adicional)
- [ ] Documentación del proceso

## 3. Huawei LTE (En Proceso)
- [x] Esquema de base de datos `huawei_lte`
- [x] Tablas para diferentes tipos de datos (ApnQoS, PrbUsed, Throughput)
- [x] Tabla de metadata para tracking `lte_files_metadata`
- [x] Servicio de procesamiento LteProcessorService
- [x] Comando CLI huawei:lte:process
- [x] Implementar parsers para cada tipo de archivo
- [x] Filtrado de archivos no deseados (Chinalco_*)
- [x] Gestión de nombres de archivos únicos y directorio por fecha
- [x] Corrección de mapeo CSV a tabla para Throughput
- [x] Integración con Zabbix para métricas de procesamiento
- [ ] Consolidación de datos relacionados
- [ ] Pruebas de rendimiento
- [x] Documentación del proceso

## 4. Airspan LTE (En Proceso)
- [x] Esquema de base de datos `airspan_lte`
- [x] Tablas para KPIs (particionadas)
- [x] Tabla de metadata para tracking
- [x] Servicio de procesamiento AirspanProcessorService
- [x] Comando CLI airspan:lte:process
- [x] Implementar extracción desde archivos ZIP
- [x] Procesamiento de datos anidados
- [x] Consolidación de archivos de 30 minutos
- [ ] Pruebas con volumen alto de datos
- [x] Documentación del proceso

## 5. Reportes MTC
- [ ] Esquema de base de datos para métricas consolidadas
- [ ] Servicio de generación de reportes ReportGeneratorService
- [ ] Comando CLI reports:generate
- [ ] Implementar cálculos para tráfico máximo por site/día/hora
- [ ] Generar reportes diarios en Excel
- [ ] Generar reporte consolidado mensual
- [ ] Configurar envío automático por correo
- [ ] Documentación del proceso

## Tareas comunes para todos los módulos
- [x] Configuración de log rotation
- [x] Integración completa con Zabbix (Huawei LTE, OSS, Airspan)
- [x] Desarrollo de sistema de particionamiento automático
- [x] Scripts de mantenimiento de particiones
- [ ] Respaldos automáticos
- [ ] Procedimientos de recuperación de errores

## Entregables finales
- [ ] Código fuente documentado en Git
- [ ] Scripts de instalación y configuración
- [x] Manuales técnicos por módulo (Huawei LTE, OSS, Airspan)
- [ ] Manual de operación integral
- [ ] Script de monitoreo unificado
# Propuesta de Implementación: Ecosistema CDR

## Resumen Ejecutivo

Este documento presenta una propuesta integral para la mejora del ecosistema CDR existente mediante tres proyectos complementarios: (1) integración de un segundo Softswitch SIP, (2) optimización del sistema de Delivery Reports para SMS, y (3) implementación de capacidades avanzadas de análisis de CDR. Estos proyectos permitirán mejorar la redundancia del sistema, optimizar el seguimiento de mensajería SMS y proporcionar información analítica valiosa para la toma de decisiones operativas y comerciales.

La implementación se realizará en un plazo de 15 semanas con una planificación escalonada que permitirá entregar valor de forma incremental, minimizando riesgos y asegurando compatibilidad con los sistemas actuales.

El resultado será un ecosistema CDR más robusto, con mayor capacidad analítica y mejor integración entre sus componentes, lo que se traducirá en mejor servicio al cliente, mayor precisión en facturación y reducción de costos operativos.

## Introducción General

El ecosistema CDR actual procesa registros detallados de llamadas y datos provenientes de múltiples fuentes: PGWs para datos, Softswitch para llamadas SIP, y SMSC para mensajería SMS. Esta infraestructura es crítica para la operación diaria, facturación y análisis de tráfico.

Los tres proyectos propuestos abordan necesidades específicas identificadas en este ecosistema:

1. **Alta disponibilidad de procesamiento SIP**: Incorporando un segundo Softswitch en configuración redundante 1+1.
2. **Mejora en el seguimiento de entregas SMS**: Optimizando el sistema DLV con generación de archivos de texto o un servidor BRIDGE.
3. **Capacidades analíticas avanzadas**: Implementando tablas especializadas y APIs para consultas en tiempo real.

Estos proyectos no son independientes, sino que conforman una estrategia integral de mejora, donde cada uno construye sobre las capacidades implementadas por los anteriores.

## Diagrama de Arquitectura

```
+----------------------------------+   +----------------------------------+   +----------------------------------+
|   PROYECTO 1: SOFTSWITCH SIP     |   |   PROYECTO 2: SMS DLV            |   |   PROYECTO 3: ANÁLISIS CDR       |
+----------------------------------+   +----------------------------------+   +----------------------------------+
|                                  |   |                                  |   |                                  |
| +---------------+ +------------+ |   | +---------------+  +-----------+ |   | +---------------+ +------------+ |
| | Softswitch 1  | |Softswitch 2| |   | |  DLV TXT      |  | BRIDGE    | |   | |  Sesiones     | | Consumo    | |
| | (Existente)   | |172.30.1.132| |   | |  Option       |  | Option    | |   | |  Tables       | | Tables     | |
| +---------------+ +------------+ |   | +---------------+  +-----------+ |   | +---------------+ +------------+ |
|         |             |          |   |        |                |        |   |        |               |         |
|         v             v          |   |        v                v        |   |        v               v         |
|      +--------------------+      |   |     +--------------------+       |   |     +--------------------+       |
|      |    CSV Processor   |      |   |     |  PostgreSQL 203/4/9 |      |   |     |    API Services    |      |
|      +--------------------+      |   |     +--------------------+       |   |     +--------------------+       |
|              |                   |   |                                  |   |              |                   |
+--------------|-------------------+   +----------------------------------+   +--------------|-------------------+
               |                                         |                                   |                    
               v                                         v                                   v                    
                                                                                                                  
+-----------------------------------------------------------------------------------------------+                
|                                 ECOSISTEMA CDR INTEGRADO                                      |                
+-----------------------------------------------------------------------------------------------+                
|                                                                                               |                
|  +--------------------+     +--------------------+     +------------------------+             |                
|  |   PostgreSQL DB    |     |  DLR Processing   |     |   External Systems     |             |                
|  |   (203, 204, 209)  |<--->|  (esme.sh/dlr.php)|<--->|   (HSS, SIG, MNP)      |             |                
|  +--------------------+     +--------------------+     +------------------------+             |                
|                                                                                               |                
+-----------------------------------------------------------------------------------------------+                
```

Este diagrama ilustra la arquitectura de alto nivel del ecosistema CDR completo, mostrando cómo los tres proyectos propuestos se integran entre sí y con los sistemas externos. El flujo de datos entre componentes asegura una operación coherente y eficiente del sistema completo.

## Cronograma Ajustado (15 semanas)

| Semana | Actividad Principal | Actividades Secundarias | Entregables | Riesgo |
|--------|---------------------|-------------------------|-------------|--------|
| 1      | **P1** - Acceso y análisis de Softswitch 2 | Preparación ambiente de desarrollo | Documento de diseño BD, Ambiente listo | Medio: Acceso a servidores |
| 2-3    | **P1** - Modificación tabla `cdr_calls` | Análisis preliminar de requisitos BRIDGE | Script de migración BD | Bajo |
| 4-5    | **P1** - Desarrollo conexión y procesamiento | Setup de monitorización | Script procesador actualizado | Medio: Compatibilidad formatos |
| 6      | **P1** - Pruebas integración | **P2** - Análisis inicial arquitectura BRIDGE | Informe de pruebas P1, Especificaciones BRIDGE | Bajo |
| 7-8    | **P2** - Implementación BRIDGE | Depuración continua P1 si necesario | Servidor BRIDGE operativo | Alto: Compatibilidad operadores |
| 9      | **P2** - Configuración operadores y MNP | Ajustes finales P1 | Tablas de enrutamiento MNP | Medio |
| 10     | **P2** - Pruebas y ajustes | Inicio análisis DLV | Sistema BRIDGE operativo | Alto: Problemas integración |
| 11-12  | **P2** - Implementación DLV (formato TXT) | Documentación BRIDGE | Scripts y procesos DLV | Medio |
| 13     | **P3** - Diseño tablas análisis y triggers | Depuración final DLV | Estructura BD definida | Medio: Complejidad de triggers |
| 14     | **P3** - Desarrollo APIs | Inicio documentación final | APIs operativas | Bajo |
| 15     | **Buffer** - Ajustes finales y cierre | Documentación final, validación KPIs | Informe final, Documentación completa | Bajo |

**Hitos Críticos:**
- Fin de semana 6: Softswitch 2 integrado con análisis inicial de BRIDGE
- Fin de semana 10: Sistema BRIDGE operativo
- Fin de semana 14: Sistema DLV y APIs básicas funcionando
- Fin de semana 15: Sistema completo validado y documentado

## Enfoque de Implementación

Para asegurar una implementación exitosa, se han definido las siguientes estrategias:

### Priorización de Proyectos
1. **Integración de Softswitch 2 (SIP)**: Base fundamental para la redundancia del sistema
2. **Implementación de BRIDGE**: Componente crítico para el enrutamiento de SMS
3. **Sistema DLV**: Mejora en el seguimiento de entrega de mensajes
4. **APIs y Reportería**: Capacidades analíticas para uso del negocio

### Estrategias de Eficiencia
- **Desarrollo en bloques**: Enfoque en una funcionalidad a la vez hasta completarla
- **Reutilización de componentes**: Aplicar patrones y código entre proyectos
- **Testing automatizado**: Scripts de validación para cada entregable
- **Documentación continua**: Actualizar documentación durante el desarrollo, no al final

### Minimización de Riesgos
- **Prototipos tempranos**: Validar conceptos técnicos complejos antes de la implementación completa
- **Consultas frecuentes**: Validación continua con stakeholders técnicos
- **Retrospectivas semanales**: Ajuste de enfoque según resultados obtenidos
- **Buffer estratégico**: Tiempo reservado para imprevistos y refinamiento

## Requisitos de Información del Cliente

Para la ejecución exitosa de estos proyectos, el cliente debe proporcionar:

| Información Requerida | Semana Necesaria | Impacto | Proyecto |
|-----------------------|------------------|---------|----------|
| Credenciales de acceso al Softswitch 2 | Semana 1 | Crítico | P1 |
| Formato de archivos Master.YYYYMMDD | Semana 1 | Alto | P1 |
| Acceso a base de datos PostgreSQL | Semana 2 | Crítico | P1 |
| Documentación procesamiento actual | Semana 1 | Medio | P1 |
| Políticas de respaldo | Semana 2 | Bajo | P1 |
| Credenciales servidor SMS | Semana 5 | Crítico | P2 |
| Acceso BD dlr_results | Semana 5 | Alto | P2 |
| Formato esperado para archivos TXT | Semana 5 | Medio | P2 |
| Acceso APIs operadores móviles | Semana 6 | Alto | P2 |
| IP para servidor BRIDGE | Semana 6 | Crítico | P2 |
| Ejemplos de informes DLR actuales | Semana 5 | Bajo | P2 |
| Acceso BD CDR para nuevas tablas | Semana 10 | Crítico | P3 |
| Especificaciones detalladas de APIs | Semana 10 | Alto | P3 |
| Volumen estimado de datos | Semana 10 | Medio | P3 |
| Acceso a sistemas HSS, SIG | Semana 11 | Alto | P3 |
| Documentación procesos automáticos | Semana 10 | Medio | P3 |

## Proyectos Detallados

### Proyecto 1: Integración de Softswitch 2 (SIP)

#### 1.1 Descripción
Este proyecto implementará la conexión y procesamiento de CDRs provenientes del nuevo Softswitch 2, que operará en configuración 1+1 con el Softswitch 1 existente, proporcionando redundancia y alta disponibilidad.

#### 1.2 Objetivos
- Integrar el Softswitch 2 al sistema de procesamiento actual
- Mantener compatibilidad con procesos y reportes existentes
- Implementar identificación de origen en los registros

#### 1.3 Alcance
- Acceso y recopilación de archivos CDR del nuevo servidor
- Procesamiento de estos archivos siguiendo el flujo actual
- Almacenamiento en la tabla cdr_calls existente con identificador de origen
- Pruebas de integración con sistemas dependientes

#### 1.4 Requerimientos Técnicos
- **Información de Acceso**: 172.30.1.132:11690, usuario `root`, contraseña `$d0lph1n$t3tr4$`
- **Localización de Datos**: `/usr/local/DATA/CDR/`, archivos `Master.YYYYMMDD`
- **Formato de datos**: Compatible con el formato actual (ver ejemplos de CDR)

#### 1.5 Arquitectura y Flujo
1. Softswitch 2 genera archivos CSV diarios (Master.YYYYMMDD)
2. CSV Processor accede al Softswitch 2 y recupera estos archivos
3. El procesador analiza y transforma los datos
4. Los registros se insertan en la tabla cdr_calls con un identificador de origen
5. Los datos quedan disponibles para consultas y reportes

#### 1.6 KPIs y Criterios de Éxito
- 100% de los CDRs de Softswitch 2 son procesados correctamente
- Tiempo de procesamiento similar al Softswitch 1 (+/- 10%)
- Cero pérdida de datos durante la transición
- Identificación correcta del origen en todos los registros
- Reportes existentes funcionan sin modificación

#### 1.7 Entregables
- Scripts actualizados para conectarse al Softswitch 2
- Documentación de cambios en la base de datos
- Pruebas de integración
- Manual de operación actualizado

### Proyecto 2: Sistema de Delivery Reports para SMS (DLV)

#### 2.1 Descripción
Este proyecto optimizará el sistema de registro de entregas de SMS (Delivery Reports), adaptándolo para generar archivos de texto que puedan ser importados a los servidores centrales, o implementando un servidor BRIDGE intermediario para enrutamiento.

#### 2.2 Objetivos
- Mejorar el seguimiento de entregas de SMS
- Facilitar la integración con sistemas de reporting centralizados
- Optimizar el enrutamiento de mensajes entre operadores (opción BRIDGE)

#### 2.3 Opciones de Implementación

##### Opción 1: Generación de Archivos de Texto
- Modificar scripts `/usr/src/core/smsc/esme.sh` y `/var/www/html/dlr.php`
- Generar archivos de texto en vez de insertar en BD
- Importar a servidores 203, 204 y 209
- Actualizar proceso de correo

##### Opción 2: Implementación de Servidor BRIDGE
- Crear servidor intermediario para peticiones DLR
- Consultar MNP para determinar operador
- Reenviar peticiones modificadas
- Procesar respuestas

#### 2.4 Requerimientos Técnicos

##### Opción 1: Archivos de Texto
- **Servidor**: 10.1.129.205:22, usuario `dolphintetra`
- **BD**: 10.1.129.201/202, tabla `dlr_results`
- **Scripts**: `/usr/src/core/smsc/esme.sh` y `/var/www/html/dlr.php`

##### Opción 2: Servidor BRIDGE
- **IP/Puerto**: A definir por el cliente
- **Consulta MNP**: `http://172.30.1.250/routepath/v3/operator?number=$dest`
- **Tabla de Operadores**: Entel, Claro, Movistar, Bitel

#### 2.5 KPIs y Criterios de Éxito
- 100% de los DLRs correctamente registrados
- Tiempo de procesamiento menor a 500ms por mensaje
- Trazabilidad completa de mensajes enviados
- Reportes actualizados con información de entrega

#### 2.6 Entregables
- Scripts modificados o servidor BRIDGE implementado
- Proceso de importación automatizado
- Documentación del flujo completo
- Pruebas de integración con operadores

### Proyecto 3: Procesamiento y Análisis de CDRs

#### 3.1 Descripción
Este proyecto implementará capacidades avanzadas de análisis de CDRs mediante la creación de tablas especializadas para sesiones y consumo, junto con APIs para consultas en tiempo real.

#### 3.2 Objetivos
- Proporcionar análisis en tiempo real de sesiones y consumo
- Facilitar consultas por diferentes criterios (IMSI, MSISDN, etc.)
- Integrar con sistemas externos (HSS, SIG)
- Automatizar procesos de limpieza y validación

#### 3.3 Alcance
- Implementación de tablas y triggers para análisis
- Desarrollo de 4 APIs de consulta
- Integración con sistemas externos
- Automatización de procesos de limpieza

#### 3.4 Componentes Principales

##### Tablas de Análisis
- **cdr_imsi_real_time**: Datos de sesión en tiempo real
- **consumo_dia**: Consumo agregado diario
- **cdr_pgw_RealTime_est**: Resumen de consumo
- **cdr_pgw_file_est**: Paginación de datos históricos

##### APIs de Consulta
1. **Consulta Sesión**: Por IMSI/MSISDN y rango de fechas
2. **Consulta Consumo**: Diario o por período
3. **Consulta Registros**: CDRs en bruto con filtros
4. **Estadísticas**: Análisis agregados por múltiples criterios

#### 3.5 Procesos Automáticos
- **Triggers**: Actualización en tiempo real
- **Limpieza**: Scripts diarios a las 5:00 AM
- **Validación**: Verificación de IMEI y consumo cada 2 minutos

#### 3.6 KPIs y Criterios de Éxito
- Tiempo de respuesta de APIs < 500ms para 95% de consultas
- Precisión de datos de consumo > 99.99%
- Datos disponibles en tiempo real (< 2 minutos de latencia)
- Reducción de 90% en generación manual de reportes

#### 3.7 Entregables
- Estructura de base de datos implementada
- APIs documentadas y funcionales
- Procesos automáticos configurados
- Documentación de integración con sistemas externos
- Pruebas de rendimiento y precisión

## Estrategia de Pruebas

### Pruebas Unitarias
- Procesamiento correcto de cada tipo de registro CDR
- Validación de generación de archivos TXT
- Pruebas de cada endpoint API con diferentes parámetros
- Verificación de triggers y procesos automáticos

### Pruebas de Integración
- Flujo completo Softswitch 2 → BD → Reportes
- Sistema DLV end-to-end (generación → importación → consulta)
- Pruebas con operadores reales (para opción BRIDGE)
- Integración con sistemas externos (HSS, SIG)

### Pruebas de Carga
- Simulación de volumen real de CDRs
- Pruebas de concurrencia en APIs
- Verificación de rendimiento en horas pico

### Pruebas de Aceptación
- Verificación con usuarios finales
- Validación de reportes existentes con nuevos datos
- Demostración de casos de uso reales

## Gestión de Riesgos

| ID | Riesgo | Impacto | Probabilidad | Estrategia de Mitigación |
|----|--------|---------|--------------|--------------------------|
| R1 | Incompatibilidad de formato entre Softswitch 1 y 2 | Alto | Baja | Revisión previa de muestras, desarrollar parser flexible |
| R2 | Sobrecarga en BD al añadir nuevo origen de datos | Medio | Media | Monitoreo performance, optimización de consultas, índices |
| R3 | Operadores móviles rechazan peticiones BRIDGE | Alto | Media | Pruebas previas con cada operador, fallback a Opción 1 |
| R4 | Volumen de datos supera capacidad de procesamiento | Alto | Baja | Procesamiento por lotes, escalar infraestructura |
| R5 | APIs tienen bajo rendimiento con consultas complejas | Medio | Media | Consultas optimizadas, implementar caché |
| R6 | Pérdida de CDRs durante migración | Alto | Baja | Proceso redundante, verificación automática de integridad |
| R7 | Errores en procesamiento de archivos TXT | Alto | Media | Validación exhaustiva de formato, logging detallado |
| R8 | Procesos automáticos interfieren entre sí | Medio | Media | Planificación de ejecución, bloqueos apropiados |

## Plan de Contingencia

### Proyecto 1: Softswitch 2
- **Rollback**: Script para desactivar procesamiento de Softswitch 2 sin afectar Softswitch 1
- **Contingencia**: Mantener proceso manual de respaldo disponible durante 4 semanas
- **Monitoreo**: Alertas específicas para detectar fallas en procesamiento

### Proyecto 2: DLV
- **Opción principal**: Implementar primero la Opción 1 (archivos TXT)
- **Fallback**: Si hay problemas con BRIDGE, continuar usando solo la Opción 1
- **Contingencia**: Mantener sistema actual en paralelo durante 2 semanas
- **Monitoreo**: Verificación de entrega para muestra de mensajes

### Proyecto 3: Análisis
- **Desacoplamiento**: APIs independientes que pueden habilitarse/deshabilitarse
- **Escalabilidad**: Plan para optimizar o escalar si el rendimiento es insuficiente
- **Consistencia**: Verificación cruzada con sistema actual

## Recursos Necesarios

### Recursos Humanos
- Implementación completa por un desarrollador experimentado
- Contacto técnico del cliente para consultas específicas y validación

### Infraestructura
- Acceso SSH a todos los servidores mencionados
- Servidor de pruebas para implementación de BRIDGE
- Ambiente de desarrollo con réplica de tablas principales
- Herramientas de monitoreo y logging

### Software y Licencias
- PostgreSQL >= 15.0
- PHP >= 8.3
- Acceso a repositorios git corporativos
- Herramientas de prueba y depuración

## Valor Agregado para el Negocio

### Impacto en Operaciones
- Mejora en redundancia y alta disponibilidad de sistemas críticos
- Reducción estimada de 30% en tiempo de resolución de problemas con SMS
- Capacidad de análisis en tiempo real del consumo de datos
- Automatización de procesos actualmente manuales

### Impacto en Cliente Final
- Mejor trazabilidad de mensajería SMS
- Mayor precisión en información de consumo y facturación
- Reducción de incidencias por falta de entrega de SMS
- Información más detallada y oportuna

### ROI Estimado
- Reducción de 25% en costos operativos de soporte nivel 1
- Ahorro de 15 horas/semana en generación manual de reportes
- Mejora en precisión de facturación estimada en 5%
- Menor tiempo de inactividad por redundancia implementada

## Consideraciones de Escalabilidad
Esta solución está diseñada para soportar el crecimiento progresivo del tráfico de llamadas y mensajes. Se recomienda:
- Monitoreo periódico de tiempos de respuesta y volumen de datos
- Planificación para sharding o particionado de tablas si el volumen mensual excede los 100 millones de registros
- Revisión semestral de arquitectura para evaluar necesidad de nuevos nodos o balanceo de carga

## Integración con Sistemas Externos

Para el Proyecto 3 (Análisis CDR), se contempla la integración con los siguientes sistemas externos:

| Sistema | Método de Integración | Datos Intercambiados | Frecuencia |
|---------|------------------------|----------------------|------------|
| **HSS - vivo** | API REST | Consulta de información de suscriptor | Tiempo real, bajo demanda |
| **SIG - Proceso** | Exportación CSV | Límites de consumo, notificaciones | Batch diario (5:00 AM) |
| **Bitacora** | Inserción directa DB | Registros de actividad y cambios | Tiempo real |
| **Sistema de correo** | SMTP | Reportes y alertas | Bajo demanda |

### Consideraciones de Latencia
- **Consultas HSS**: Tiempo máximo de respuesta < 300ms
- **APIs de análisis**: Latencia media para consultas típicas < 500ms
- **Consultas complejas**: Tiempo máximo de respuesta < 3 segundos
- **Procesos batch**: Completados en ventana de mantenimiento (00:00-06:00)

## Consideraciones de Seguridad

La implementación contempla múltiples medidas de seguridad en cada componente:

### Seguridad en Comunicaciones
- **Transporte seguro**: Implementación de SSL/TLS para todas las conexiones entre componentes
- **Autenticación**: Uso de credenciales específicas por servicio y ambiente
- **Cifrado de datos sensibles**: Protección de IMSI, MSISDN y otros identificadores personales

### Seguridad en APIs
- **Autenticación por API Key**: Control de acceso a las APIs de análisis
- **Rate limiting**: Protección contra ataques de denegación de servicio
- **Validación exhaustiva**: Filtrado de parámetros de entrada para prevenir inyecciones

### Seguridad en Base de Datos
- **Cuentas de servicio**: Usuarios específicos con permisos mínimos necesarios
- **Auditoría de cambios**: Registro de todas las modificaciones estructurales
- **Sanitización de datos**: Prevención de inyección SQL en todos los parámetros

### Seguridad Operativa
- **Logs centralizados**: Recolección y análisis de logs de seguridad
- **Monitoreo de accesos**: Detección de patrones anómalos de consulta
- **Respaldo cifrado**: Protección de datos en reposo

## Glosario

- **CDR**: Call Detail Record - Registro detallado de llamadas o sesiones de datos
- **DLV**: Delivery Report - Informe de entrega de mensajes SMS
- **SIP**: Session Initiation Protocol - Protocolo para establecimiento de sesiones
- **PGW**: Packet Gateway - Puerta de enlace para datos en redes móviles
- **SMSC**: Short Message Service Center - Centro de procesamiento de SMS
- **BRIDGE**: Servidor intermediario para gestión de peticiones DLR
- **MNP**: Mobile Number Portability - Sistema para consultar operador actual de un número
- **IMSI**: International Mobile Subscriber Identity - Identificador único de suscriptor
- **MSISDN**: Mobile Station International Subscriber Directory Number - Número de teléfono móvil
- **APN**: Access Point Name - Punto de acceso a red de datos
- **HSS**: Home Subscriber Server - Sistema central de información de suscriptores
- **SIG**: Sistema de Información de Gestión - Sistema interno de control
- **API**: Application Programming Interface - Interfaz para acceso programático
- **ETL**: Extract, Transform, Load - Proceso de extracción y transformación de datos

## Propuesta Económica

### Opción 1: Proyecto Integral (Recomendado)

**Inversión Total: S/ 13,000.00 (Trece Mil Nuevos Soles)**

Esta opción contempla la implementación completa de los tres proyectos en un plazo de 13 semanas, ofreciendo un precio optimizado por la sinergia entre componentes y la eficiencia en el desarrollo integrado.

#### Estructura de Pagos Quincenales

| Quincena | Fecha Estimada | Entregable | Monto (S/) | % |
|----------|----------------|------------|------------|---|
| 1        | Semana 3       | Documento de diseño, Análisis inicial | S/ 2,000.00 | 15.4% |
| 2        | Semana 6       | Integración Softswitch 2 funcional | S/ 2,500.00 | 19.2% |
| 3        | Semana 9       | Diseño BRIDGE e inicio implementación | S/ 2,500.00 | 19.2% |
| 4        | Semana 12      | Sistema BRIDGE y DLV operativos | S/ 2,000.00 | 15.4% |
| 5        | Semana 14      | APIs operativas | S/ 2,000.00 | 15.4% |
| 6        | Semana 15      | Cierre de proyecto y documentación | S/ 2,000.00 | 15.4% |
| **Total** |               |                                       | **S/ 13,000.00** | **100%** |

#### Términos de Pago
- Facturación quincenal según tabla de entregables
- Plazo de pago: 7 días hábiles tras presentación de factura
- Pagos mediante transferencia bancaria

### Opción 2: Proyectos Independientes

Esta modalidad permite la contratación de cada proyecto por separado, otorgando mayor flexibilidad pero con un costo total mayor debido a la necesidad de adaptación y coordinación independiente.

| Proyecto | Descripción | Duración | Precio (S/) |
|----------|-------------|----------|-------------|
| 1. Integración Softswitch 2 | Implementación de redundancia SIP | 5 semanas | S/ 5,175.00 |
| 2. Sistema BRIDGE y DLV | Optimización entrega SMS | 5 semanas | S/ 5,750.00 |
| 3. APIs y Reportería | Capacidades analíticas | 3 semanas | S/ 4,025.00 |
| **Total Opción 2** |   | 13 semanas | **S/ 14,950.00** |

*La contratación por proyectos independientes representa un incremento del 15% sobre el precio del paquete integral.*

### Valor Agregado

La inversión propuesta incluye:

- **Documentación completa** de todos los componentes
- **Código fuente** documentado y optimizado
- **Capacitación básica** para personal técnico (4 horas)
- **Soporte post-implementación** de 2 semanas
- **Garantía técnica** de 3 meses sobre componentes desarrollados

### Consideraciones Adicionales

- Precios incluyen Impuestos
- Cambios en el alcance podrían requerir ajustes en cronograma y presupuesto
- Se requiere un ambiente de desarrollo/pruebas proporcionado por el cliente
- Soporte adicional disponible mediante contrato separado

## Apéndices

### Apéndice A: Ejemplo de Formato CDR Softswitch
```
51926360551,"984006623","51920933094","inbound-26-roaming-22","""984006623"" <984006623>","PJSIP/provider-bitel-0000000f","PJSIP/omv-movistar-lima-00000010","Dial","PJSIP/51920933094@omv-movistar-lima","2025-05-01 07:56:59",,"2025-05-01 07:57:00",1,0,"NO ANSWER",...
```

### Apéndice B: Estructura Propuesta para Archivos TXT de DLV
```
<timestamp>|<origin>|<destination>|<status_id>|<unique_id>|<system_id>|<ope_dest>
```

### Apéndice C: Ejemplo de Respuesta de API de Consulta de Consumo
```json
{
  "imsi": "716191000014969",
  "msisdn": "51926360272",
  "period": "2025-05-01",
  "consumption": {
    "uplink_bytes": 5000000,
    "downlink_bytes": 6000000,
    "uplink_mbits": 5.0,
    "downlink_mbits": 6.0,
    "total_mbits": 11.0
  },
  "duration_sec": 270,
  "technology": "4G",
  "apn": "dolphin03"
}
```
# Documento de Requerimientos Técnicos: Sistema Integrado CDR-SMS

## 1. Introducción

Este documento describe los requerimientos técnicos detallados para la implementación de mejoras e integraciones en el sistema de procesamiento de CDR (Call Detail Records) y SMS, con tres componentes principales:

1. Integración de un segundo Softswitch para SIP
2. Implementación de un sistema de registro de entrega de SMS (DLV)
3. Procesamiento y análisis de CDRs para APIs y estadísticas

## 2. Antecedentes

Actualmente existe un sistema de procesamiento de CDR que recopila información de:
- Datos de tráfico de 2 PGWs (PGW201 y PGW202) mediante FTP
- Registros SIP desde un Softswitch mediante archivos CSV diarios
- Información de SMS desde un SMSC mediante inserción directa en base de datos

El sistema almacena esta información en tres bases de datos PostgreSQL (servidores 203, 204 y 209).

Se han implementado dos cambios recientes:
- Un segundo Softswitch (SIP) que opera en configuración 1+1 con el existente
- Una nueva tabla para seguimiento de entrega de SMS (SMSc DLV)

## 3. Requisitos para Integración de Softswitch 2 (SIP)

### 3.1. Información de Acceso
- **IP/Puerto**: 172.30.1.132:11690
- **Usuario/Contraseña**: root/$d0lph1n$t3tr4$

### 3.2. Localización de Datos
- **Repositorio**: /usr/local/DATA/CDR/
- **Archivo de CDR**: Master.YYYYMMDD
- **Generación**: Diaria (a medianoche)

### 3.3. Requerimientos Específicos
- Agregar CDR del Softswitch2 en la base de datos cdr_calls (misma tabla que Softswitch1)
- Implementar un campo o tag para diferenciar el origen de los registros (Softswitch1 vs Softswitch2)
- Reutilizar el proceso actual implementado para Softswitch1

### 3.4. Estructura de Datos
Ejemplo de registros CDR a procesar:
```
51926360551,"984006623","51920933094","inbound-26-roaming-22",..."Dial","PJSIP/51920933094@omv-movistar-lima","2025-05-01 07:56:59",,"2025-05-01 07:57:00",1,0,"NO ANSWER",...
51926360530,"971793691","51930099057","inbound-26-roaming-24",..."Dial","PJSIP/51930099057@omv-bitel-1","2025-05-01 08:20:33",,"2025-05-01 08:20:35",2,0,"NO ANSWER",...
```

## 4. Requisitos para Implementación de CDR DLV (SMS)

### 4.1. Opción 1: Modificación de Scripts para Generar Formato Texto

#### 4.1.1. Información de Acceso
- **Servidor**: 10.1.129.205:22
- **Usuario/Contraseña**: dolphintetra
- **Base de Datos**: 10.1.129.201 y 202
- **Tabla**: public.dlr_results

#### 4.1.2. Estado Actual
- Actualmente los registros de entrega de SMS se almacenan directamente en la base de datos dlr_results
- Scripts de procesamiento:
    - `/usr/src/core/smsc/esme.sh` (genera registros nuevos con status_id=0)
    - `/var/www/html/dlr.php` (actualiza registros con status_id=1,2)
- Estados de registro (status_id):
    - 0: Enviado
    - 1: Entregado
    - 2: No entregado

#### 4.1.3. Requerimientos Específicos
1. **Modificar los scripts actuales**:
    - Actualizar `/usr/src/core/smsc/esme.sh` (versión prueba: esme2.sh)
    - Actualizar `/var/www/html/dlr.php` (versión prueba: dlr2.php)
2. **Generar CDR DLV en formato texto** en lugar de insertarlo directamente en BD
3. **Importar los archivos CDR DLV** a los servidores 203, 204 y 209
4. **Actualizar el proceso de envío de correo** para incluir información de los estados de entrega

### 4.2. Opción 2: Implementación de Servidor BRIDGE

#### 4.2.1. Información de Acceso
- **IP/Puerto**: IP nueva (por definir)
- **Usuario/Contraseña**: dolphintetra
- **Base de Datos**: local

#### 4.2.2. Requerimientos Específicos
1. **Crear servidor BRIDGE** como intermediario para los DLRs
2. **Proceso 1 - Recepción de petición DLR**:
    - Endpoint: `http://<IP>:<PORT>/cgi-bin/sendsms?user=temiandu&pass=t3m1andu&from=$msisdn...`
    - Parámetros importantes:
        - IP:PORT: IP de Bridge
        - dest: número destino
        - dlr-result: IP de playSMS
3. **Consulta MNP (OPE)**:
    - Usar API routepath: `curl -s "http://172.30.1.250/routepath/v3/operator?number=$dest"`
    - Esta API devuelve un número que representa al operador
4. **Definición de IP y Puerto Operador**:
    - Determinar la dirección según el operador destino (Entel, Claro, Movistar, Bitel)
5. **Reenvío de petición con campos cambiados**:
    - Modificar la petición HTTP con nuevos valores
    - Cambiar dlr-url por la IP del Bridge para recibir respuesta
    - Enviar petición HTTP al kannel del operador
6. **Proceso 2 - Recepción de respuesta GET DLR**:
    - Recibir: `http://<IP>/dlr.php?status_id=%d&destination=%p&origin=%P&smpp_id=%F&reference_number=$unique_id...`
    - Usar los valores de respuesta para actualizar la petición
    - Reenviar respuesta a PlaySMS

## 5. Requisitos para Procesamiento y Análisis de CDRs

### 5.1. Información General
- Procesar tabla CDRs y generar dos fuentes principales:
    - Sesiones: Registros de cambios en campos de sesión
    - Consumo: Sumarización por IMSI y Charging ID

### 5.2. Tabla de Sesiones
- **Campos a registrar**:
    - IMSI
    - PGW (PGW DOLPHIN)
    - SGW (SGW Operador)
    - APN
    - IP SESIÓN (IP cliente)
    - MSISDN (número celular)
    - PLMN (Operador)
    - IMEI (imei equipo)
    - CELDA (Celda Operador)
    - TECNOLOGÍA (tecnología)
    - FECHA (fecha de registro)
    - FILE (archivo de registro)

### 5.3. Tabla de Consumo
- **Campos a sumarizar**:
    - IMSI
    - PGW
    - APN
    - MSISDN
    - PLMN
    - TECNOLOGÍA
    - ID consumo (id de sesión de consumo)
    - FECHA INICIO REG (fecha inicio de sesión)
    - FECHA (fecha de registro)
    - DURACIÓN REG (duración de registro, acumulativo)
    - QOS (QoS de registro)
    - Consumo UP (bits)
    - Consumo DOWN (bits)
    - Consumo UP (Mbits)
    - Consumo DOWN (Mbits)

### 5.4. APIs de Consulta
1. **API Consulta Sesión (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve los demás campos
    - Si se agrega tiempo (IMSI), devuelve registros en el rango por fecha

2. **API Consulta Consumo (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve el consumo del día
    - Si se agrega fecha, devuelve consumo desde esa fecha hasta lo actual

3. **API Consulta Registros (IMSI/MSISDN)**:
    - Consulta por IMSI, devuelve registros CDR en bruto en un rango de tiempo

4. **API Consumo Estadísticos (TODOS)**:
    - Consulta por IMSI y rango de fecha, devuelve consumo del rango
    - Consulta por campos adicionales (PGW, APN, PLMN, TECNOLOGÍA)

### 5.5. Vistas y Procesos Automatizados
1. **Tabla cdr_imsi_real_time**:
    - Utiliza trigger en cdr_pgw
    - Actualización en tiempo real

2. **Tabla consumo_dia**:
    - Contiene datos del día (actualizada cada 2 min)
    - Se limpia a las 5AM diariamente

3. **Procesos de limpieza y control**:
    - Limpia Tabla: `/usr/local/DATA/cdr-scripts/cierre_cdr_dia_history2.php` (5:00 AM)
    - Copia TACS: `/usr/local/DATA/cdr-scripts/TACSsync.sh` (5:00 AM)
    - Validación IMEI: `/usr/local/DATA/cdr-scripts/valida_imei_impi.php-bitacora` (c/2min)
    - Validación Consumo: `/usr/local/DATA/cdr-scripts/valida_cdr_datos.php` (c/2min)

## 6. Estructura de CDR PGW

El documento incluye un ejemplo detallado de CDR PGW con los siguientes campos principales relevantes:
- idcdrpgw
- serverimsi
- gwaddress_ipbinaryaddress_ipbinv4address
- chargingid
- accesspointnameni
- servedpdppdnaddress_ipbinv4address
- recordopeningtime
- duration
- servedmsisdn
- rattype
- datavolumefbcuplink
- datavolumedowlink
- timeofreport
- sourcefile
- hash_id

## 7. Consideraciones de Implementación

### 7.1. SIP Softswitch
- Implementar tag para diferenciar origen (Softswitch1 vs Softswitch2)
- Mantener compatibilidad con sistema actual
- Considerar posible migración a tiempo real en futuro

### 7.2. SMS DLV
- Evaluar y seleccionar entre las dos opciones propuestas:
    1. Modificación de scripts para generar formato texto
    2. Implementación de servidor BRIDGE intermediario
- Asegurar manejo correcto de errores y reintentos
- Verificar capacidad de procesamiento para volúmenes actuales

### 7.3. Procesamiento y Análisis
- Implementar triggers para actualización de tablas en tiempo real
- Optimizar consultas para rendimiento adecuado
- Garantizar limpieza de datos temporales
- Implementar sistema de logs para seguimiento y troubleshooting

## 8. Entregables

### 8.1. Componentes de Software
- Scripts modificados para Softswitch2
- Scripts modificados o nuevos para DLV (según opción elegida)
- Procedimientos almacenados y triggers para procesamiento de datos
- APIs de consulta implementadas

### 8.2. Documentación
- Manual de instalación y configuración
- Diccionario de datos actualizado
- Documentación de APIs
- Procedimientos de troubleshooting

### 8.3. Pruebas
- Plan de pruebas para cada componente
- Reportes de pruebas de carga
- Validación de integridad de datos

## 9. Anexos y Referencias

### 9.1. Diagramas
- Diagrama de flujo de procesamiento SMS
- Diagrama de BRIDGE propuesto
- Diagrama de tablas y procesos de análisis

### 9.2. Scripts de Referencia
- Ejemplos de código actual
- Estructura de datos de ejemplo
- Formatos de CDR
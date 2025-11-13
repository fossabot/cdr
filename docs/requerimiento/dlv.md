# Proyecto 2: Sistema de Delivery Reports para SMS (DLV)

## 1. Introducción

Este proyecto se centra en modificar el sistema actual de registro de entregas de SMS (DLV - Delivery Reports), que actualmente almacena los informes de entrega directamente en una base de datos, para generar un formato de texto que pueda ser integrado con los servidores de la empresa.

## 2. Antecedentes

El sistema actual procesa mensajes SMS y registra sus estados de entrega en la tabla `dlr_results`. Se requiere modificar este comportamiento para generar archivos de texto y/o implementar un servidor intermediario (BRIDGE) que facilite el enrutamiento y seguimiento de los mensajes SMS entre distintas operadoras.

## 3. Alcance

Se presentan dos opciones de implementación, de las cuales se deberá seleccionar una:

### Opción 1: Generación de Archivos de Texto
- Modificar scripts existentes para generar CDR DLV en formato texto
- Importar estos archivos a los servidores 203, 204 y 209
- Actualizar el proceso de envío de correo con la nueva información

### Opción 2: Implementación de Servidor BRIDGE
- Crear un servidor intermediario que actúe como puente entre PlaySMS y operadores
- Implementar consulta MNP para determinar operador
- Reenviar peticiones con parámetros modificados
- Procesar respuestas y reenviarlas apropiadamente

## 4. Requerimientos Técnicos

### 4.1. Opción 1: Modificación de Scripts para Formato Texto

#### 4.1.1. Información de Acceso
- **Servidor**: 10.1.129.205:22
- **Usuario/Contraseña**: dolphintetra
- **Base de Datos**: 10.1.129.201 y 202
- **Tabla**: public.dlr_results

#### 4.1.2. Estado Actual
- Los registros de entrega se almacenan en la base de datos dlr_results
- Scripts de procesamiento:
    - `/usr/src/core/smsc/esme.sh` (genera registros con status_id=0)
    - `/var/www/html/dlr.php` (actualiza con status_id=1,2)
- Estados de registro:
    - 0: Enviado
    - 1: Entregado
    - 2: No entregado

#### 4.1.3. Requerimientos Específicos
1. **Modificar los scripts actuales**:
    - Actualizar `/usr/src/core/smsc/esme.sh` (versión prueba: esme2.sh)
    - Actualizar `/var/www/html/dlr.php` (versión prueba: dlr2.php)
2. **Generar CDR DLV en formato texto** en lugar de insertar en BD
3. **Importar los archivos a los servidores** 203, 204 y 209
4. **Actualizar el proceso de envío de correo**

### 4.2. Opción 2: Implementación de Servidor BRIDGE

#### 4.2.1. Información de Acceso
- **IP/Puerto**: IP nueva (por definir)
- **Usuario/Contraseña**: dolphintetra
- **Base de Datos**: local

#### 4.2.2. Requerimientos Específicos
1. **Proceso 1: Recepción de petición DLR**
    - Endpoint: `http://<IP>:<PORT>/cgi-bin/sendsms?user=temiandu&pass=t3m1andu&from=$msisdn...`
    - Parámetros importantes:
        - IP:PORT: IP de Bridge
        - dest: número destino
        - dlr-result: IP de playSMS

2. **Consulta MNP (Operador)**
    - Usar API: `curl -s "http://172.30.1.250/routepath/v3/operator?number=$dest"`
    - Esta API devuelve el código de operador

3. **Definición de IP y Puerto por Operador**
    - Definir tabla de enrutamiento (Entel, Claro, Movistar, Bitel)

4. **Reenvío de petición modificada**
    - Cambiar dlr-url por la IP del Bridge
    - Enviar petición HTTP al kannel del operador

5. **Proceso 2: Recepción de respuesta GET DLR**
    - Recibir: `http://<IP>/dlr.php?status_id=%d&destination=%p&origin=%P&smpp_id=%F&reference_number=$unique_id...`
    - Actualizar la petición con los valores recibidos
    - Reenviar respuesta a PlaySMS

## 5. Arquitectura de la Solución

### 5.1. Componentes Involucrados
- **kannel playsms**: Sistema de envío de SMS
- **kannel esmebb**: Componente intermediario
- **kannel operador**: Componente que se comunica con SMSC
- **SMSC**: Centro de servicio de mensajes cortos
- **esme.sh**: Script que genera registros CDR iniciales
- **dlr.php**: Script que actualiza estados de entrega
- **BRIDGE** (Opción 2): Servidor intermediario para enrutamiento

### 5.2. Flujo de Datos - Opción 1
1. kannel esmebb envía un mensaje a esme.sh
2. esme.sh genera un archivo de texto con status_id=0
3. El SMSC procesa el mensaje y genera una respuesta
4. dlr.php recibe la respuesta y actualiza el archivo con status_id=1,2
5. Los archivos de texto son importados a los servidores 203, 204 y 209

### 5.3. Flujo de Datos - Opción 2
1. PlaySMS envía petición al BRIDGE
2. BRIDGE consulta MNP para determinar operador
3. BRIDGE modifica parámetros y reenvía al operador
4. El operador procesa y responde al BRIDGE
5. BRIDGE reenvía la respuesta a PlaySMS

## 6. Consideraciones de Implementación

### 6.1. Estructura de Datos
La tabla dlr_results contiene los siguientes campos principales:
- origin: Número origen (51926363636)
- destination: Número destino (51923324603)
- status_id: Estado de entrega (0,1,2)
- unique_id: Identificador único
- system_id: Identificador del sistema (playsms)
- created_at: Timestamp de creación
- ope_dest: Operador destino

### 6.2. Pruebas
- Para la Opción 1: Se han creado versiones de prueba esme2.sh y dlr2.php
- Para la Opción 2: Se debe definir una IP nueva para el servidor BRIDGE

## 7. Entregables

### 7.1. Opción 1
- Scripts modificados (esme.sh, dlr.php)
- Proceso de importación para archivos de texto
- Proceso de correo actualizado

### 7.2. Opción 2
- Servidor BRIDGE implementado
- Configuración de enrutamiento por operador
- Documentación del flujo completo

## 8. Referencias

- Diagrama de flujo de procesamiento SMS
- Ejemplos de códigos actuales
- Estructura de la tabla dlr_results
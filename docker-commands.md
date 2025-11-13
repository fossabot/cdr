# Docker Commands for Windows

Este archivo batch proporciona una serie de comandos útiles para trabajar con Docker en un entorno de desarrollo Windows, específicamente adaptado para proyectos que utilizan Laminas Framework.

## Requisitos

- Docker Desktop para Windows instalado y en ejecución
- Un archivo `.env` en el directorio raíz del proyecto (opcional, pero recomendado para configurar variables de entorno)

## Instalación

1. Guarde el archivo `docker-commands.bat` en el directorio raíz de su proyecto.
2. Asegúrese de que el archivo tenga permisos de ejecución.

## Uso

Abra una ventana de Command Prompt en el directorio de su proyecto y ejecute los comandos con el siguiente formato:

```
docker-commands [comando] [argumentos adicionales]
```

## Comandos Disponibles

- `help`: Muestra la lista de comandos disponibles.
- `docker-build`: Construye los servicios de Docker.
- `start`: Inicia los servicios de Docker.
- `restart`: Reinicia los servicios de Docker.
- `stop`: Detiene los servicios de Docker.
- `status`: Muestra el estado de los servicios de Docker.
- `cli`: Entra en la shell del contenedor PHP.
- `logs`: Muestra los logs de todos los servicios.
- `composer`: Ejecuta un comando Composer en el contenedor PHP.
- `laminas`: Ejecuta un comando Laminas en el contenedor PHP.
- `clear-config-cache`: Limpia la caché de configuración de Laminas.
- `clear-redis-cache`: Limpia la caché de Redis.
- `clear-all-cache`: Limpia todas las cachés (Laminas y Redis).

## Ejemplos de Uso

1. Construir los servicios Docker:
   ```
   docker-commands docker-build
   ```

2. Iniciar los servicios:
   ```
   docker-commands start
   ```

3. Ejecutar un comando Composer:
   ```
   docker-commands composer install
   ```

4. Ejecutar un comando Laminas:
   ```
   docker-commands laminas list
   ```

5. Limpiar todas las cachés:
   ```
   docker-commands clear-all-cache
   ```

6. Entrar en la shell del contenedor PHP:
   ```
   docker-commands cli
   ```

## Notas Adicionales

- El script lee automáticamente las variables de entorno del archivo `.env` si existe.
- Para comandos que requieren múltiples argumentos, simplemente añádalos después del comando principal.
- Si encuentra algún problema o necesita funcionalidades adicionales, por favor contacte al equipo de desarrollo.
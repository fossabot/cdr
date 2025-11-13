# Makefile Commands for Unix Systems

Este Makefile proporciona una serie de comandos útiles para trabajar con Docker en un entorno de desarrollo Unix (Linux y macOS), específicamente adaptado para proyectos que utilizan Laminas Framework.

## Requisitos

- Docker y Docker Compose instalados y en ejecución
- Make (generalmente viene preinstalado en sistemas Unix)
- Un archivo `.env` en el directorio raíz del proyecto (opcional, pero recomendado para configurar variables de entorno)

## Instalación

1. Asegúrese de que el archivo `Makefile` esté en el directorio raíz de su proyecto.
2. No se requiere ninguna instalación adicional, ya que Make generalmente viene preinstalado en sistemas Unix.

## Uso

Abra una terminal en el directorio de su proyecto y ejecute los comandos con el siguiente formato:

```
make [comando] [argumentos adicionales]
```

## Comandos Disponibles

- `help`: Muestra la lista de comandos disponibles con descripciones.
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

1. Ver todos los comandos disponibles:
   ```
   make
   ```
   o
   ```
   make help
   ```

2. Construir los servicios Docker:
   ```
   make docker-build
   ```

3. Iniciar los servicios:
   ```
   make start
   ```

4. Ejecutar un comando Composer:
   ```
   make composer install
   ```

5. Ejecutar un comando Laminas:
   ```
   make laminas list
   ```

6. Limpiar todas las cachés:
   ```
   make clear-all-cache
   ```

7. Entrar en la shell del contenedor PHP:
   ```
   make cli
   ```

## Notas Adicionales

- El Makefile lee automáticamente las variables de entorno del archivo `.env` si existe.
- Para comandos que requieren múltiples argumentos, use comillas. Por ejemplo:
  ```
  make composer "require symfony/console"
  ```
- Si encuentra algún problema o necesita funcionalidades adicionales, por favor contacte al equipo de desarrollo.
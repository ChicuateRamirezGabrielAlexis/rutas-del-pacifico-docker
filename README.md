# Rutas del Pacífico — Plataforma Web sobre Docker Compose

Proyecto Final de la Unidad 5 (LISI 2-3, Facultad de Informática Mazatlán — UAS). Solución web dinámica y responsiva desplegada con **Docker**, **Docker Compose** y **Dockerfile** personalizado sobre Debian GNU/Linux.

## Servicios Orquestados (`docker-compose.yml`)
- **`lisi_apacheyphp`**: Servidor web Apache 2.4 + PHP 8.2 (puertos `80` / `443`).
- **`lisi_mysql`**: Base de datos MySQL 8.2.0 (`rutas_pacifico`, puerto `3306`).
- **`lisi_phpmyadmin`**: Administrador visual de base de datos (puerto `8080`).
- **`lisi_sftp`** y **`lisi_proftpd`**: Transferencia segura de archivos (puertos `2222` SFTP y `21` FTP).

## Despliegue desde Cero
1. Copiar `html/config/db.example.php` como `html/config/db.php` y definir credenciales.
2. Construir y levantar los contenedores:
   ```bash
   docker compose up -d --build

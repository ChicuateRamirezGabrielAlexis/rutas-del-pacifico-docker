# Rutas del Pacífico — Plataforma Web sobre Docker Compose

Proyecto Final de la Unidad 5 (**LISI 2-3**, Facultad de Informática Mazatlán — **Universidad Autónoma de Sinaloa**). Solución web dinámica y responsiva desplegada con **Docker**, **Docker Compose** y **Dockerfile** personalizado sobre **Debian GNU/Linux (`192.168.1.91`)**.

## Servicios Orquestados (`docker-compose.yml`)

| Servicio | Contenedor | Tecnología | Puertos |
| :--- | :--- | :--- | :--- |
| `apacheyphp` | `lisi_apacheyphp` | Apache 2.4 + PHP 8.2 | `80`, `443` |
| `mysql` | `lisi_mysql` | MySQL 8.2.0 (`rutas_pacifico`) | `3306` |
| `phpmyadmin` | `lisi_phpmyadmin` | phpMyAdmin | `8080` |
| `sftp` | `lisi_sftp` | `atmoz/sftp` | `2222` |
| `proftpd` | `lisi_proftpd` | ProFTPD (modo pasivo) | `21`, `30000-30009` |

Todos los servicios se comunican internamente a través de la red bridge **`lisi_network`**.

## Despliegue Reproducible desde Cero

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/ChicuateRamirezGabrielAlexis/rutas-del-pacifico-docker.git
   cd rutas-del-pacifico-docker
   ```
2. **Configurar la conexión a MySQL:**
   ```bash
   cp html/config/db.example.php html/config/db.php
   # Editar html/config/db.php con host=mysql, BD rutas_pacifico, <DB_USER> y <DB_PASSWORD>
   ```
3. **Generar llaves SSH locales para `lisi_sftp` y archivos de usuarios (`users.conf`, `ftpusers`):**
   ```bash
   mkdir -p ssh-keys
   ssh-keygen -t rsa -b 4096 -f ssh-keys/ssh_host_rsa_key -N ""
   ssh-keygen -t ed25519 -f ssh-keys/ssh_host_ed25519_key -N ""
   ```
4. **Construir y levantar los contenedores:**
   ```bash
   docker compose up -d --build
   ```
5. **Inicializar la base de datos `rutas_pacifico`:**
   ```bash
   docker exec -i lisi_mysql mysql -u root -p<DB_ROOT_PASSWORD> < init_rutas_pacifico.sql
   ```
6. **Verificar estado de los servicios:**
   ```bash
   docker compose ps
   ```

## Documentación de la Unidad 5 (`docs/`)

- [Reporte Integral del Proyecto (U5.1)](docs/U5_1_report.md) — Planeación, arquitectura, contenedores/redes/volúmenes, seguridad, Git y bitácora/evidencias.
- [Manual Técnico Completo (U5.2)](docs/U5_2_technical_manual.md) — Diagramas ASCII/Mermaid, fichas técnicas, instalación desde cero y manual de operación/respaldo.
- [Guion de Presentación y Demo en Vivo (U5.3)](docs/U5_3_presentation_script.md) — Guion de 10 diapositivas para equipo de 3 integrantes, checklist de demostración y banco de preguntas técnicas.

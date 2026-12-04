# Reporte del Proyecto Final: Rutas del Pacífico (U5.1)

**Universidad Autónoma de Sinaloa**  
**Facultad de Informática Mazatlán (FIMaz)**  
**Licenciatura en Ingeniería en Sistemas de Información (LISI)**  
**Materia:** Virtualización  
**Maestro:** M. C. José David Santana Alaniz  
**Alumno:** Chicuate Ramírez Gabriel Alexis  
**Grupo:** LISI 2-3  
**Lugar y fecha:** Mazatlán, Sinaloa, México, a 3 de diciembre de 2026.  
**Repositorio:** https://github.com/ChicuateRamirezGabrielAlexis/rutas-del-pacifico-docker  
**Servidor:** Debian GNU/Linux (`192.168.1.91`)

---

## 1. Planeación y organización del proyecto

Para el proyecto final de la materia de Virtualización desarrollé e implementé **Rutas del Pacífico**, una aplicación web pensada para mostrar y administrar información de rutas de transporte terrestre en el corredor del Pacífico mexicano. El objetivo principal no fue solo programar la página, sino levantar toda la infraestructura que la soporta utilizando contenedores Docker sobre mi servidor Debian GNU/Linux en la dirección IP `192.168.1.91`.

Al inicio del proyecto organicé el trabajo en tres etapas claras: primero preparé el entorno base en Debian, escribí el `Dockerfile` y estructuré el archivo `docker-compose.yml`; después desarrollé `html/index.php`, `html/api.php` y el script de base de datos `init_rutas_pacifico.sql`; y finalmente configuré el repositorio en GitHub, realicé las pruebas de conectividad entre servicios y documenté las evidencias.

Trabajar con contenedores me ayudó a evitar el típico problema de instalar Apache, PHP y MySQL directo en el sistema operativo y que luego las versiones no coincidan. Con Docker Compose logré que todo el entorno se levante de manera ordenada y repetible.

## 2. Diseño de la arquitectura de la solución

La arquitectura del proyecto se dividió en cinco servicios independientes que corren dentro de una misma red privada de Docker llamada `lisi_network`. De esta forma cada contenedor cumple una función específica y se comunica con los demás sin necesidad de exponer todo hacia afuera.

En la parte web configuré `lisi_apacheyphp`, que corre Apache 2.4 junto con PHP 8.2 y se encarga de responder las peticiones del navegador en el puerto 80 (y 443). Cuando el usuario abre la página o consulta rutas, `index.php` y `api.php` se conectan internamente a `lisi_mysql`, donde corre MySQL 8.2.0 con la base de datos `rutas_pacifico`.

Para poder revisar las tablas y los registros sin tener que hacer todo por consola, agregué `lisi_phpmyadmin` en el puerto 8080. Además, incluí dos servicios de transferencia de archivos, `lisi_sftp` en el puerto 2222 y `lisi_proftpd` en el puerto 21, ambos apuntando a la carpeta `./html` para poder subir o actualizar archivos del sitio sin tener que reconstruir el contenedor de Apache.

## 3. Contenedores, Docker Compose, redes y volúmenes

Todo el despliegue está centralizado en el archivo `docker-compose.yml`, el cual define los cinco contenedores, sus puertos, sus volúmenes y su política de reinicio (`restart: always`) para que vuelvan a subir solos si el servidor se reinicia.

| Servicio | Contenedor | Imagen o Build | Puertos publicados | Dependencias |
| :--- | :--- | :--- | :--- | :--- |
| `apacheyphp` | `lisi_apacheyphp` | `Dockerfile` local | `80:80`, `443:443` | `mysql` |
| `mysql` | `lisi_mysql` | `mysql:8.2.0` | `3306:3306` | Ninguna |
| `phpmyadmin` | `lisi_phpmyadmin` | `phpmyadmin:latest` | `8080:80` | `mysql` |
| `sftp` | `lisi_sftp` | `atmoz/sftp` | `2222:22` | Ninguna |
| `proftpd` | `lisi_proftpd` | `Dockerfile` local | `21:21`, `30000-30009:30000-30009` | Ninguna |

Respecto a la red, todos los servicios están conectados a `lisi_network` con driver `bridge`. Gracias a esto, desde PHP y desde phpMyAdmin me conecto a la base de datos usando simplemente el nombre del servicio `mysql` en el puerto `3306`, en lugar de depender de una IP fija que podría cambiar.

En cuanto a la persistencia de datos y archivos compartidos, utilicé bind mounts locales. La carpeta `./html` se monta en `/var/www/html` y `/home/debian/public_html` para que Apache, SFTP y ProFTPD trabajen sobre los mismos archivos. Por otro lado, `./mysql-data` se monta en `/var/lib/mysql` para que las siete tablas de `rutas_pacifico` no se borren si bajo o recreo el contenedor de MySQL.

## 4. Medidas básicas de seguridad

Desde que empecé a subir el proyecto a GitHub tuve cuidado de no exponer datos sensibles. Para lograrlo configuré el archivo `.gitignore` excluyendo `html/config/db.php`, `.env`, la carpeta `mysql-data/`, las llaves en `ssh-keys/` y los archivos de usuarios `ftpusers` y `users.conf`. En lugar de subir la conexión real a la base de datos, dejé únicamente la plantilla `html/config/db.example.php` para que al clonar el proyecto solo se coloque la contraseña `<DB_PASSWORD>`.

Otra medida que apliqué en `docker-compose.yml` fue montar los archivos de configuración de ProFTPD y SFTP (`proftpd.conf`, `ftpusers` y `users.conf`) en modo solo lectura (`:ro`). Así evito que algún proceso dentro de esos contenedores pueda alterar la configuración original del servidor.

## 5. Gestión del repositorio Git

El código y las configuraciones del proyecto se administraron con Git y se respaldaron en GitHub en el repositorio público `https://github.com/ChicuateRamirezGabrielAlexis/rutas-del-pacifico-docker` sobre la rama `main`. En el historial quedaron registrados los avances principales, comenzando con la estructura base de Docker Compose, PHP 8.2, MySQL y phpMyAdmin (`d359084`), seguido de los archivos de configuración de Apache, MySQL, PHP y ProFTPD (`034dc0a`).

Para comprobar en cualquier momento que el repositorio está limpio y que los archivos privados siguen ignorados, utilizo los siguientes comandos:

```bash
git status
git log --oneline -n 5
git check-ignore -v html/config/db.php mysql-data/ ssh-keys/
```

## 6. Bitácora de actividades y evidencias

A lo largo de las semanas del proyecto fui avanzando por etapas: primero armé el `Dockerfile`, el `docker-compose.yml` y los archivos de configuración (`debian.fimaz.net.conf`, `my.cnf`, `php.ini` y `proftpd.conf`); después integré `html/index.php`, `html/api.php` y el script `init_rutas_pacifico.sql`; luego verifiqué la exclusión de archivos sensibles en `.gitignore` y sincronicé con GitHub; y por último realicé las pruebas funcionales completas en el servidor `192.168.1.91`.

### Evidencias del proyecto en funcionamiento

#### Contenedores activos en Debian (`docker ps` en `192.168.1.91`)
![Contenedores Docker en ejecución](img/docker_ps.png)

#### Aplicación web Rutas del Pacífico (`http://192.168.1.91/`)
![Aplicación Web Rutas del Pacífico](img/web_rutas_pacifico.png)

#### Base de datos `rutas_pacifico` en phpMyAdmin (`http://192.168.1.91:8080/`)
![phpMyAdmin rutas_pacifico](img/phpmyadmin_rutas_pacifico.jpg)

#### Repositorio en GitHub (`rutas-del-pacifico-docker`)
![Repositorio GitHub rutas-del-pacifico-docker](img/github_repo.jpg)

#### Conexión FTP listando `public_html` (`192.168.1.91:21`)
![Conexión FTP a public_html](img/ftp_public_html.png)

Para generar el archivo `.zip` de entrega sin incluir archivos ignorados ni la carpeta `.git`, se puede ejecutar directamente:

```bash
git archive --format=zip --output=U5_1_rutas_del_pacifico.zip HEAD
```

# Medical 3D Case Viewer

[中文说明 / Chinese Documentation](README-zh.md)

A **medical 3D case presentation and sharing system** designed for hospitals, clinical teams, and medical education scenarios. Built with [`PHP`](docker/php/Dockerfile:1), [`MySQL`](install/install.php:96), and [`Three.js`](public/assets/js/three.min.js), the project supports **case management, STL upload, server-side asynchronous preprocessing to GLB, secure front-end viewing, and Docker-based deployment**.

### demo 
link: https://3d.czsyyy.cn/v?token=cddaa9000ca8fb4ed363a4c8457ced10
password: `1234`

　
![](https://cnb.cool/cnb/feedback/-/imgs/iJNqKu0d4sgUCof5JvUQrE/5663b78e-6b6c-41ec-80e0-966285d07af3.png)

　 

---

## Highlights

- **Case management backend** for creating, editing, deleting, and organizing cases and model assets
- **STL upload with asynchronous preprocessing** to generate GLB display assets on the server side
- **Secure front-end access** with `none / password / patient_name` verification modes
- **Multi-model 3D viewer** with rotate, pan, zoom, background switching, model interaction, and color adjustment
- **Frontend/backend dual-port isolation**, suitable for hospital environments where only the viewer is exposed publicly
- **Docker deployment** with both development and production compose configurations
- **Node.js preprocessing worker** for automated STL → GLB conversion inside the container

---

## Tech Stack

- Backend: [`PHP`](docker/php/Dockerfile:1) / [`PDO MySQL`](docker/php/Dockerfile:19)
- Database: [`MySQL 8`](install/install.php:96)
- Front-end 3D: [`Three.js`](public/assets/js/three.min.js), [`GLTFLoader`](public/assets/js/GLTFLoader.js)
- Preprocessing: [`Node.js`](docker/php/Dockerfile:10), [`three`](package.json)
- Gateway: [`Nginx`](docker/php/nginx.conf:8)
- Process management: [`supervisord`](docker/php/supervisord.conf)
- Deployment: [`Docker Compose`](docker-compose.yml)

---

## Project Structure

```text
.
├─ app/                      PHP application logic
├─ bootstrap/                bootstrap, helpers, and autoloading
├─ config/                   configuration files
├─ database/migrations/      initialization SQL migrations
├─ docker/php/               PHP + Nginx + Worker container definition
├─ install/                  first-time installation wizard
├─ public/assets/            front-end static assets
├─ scripts/                  worker and STL→GLB processing scripts
└─ storage/uploads/          raw STL assets and processed GLB assets
```

---

## Quick Start

### Deployment

Use [`docker-compose.yml`](docker-compose.yml):

```bash
docker compose up -d --build
```

---

## First-Time Installation

After the container starts, open the installer:

- Front-end installer entry: `http://<host>:8098/install/`

The installation workflow is handled by [`install/install.php`](install/install.php:95), which automatically:
- creates the database
- executes SQL files under [`database/migrations`](database/migrations)
- creates the administrator account
- writes [`.env`](.env)
- creates [`storage/installed.lock`](storage/installed.lock)

---

## Frontend / Backend Port Design

Default design:

- Frontend: `8098`
- Backend: `8099`

The dual Nginx entry points are defined in [`docker/php/nginx.conf`](docker/php/nginx.conf:16) and [`docker/php/nginx.conf`](docker/php/nginx.conf:74).

Recommended deployment strategy:

- **Expose the frontend publicly if needed**
- **Keep the backend accessible only from the intranet**
- **Expose only frontend traffic through router forwarding or reverse proxy**

---

## Intranet / LAN / Public Domain Share Channels

The project supports multiple share channels that administrators can choose manually when generating links and QR codes:

- intranet address
- external LAN IP
- public domain

Configuration file:

- [`config/share_channels.php`](config/share_channels.php)

Environment variables:

- `APP_FRONT_URL`
- `APP_SHARE_PUBLIC_URL`
- `APP_SHARE_DEFAULT_CHANNEL`

This design ensures that shared links and QR codes are **explicitly generated from a selected channel**, rather than always following the current backend access host.

---

## STL → GLB Preprocessing Pipeline

### Workflow

1. The administrator uploads STL files
2. The backend stores raw STL assets
3. A model record is created with status `pending`
4. The worker script [`scripts/process-model-queue.php`](scripts/process-model-queue.php) scans pending models
5. The Node.js script [`scripts/stl-to-glb.mjs`](scripts/stl-to-glb.mjs) converts STL into GLB
6. The frontend viewer only loads processed GLB assets

### Processing Status

- `pending`
- `processing`
- `ready`
- `failed`

Before all display assets are ready, the frontend viewer shows a waiting message instead of falling back to raw STL rendering.

---

## Database Migration and Upgrade

### Fresh Deployment

During first installation, SQL files under [`database/migrations`](database/migrations) are executed automatically.

### Existing Database Upgrade

If you are upgrading an existing deployment, compare the target schema with the SQL files under [`database/migrations/`](database/migrations) and prepare upgrade SQL based on your current database state.

---

## Key Environment Variables

See [`.env.example`](.env.example)

Important variables include:

- `APP_NAME`
- `APP_FRONT_URL`
- `APP_ADMIN_URL`
- `APP_SHARE_PUBLIC_URL`
- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

---

## Security Notes

### 1. The admin backend should not be exposed publicly

The backend entry is defined at [`docker/php/nginx.conf`](docker/php/nginx.conf:74). It is strongly recommended to keep it accessible only from the internal network.

### 2. Shared links follow a “possession-based access” model

If a case uses the `none` verification mode, leaked links create higher risk. In production, the recommended default mode is `password`.

### 3. CDN / proxy cache rules must be configured carefully

The model download endpoint is controlled by [`ViewerController.modelFile()`](app/Controllers/Front/ViewerController.php:131). If you use a CDN, avoid public caching for protected model download routes.

### 4. The installation entry should only be used during initialization

After deployment is completed, it is recommended to restrict `/install/` using gateway or Nginx rules.

---

## License
This project is licensed under the [Apache 2.0](LICENSE) license.
 
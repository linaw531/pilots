# Pilot Registry Deployment

Gunakan Neon PostgreSQL dan Railway Nixpacks, tanpa Docker.

```env
CI_ENVIRONMENT=production
app.baseURL=https://pilots-domain.up.railway.app/
DATABASE_URL=postgresql://...neon.tech/neondb?sslmode=require
DB_SSLMODE=require
APP_ADMIN_PASSWORD=<private password 16+ chars>
API_BEARER_TOKEN=<random secret 32+ chars>
APPS_HUB_URL=https://gsg-domain.up.railway.app/
APPS_WISATA_URL=https://wisata-domain.up.railway.app/
```

`railway.json` menggunakan pre-deploy `php spark migrate --all`, start PHP server, dan health `/health`.

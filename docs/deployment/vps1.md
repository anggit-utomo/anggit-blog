# Production deployment on vps1 (GHCR + Caddy)

This guide covers deploying `anggit-blog` to `vps1` (`deploy@43.157.208.67`) using
pre-built GHCR images, `docker-compose.prod.yaml`, and the existing `utomo_caddy`
reverse proxy. `docker-compose.yaml` remains unchanged for local development.

## Architecture

- **Reverse proxy:** Existing `utomo_caddy` (`caddy:2-alpine`) listening on `:80` and `:443`
- **External Docker network:** `utomoapp_default` (shared with `utomo_caddy`)
- **Internal Docker network:** `internal` (private bridge for `app`, `worker`, `ssr`, and `piper`)
- **Database:** Remote PostgreSQL (`anggit-blog-local-d1adc409.db.pucukpisang.my.id:5432/blog?sslmode=require`), configured via `.env`
- **Images (GHCR):**
  - `ghcr.io/anggit-utomo/anggit-blog-app:latest` (`app` and `worker`)
  - `ghcr.io/anggit-utomo/anggit-blog-ssr:latest` (`ssr`)
- **Excluded services:** `postgres`, `redis`, `traefik`, and `mailpit` are intentionally not included in `docker-compose.prod.yaml`.

Only the `app` container (`container_name: anggit_blog_app`) joins `utomoapp_default`
so `utomo_caddy` can route traffic to it over port `8080`. The `worker`, `ssr`, and
`piper` services stay on the private `internal` network. Both `app` and `worker` share
the `app_storage` volume at `/app/storage`.

## Caddy configuration (`utomo_caddy`)

Add this site block to the `Caddyfile` used by `utomo_caddy`:

```caddy
pucukpisang.my.id {
    reverse_proxy anggit_blog_app:8080
}
```

Reload Caddy after updating the `Caddyfile`:

```bash
docker exec utomo_caddy caddy reload --config /etc/caddy/Caddyfile
```

## Environment configuration (`.env` on `vps1`)

Create `.env` in the deployment directory (default `/opt/anggit-blog`) on `vps1`
with production values. Do not commit `.env`.

Key database variables (read directly from `.env`; nothing is hardcoded in Compose):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pucukpisang.my.id

DB_HOST=anggit-blog-local-d1adc409.db.pucukpisang.my.id
DB_PORT=5432
DB_DATABASE=blog
DB_USERNAME=<db-username>
DB_PASSWORD=<db-password>
PGSSLMODE=require

PIPER_VOICE=en_US-lessac-medium
PIPER_TIMEOUT=180

ENCRYPTION_KEY=<generated-base64-key>
URL_SIGNING_KEY=<generated-signing-key>
LOG_HANDLERS=stream
```

Also configure the production SMTP settings (`MAIL_HOST`, `MAIL_PORT`,
`MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).

## GitHub Actions CI/CD secrets

`.github/workflows/deploy.yml` builds and pushes the `app` and `ssr` targets to
GHCR on every push to `main` (and via manual `workflow_dispatch`), then SSHes into
`vps1` to pull and restart the stack.

Configure these repository secrets in GitHub:

| Secret | Required | Description |
| --- | --- | --- |
| `VPS_HOST` | Yes | `43.157.208.67` |
| `VPS_USER` | Yes | `deploy` |
| `VPS_SSH_KEY` | Yes | Private SSH key authorized for `deploy@vps1` |
| `VPS_PORT` | No | SSH port (defaults to `22`) |
| `VPS_APP_DIR` | No | Remote directory containing `docker-compose.prod.yaml` and `.env` (defaults to `/opt/anggit-blog`) |

## First-time deploy and migrations

On `vps1`:

```bash
cd /opt/anggit-blog
docker compose -f docker-compose.prod.yaml pull
docker compose -f docker-compose.prod.yaml up -d --remove-orphans
docker compose -f docker-compose.prod.yaml run --rm app vendor/bin/marko db:migrate
```

## Smoke checks

```bash
docker compose -f docker-compose.prod.yaml ps
curl -fsS https://pucukpisang.my.id/ | grep -o 'data-server-rendered="true"'
```

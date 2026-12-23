# Docker deployment with RoadRunner and Inertia SSR

The application stack runs in Docker Compose: RoadRunner serves PHP, a Node
service handles Inertia SSR, and a dedicated worker processes Piper audio jobs.
PostgreSQL, Piper, and persistent application storage are also defined in
Compose. The app, SSR, and worker services use the `application` profile so the
existing infrastructure-only Compose workflow remains available.

## VPS setup

1. Install Docker Engine and the Compose plugin on the VPS. Point the DNS A
   record for `pucukpisang.my.id` to the VPS and allow inbound TCP ports 80 and
   443 through the VPS firewall.
2. Copy the repository and create `.env` from `.env.example`.
3. Set `APP_URL=https://pucukpisang.my.id`, set `ACME_EMAIL` to an address for
   Let's Encrypt certificate expiry notices, and replace `POSTGRES_PASSWORD`
   with a strong, unique secret. Configure the SMTP, signing, and encryption
   keys there as well. Do not commit `.env`.
   For Brevo SMTP, use `MAIL_HOST=smtp-relay.brevo.com`, `MAIL_PORT=587`,
   `MAIL_ENCRYPTION=tls`, your Brevo SMTP login as `MAIL_USERNAME`, and the
   Brevo SMTP key as `MAIL_PASSWORD`. Set `MAIL_FROM_ADDRESS` to a sender
   address verified in Brevo. Do not use your Brevo account password.
4. Start the application stack and Traefik:

```bash
docker compose --profile application --profile proxy up -d --build
```

The multi-stage Docker build creates the PHP image, RoadRunner binary, browser
assets, and SSR bundle. Traefik publishes ports 80 and 443, redirects HTTP to
HTTPS, and obtains a Let's Encrypt certificate using HTTP-01. It routes
`pucukpisang.my.id` to RoadRunner. The app is also bound to host loopback at
`127.0.0.1:8080` for local diagnostics; SSR and worker services stay private
to the Compose network.

Apply pending schema migrations after starting the stack:

```bash
docker compose --profile application run --rm app vendor/bin/marko db:migrate
```

The Compose profile sets `INERTIA_SSR_URL=http://ssr:13714`, so PHP reaches the
SSR service over the private network. The queue worker and web service share
the `app_storage` volume for generated audio and other local filesystem data.
PostgreSQL data is persisted separately in `postgres_data`.
Mailpit is not part of the `application` profile, so staging and production use
the SMTP settings from `.env` and do not start a local mail server.
Traefik's certificate data is persisted in the `traefik_letsencrypt` volume.

## Local SMTP testing

Mailpit is available only through the `local` profile:

```bash
docker compose --profile local up -d mailpit
```

For an app running directly on the host, configure
`MAIL_HOST=127.0.0.1`, `MAIL_PORT=1026`, and `MAIL_ENCRYPTION=` in `.env`.
Mailpit's web UI is available at `http://127.0.0.1:8026`. The local-only SMTP
settings should be replaced with the Brevo values above for a Docker staging
or production deployment.

## Smoke check

Confirm all app services are running:

```bash
docker compose --profile application ps
curl -fsS http://127.0.0.1:8080/ | grep -o 'data-server-rendered="true"'
```

RoadRunner serves files in `public/` directly and rejects PHP and `.htaccess`
files from static serving. Its request-size limit, worker recycling limits, and
listener address are in `.rr.yaml`; adjust the YAML directly if the defaults
need to change.

Back up the `postgres_data` volume and the `app_storage` volume. The second
volume contains audio caches and file-backed sessions.

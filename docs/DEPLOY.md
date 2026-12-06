# Putting SoleGlance online

Phones can only install SoleGlance from a public **HTTPS** address. This guide
takes a fresh Linux server to a live, installable site in about 30 minutes.
Everything after step 3 is automatic: database setup, the first admin account,
model downloads, news fetching, HTTPS certificates and push-notification keys.

## 1. What you need

| Item | Recommendation |
|---|---|
| Server | 2 vCPU, **4 GB RAM** (the ML models need it), 40 GB disk, Ubuntu 24.04. Any provider works. A region near your users (Europe or the Middle East for Nigeria and Pakistan) keeps pages fast. |
| Domain | Any domain or subdomain, e.g. `soleglance.example.org` |
| E-mail sending | An SMTP provider for verification and alert e-mails. Gmail works for testing (about 500 a day); use a transactional provider for real users. |

## 2. Point the domain at the server

At your domain registrar, create an **A record** for the domain with the
server's IPv4 address (and an AAAA record if the server has IPv6). Wait until
`ping your-domain` shows the server's address.

## 3. Install Docker and the code

```bash
ssh root@your-server
curl -fsSL https://get.docker.com | sh
git clone https://github.com/Tertsegha1/soleglance-automated.git /opt/soleglance
cd /opt/soleglance
cp .env.example .env
```

## 4. Settings in `.env`

Generate the secrets first:

```bash
echo "APP_KEY=base64:$(openssl rand -base64 32)"
for v in DB_PASSWORD ANALYTICS_TOKEN REVERB_APP_KEY REVERB_APP_SECRET; do echo "$v=$(openssl rand -hex 20)"; done
echo "REVERB_APP_ID=$(shuf -i 100000-999999 -n 1)"
```

Paste the output into `.env`, then set:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://soleglance.example.org

# Public address used by phones and browsers
PUBLIC_HOST=soleglance.example.org
PUBLIC_SCHEME=https
PUBLIC_PORT=443
ACME_EMAIL=you@example.org          # Let's Encrypt certificate notices

ADMIN_EMAIL=you@example.org         # first administrator (password is generated and printed in the logs if left empty)
ADMIN_PASSWORD=

MAIL_HOST=smtp.your-provider.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="noreply@example.org"
```

`SESSION_SECURE_COOKIE=true` is also recommended, so the login cookie is only
ever sent over HTTPS.

## 5. Start it

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose logs -f app        # first start: migrations, admin account, push keys
```

The first start takes 10 to 20 minutes: images are built, and the analytics
service downloads about 1.5 GB of model weights. Caddy fetches the HTTPS
certificate within a minute of the domain resolving to the server.

Check it:

```bash
docker compose exec app php artisan app:check                    # analytics, queues, news sources
docker compose exec app php artisan mail:test you@example.org    # outgoing e-mail
```

Then open `https://your-domain` on a phone, sign in, open the account menu
and choose **Get the app & notifications**.

## 6. Installing on phones

* **Android (Chrome, Edge, Samsung Internet):** an **Install** button appears
  on the Get the app page, or use the browser menu: **Install app**.
* **iPhone and iPad (Safari):** **Share → Add to Home Screen**. Notifications
  on iOS need iOS 16.4 or later and work only in the installed app, so turn
  them on after opening SoleGlance from the home screen.

## 7. Backups

The data lives in two Docker volumes: `mysql` (database) and `storage`
(uploads and push keys). A nightly database dump:

```bash
cat > /etc/cron.daily/soleglance-backup <<'EOF'
#!/bin/sh
cd /opt/soleglance
mkdir -p /var/backups/soleglance
docker compose exec -T mysql sh -c 'mysqldump -usoleglance -p"$MYSQL_PASSWORD" --single-transaction soleglance' \
  | gzip > /var/backups/soleglance/db-$(date +%F).sql.gz
docker run --rm -v soleglance_storage:/s -v /var/backups/soleglance:/b alpine tar czf /b/storage-$(date +%F).tgz -C /s .
find /var/backups/soleglance -mtime +14 -delete
EOF
chmod +x /etc/cron.daily/soleglance-backup
```

Copy `/var/backups/soleglance` off the server regularly (most providers also
offer whole-server snapshots).

## 8. Updates

```bash
cd /opt/soleglance
git pull
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

Migrations run automatically on start. Installed phone apps pick up the new
version the next time they are opened.

## Security checklist

- [ ] `APP_DEBUG=false` and a fresh `APP_KEY`
- [ ] All generated secrets unique to this server
- [ ] Only ports 22, 80 and 443 open (`ufw allow OpenSSH && ufw allow 80,443/tcp && ufw allow 443/udp && ufw enable`)
- [ ] SSH key login only
- [ ] Backups copied off the server
- [ ] The first admin password changed after first login

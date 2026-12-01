# Hostinger KVM VPS Deployment (Docker)

Targets a fresh Hostinger KVM VPS (Ubuntu 22.04/24.04) running this CodeIgniter 4 app in Docker.

## 0. Prerequisites
- VPS IP + SSH root access (Hostinger hPanel → VPS → SSH).
- A domain pointed at the VPS IP (A record). Optional but recommended for HTTPS.
- Local: this repo pushed/cloned or copied to the VPS.

## 1. Install Docker on the VPS
```bash
ssh root@<VPS_IP>
apt-get update && apt-get upgrade -y
apt-get install -y ca-certificates curl gnupg ufw
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg | gpg --dearmor -o /etc/apt/keyrings/docker.gpg
chmod a+r /etc/apt/keyrings/docker.gpg
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.gpg] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo $VERSION_CODENAME) stable" > /etc/apt/sources.list.d/docker.list
apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker
```

## 2. Copy the project to the VPS
From your local machine:
```bash
rsync -avz --exclude='.git' --exclude='writable/logs' --exclude='writable/session' --exclude='writable/cache' /opt/lampp/htdocs/sales-tracker/ root@<VPS_IP>:/opt/sales-tracker/
```
(or `scp -r`, or git clone on the VPS).

## 3. Configure production secrets
On the VPS:
```bash
cd /opt/sales-tracker
# Generate a strong encryption key
echo "encryption.key = hex2bin:$(openssl rand -hex 32)"
# Edit deploy/docker-compose.production.yml:
#   - DB_PASS / MYSQL_PASSWORD (same, strong)
#   - MYSQL_ROOT_PASSWORD (strong)
#   - encryption.key (paste the generated value)
```
Also confirm `CI_ENVIRONMENT=production`.

## 4. Start the stack
```bash
cd /opt/sales-tracker
docker compose -f docker-compose.yml -f deploy/docker-compose.production.yml up -d --build
docker compose ps
# App is on http://<VPS_IP>:8080
```
The MySQL container auto-imports `SalesDB.sql` on first run.

## 5. Run migrations (first deploy only)
```bash
docker compose exec app php spark migrate --all
```

## 6. Put it behind HTTPS (recommended)
Install host-level nginx + certbot, reverse-proxy to the container on 8080:
```bash
apt-get install -y nginx certbot python3-certbot-nginx
# Create /etc/nginx/sites-available/salestracker using deploy/nginx-sales-tracker.conf
# (proxy_pass http://127.0.0.1:8080;)
ln -s /etc/nginx/sites-available/salestracker /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
certbot --nginx -d yourdomain.com -d www.yourdomain.com
```
After HTTPS works, update `.htaccess`/base URL if needed (CI4 auto-detects host).

## 7. Firewall
```bash
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
```
Do NOT expose 3306 or 8080 publicly (production override already removes 3306).

## 8. Hardening
```bash
cd /opt/sales-tracker
bash deploy/harden.sh   # review it first; sets ownership, modules, fail2ban, unattended upgrades
```

## 9. Verify
```bash
curl -I https://yourdomain.com
docker compose logs -f app
```

## Notes
- The Dockerfile removes `.env` so secrets are never baked into the image; they come from compose env vars.
- `writable/` must stay writable by www-data (handled by Dockerfile).
- To update: `git pull` (or rsync), then `docker compose ... up -d --build`.
- Back up the DB: `docker compose exec db mysqldump -u root -p SalesDB > backup.sql`.
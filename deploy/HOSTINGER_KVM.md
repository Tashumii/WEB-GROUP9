# Hostinger KVM VPS Deployment (Docker)

Runs Sales Tracker as three containers on one Hostinger VPS: the web app (PHP + Apache), MySQL, and a
one-off migration that creates the tables. nginx on the VPS adds HTTPS and forwards to the app.
This replaces the older version of this guide: you no longer edit `app/Config/App.php` for the
visitor IP, because Apache reads it from nginx (see `deploy/hostinger/apache-vhost.conf`).

## 0. What you need
- A Hostinger KVM VPS with the **Ubuntu 24.04 with Docker** template (hPanel -> VPS -> Operating
  System). Hostinger's page says it comes with Docker and Docker Compose installed. Changing the OS
  erases the VPS, so do it before you put anything on it.
- A **domain or subdomain** you control, with an A record pointing to the VPS IP. HTTPS is not optional:
  in production the login cookie is marked Secure, so over plain HTTP nobody can sign in.
- These files committed in your project: `Dockerfile`, `.dockerignore`, `deploy/fly/docker-entrypoint.sh`
  (from the Fly pack, used unchanged) and, from this pack, `docker-compose.yml` and `deploy/hostinger/`.
  `fly.toml` and `fly.mysql.toml` are not used here; you can delete them.
- Do not commit a database dump (`SalesDB.sql` is git-ignored): dumps contain password hashes.

## 1. First login and basics
```bash
ssh root@<VPS_IP>
docker compose version          # must print a version; if not: apt-get install -y docker-compose-plugin
apt-get update && apt-get upgrade -y
apt-get install -y nginx certbot python3-certbot-nginx git
```

## 2. Get the project onto the VPS
Push your Docker files to GitHub first, then:
```bash
git clone https://github.com/Tashumii/WEB-GROUP9.git /opt/sales-tracker
cd /opt/sales-tracker
git checkout <branch that contains the Docker files>
```
(For a private repository use a deploy key or a token. From a computer with rsync you can copy the
folder instead: `rsync -avz --exclude='.git' --exclude='.env' --exclude='vendor' --exclude='*.sql' ./ root@<VPS_IP>:/opt/sales-tracker/`.)

## 3. Create the secrets
Run this yourself in your own SSH window, not through an AI tool: it prints the passwords.
```bash
cd /opt/sales-tracker
sh deploy/hostinger/make-env.sh yourdomain.com
```
Copy the four lines it prints into your password manager. `ENCRYPTION_KEY` encrypts every user's 2FA
secret: if it is lost or changed, all 2FA setups stop working. The script refuses to overwrite an
existing `.env` for that reason.

## 4. Start everything
```bash
docker compose up -d --build
docker compose ps
docker compose logs migrate        # should end without errors (the tables are created here)
```
Order is automatic: MySQL starts and becomes healthy, the migration runs once, then the app starts.
Check locally: `curl -I http://127.0.0.1:8080/login` should answer `200`.

## 5. HTTPS with nginx
```bash
cat > /etc/nginx/sites-available/salestracker <<'EOF'
server {
    listen 80;
    server_name yourdomain.com;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        # Overwrite (do not append to) the header so visitors cannot fake their IP.
        proxy_set_header X-Forwarded-For $remote_addr;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
EOF
ln -s /etc/nginx/sites-available/salestracker /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
certbot --nginx -d yourdomain.com
```
Replace `yourdomain.com` everywhere. Certbot adds the HTTPS block and renews the certificate by itself.

## 6. Firewall
```bash
ufw default deny incoming
ufw default allow outgoing
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
```
Docker ignores UFW for the ports it publishes. That is why `docker-compose.yml` binds the app to
`127.0.0.1:8080` and publishes nothing for MySQL. Do not change those to `8080:8080` or `3306:3306`.

## 7. Check it works
1. Open `https://yourdomain.com`, register, create a business, add a product, record a sale.
2. **Visitor IP check.** The per-IP limits (login, register, API) need each visitor's real address:
   ```bash
   docker compose exec db sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" SalesDB -e "SELECT action, ip_address, attempted_at FROM auth_attempts ORDER BY id DESC LIMIT 3"'
   ```
   It should show your own public IP. If it shows `172.x.x.x`, run `docker network inspect sales-tracker_default`
   and put the subnet it shows into `RemoteIPInternalProxy` in `deploy/hostinger/apache-vhost.conf`,
   then `docker compose up -d`. Until that is right, all visitors share one rate-limit bucket.

## 8. Backups
Hostinger backs the VPS up weekly by default, and daily backups are a paid add-on. Take your own
database dump too:
```bash
chmod +x deploy/hostinger/backup.sh
(crontab -l 2>/dev/null; echo '17 3 * * * /opt/sales-tracker/deploy/hostinger/backup.sh') | crontab -
./deploy/hostinger/backup.sh        # run it once now to prove it works
```
Dumps go to `/var/backups/sales-tracker` for 7 days. They sit on the same server, so copy one to your
own computer now and then (`scp root@<VPS_IP>:/var/backups/sales-tracker/SalesDB-<date>.sql.gz .`).

## 9. Updating
```bash
cd /opt/sales-tracker
git pull
docker compose up -d --build
```
Migrations run automatically, and sessions are kept in a volume so people stay signed in.

## 10. Hardening
```bash
apt-get install -y fail2ban unattended-upgrades
systemctl enable --now fail2ban
dpkg-reconfigure -plow unattended-upgrades
```
Once your SSH key works, set `PasswordAuthentication no` in `/etc/ssh/sshd_config` and restart ssh.

## Notes
- Before sharing the site publicly, fix the two bugs from the security review: 2FA is not checked at
  login, and `Users::createMember` lets any business owner guess other users' passwords without a lockout.
- AI pricing advice needs an OpenCode server, which is not part of this stack. Leave `OPENCODE_URL`
  unset; the AI button reports an error, and everything else works. No OpenCode helper files are
  included. If you enable AI later, run a separately secured OpenCode server with all tools denied
  and explicitly wire its URL, password, and model into the app.
- Useful commands: `docker compose logs -f app`, `docker compose restart app`, `docker compose down`
  (keeps your data), and never `docker compose down -v` (that deletes the database).
- Nothing here has been run: it was written without access to a VPS or a Docker build, so the first
  `docker compose up -d --build` is the real test. If it fails, send me `docker compose logs`.

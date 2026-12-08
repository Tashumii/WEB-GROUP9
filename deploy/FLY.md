# Deploying Sales Tracker to Fly.io (organization: unturuzz)

Two small Fly apps: the web app (`unturuzz-sales-tracker`, PHP + Apache) and a private MySQL
(`unturuzz-sales-tracker-db`, with a volume). Run the commands in a terminal on your computer, from the
project folder (macOS/Linux, or Git Bash/WSL on Windows, because of `openssl`).

## 0. Add the files and commit them
Copy `Dockerfile`, `.dockerignore`, `fly.toml`, `fly.mysql.toml` and the `deploy/fly/` folder into the
project root, then commit them. Check that `SalesDB.sql` is **not** in the project: it holds password hashes.

## 1. Install the Fly CLI and log in
```bash
curl -L https://fly.io/install.sh | sh          # Windows PowerShell: iwr https://fly.io/install.ps1 -useb | iex
fly auth login                                  # approve the page that opens in your browser
fly orgs list                                   # confirm the org slug is exactly: unturuzz
fly apps list                                   # make sure neither app below already exists
```
App names are global. If `unturuzz-sales-tracker` is taken, pick another name and change `app`,
`APP_BASE_URL` (and `DB_HOST` if you rename the database app) in `fly.toml`.

## 2. Make the secrets and save them first
Fly cannot show a secret again after you set it, so store these three values in your password manager now.
```bash
DB_PW=$(openssl rand -hex 16)
ROOT_PW=$(openssl rand -hex 16)
ENC_KEY=$(openssl rand -hex 32)
echo "DB_PASS / MYSQL_PASSWORD = $DB_PW"
echo "MYSQL_ROOT_PASSWORD      = $ROOT_PW"
echo "ENCRYPTION_KEY           = $ENC_KEY"
```
`ENCRYPTION_KEY` encrypts every user's 2FA secret. If it is lost or changed, all 2FA setups stop working.

## 3. Start the database
```bash
fly apps create unturuzz-sales-tracker-db --org unturuzz
fly volumes create mysql_data --size 1 --region sin --yes -a unturuzz-sales-tracker-db
fly secrets set -a unturuzz-sales-tracker-db MYSQL_ROOT_PASSWORD="$ROOT_PW" MYSQL_PASSWORD="$DB_PW"
fly deploy -c fly.mysql.toml --ha=false
fly logs -a unturuzz-sales-tracker-db           # wait for "ready for connections", then press Ctrl+C
```

## 4. Launch the web app
```bash
fly apps create unturuzz-sales-tracker --org unturuzz
fly secrets set -a unturuzz-sales-tracker DB_PASS="$DB_PW" ENCRYPTION_KEY="$ENC_KEY"
fly deploy --ha=false
fly status
fly apps open
```
`--ha=false` matters: by default Fly starts two machines, and this app keeps sessions as files on one
machine's disk, so with two machines logins would randomly fail. The deploy first runs
`php spark migrate --all` on a temporary machine, which creates the tables.

## 5. Check it works
1. Open the site, register an account, create a business, add a product, record a sale.
2. **Visitor IP check.** The per-IP limits (login, register, API) rely on seeing each visitor's real
   address. Look at the newest row's `ip_address` in `auth_attempts`:
   ```bash
   fly ssh console -a unturuzz-sales-tracker-db -C "sh -c 'mysql -u root -p\"\$MYSQL_ROOT_PASSWORD\" SalesDB -e \"SELECT action, ip_address, attempted_at FROM auth_attempts ORDER BY id DESC LIMIT 3\"'"
   ```
   It should be your own public IP. If it shows `172.16.x.x` or `fdaa:...`, the proxy range in
   `deploy/fly/apache-vhost.conf` does not match; send me that address and I will adjust it. Until it is
   fixed, all visitors share one rate-limit bucket (for example 5 new accounts per hour in total).

## Everyday commands
| Task | Command |
|---|---|
| Deploy a change | `fly deploy --ha=false` (everyone is signed out, sessions live on the machine) |
| Logs | `fly logs` / `fly logs -a unturuzz-sales-tracker-db` |
| Shell in the app | `fly ssh console` |
| Backup | `fly ssh console -a unturuzz-sales-tracker-db -C "sh -c 'mysqldump -u root -p\"\$MYSQL_ROOT_PASSWORD\" SalesDB'" > backup.sql` (keep it private; it holds password hashes) |
| Custom domain | `fly certs add yourdomain.com`, then update `APP_BASE_URL` in `fly.toml` and redeploy |

## Good to know
- Cost: one always-on web machine, one MySQL machine with a 1 GB volume, plus a short-lived machine
  for each deploy's migration. An org on Fly's Agent plan is limited to 3 machines.
- Before sharing the site publicly, fix the two issues from the security review: 2FA is not checked at
  login, and `Users::createMember` lets any business owner guess other users' passwords without a lockout.
- Nothing here was run: this setup was written without access to Fly or a Docker build, so the first
  `fly deploy` is the real test. If it fails, send me the output of `fly logs`.

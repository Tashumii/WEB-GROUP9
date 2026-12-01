# Hostinger Deployment (Shared Hosting)

## Package
- `/tmp/opencode/sales-tracker-hostinger.zip` (7.1 MB)

## Steps
1. Log in to Hostinger hPanel.
2. Go to **Websites → Manage → File Manager**.
3. Upload the zip to `public_html/` and extract.
4. Rename folder to `sales-tracker` if needed.
5. Create a MySQL database + user in **Databases → Management**.
6. Import `SalesDB.sql` via phpMyAdmin.
7. Edit `public_html/sales-tracker/.env`:
   - `CI_ENVIRONMENT=production`
   - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` from Hostinger
   - `encryption.key=hex2bin:...`
8. Set document root to `public_html/sales-tracker/public` (Hostinger → Advanced → Document Root) or move `public/` contents to `public_html/`.
9. Ensure `writable/` is writable (chmod 755).
10. Visit your domain.

## Notes
- Hostinger shared hosting uses Apache with mod_rewrite enabled.
- PHP version should be 8.2+ (set in hPanel → PHP Configuration).
- Remove `Dockerfile`, `docker-compose.yml`, `tests/`, `docs/` if not needed.

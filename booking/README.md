# PHP Site

The standalone PHP site lives in `html/`.

## Local development

From this directory, run `docker compose up -d --build` and open
[localhost:8700](http://localhost:8700). Changes to `html/` are served immediately.
Run `docker compose down` to stop the site.

Open [phpMyAdmin on localhost:8702](http://localhost:8702) and sign in as
`booking` with password `booking-local`. The local database is `booking`.
Host tools can connect to MySQL on `127.0.0.1:8701`. PHP in Docker uses
`db:3306`. The MySQL volume persists between starts.

## Database migrations

From this directory, run `npm run migrate` to start local MySQL if needed and
apply pending migrations. Put timestamped PHP files in `database/migrations/`.
For example, `2026_12_13_000000_create_example_table.php` could contain:

```php
<?php

return static function (PDO $db): void {
    $db->exec('CREATE TABLE IF NOT EXISTS example (id BIGINT UNSIGNED PRIMARY KEY)');
};
```

The runner applies files in filename order and records each successful file
in the `migrations` table. Add a new file for later schema changes. MySQL can
commit DDL implicitly, so write migrations that can resume safely if they
fail partway through.

For remote migrations, copy `.env.remote.example` to the gitignored
`.env.remote` and fill in the remote MySQL credentials. The database must
already exist and be reachable from Docker. TLS verification is enabled by
default. If the server uses a private CA, save its certificate as
`.remote-db-ca.pem`. For an SSH tunnel, point the connection at the tunnel
and set `REMOTE_DB_TLS=0` if the MySQL connection inside it uses plain TCP.

Run `npm run migrate --remote` or `npm run migrate -- --remote` to apply
pending migrations to that database.

## Deployment

Set `user`, `host`, and `remoteDir` under `sites.booking` in the gitignored
repo-root `deploy.config.json`. Use the `your-site-name` entry in
`../deploy.config.example.json` as a template. Set `remoteDir` to the site's
document root on a PHP-enabled host. For SCP, the directory must already exist.
Set `sshKey` if the host uses key authentication.

From this directory, preview the upload and then deploy.

```sh
npm run deploy:dry
npm run deploy
```

When migration files are present, `npm run deploy` applies pending remote
migrations before uploading site files. Keep schema changes compatible with
the live code during that interval. A failed migration stops the upload, and
dry runs skip migrations. For a files-only deployment, use
`npm run deploy -- --skip-migrate`.

The default SCP preview lists the local upload contents. For a remote diff,
use `npm run deploy:dry -- --transport rsync` with an account that has shell
access and rsync on the server.

The production document root directory must be named after the bare domain.
Point the bare domain and its `www` alias at that document root and enable TLS
for both. Apache uses the directory name to redirect HTTP requests and
requests to the `www` alias to HTTPS on the bare domain. Enable `mod_rewrite`
and allow `FileInfo` overrides for the document root.

# PHP Site

The standalone PHP site lives in `html/`.

## Local development

From this directory, run `docker compose up -d --build` and open
[localhost:8700](http://localhost:8700). Changes to `html/` are served immediately.
Run `docker compose down` to stop the site.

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

The default SCP preview lists the local upload contents. For a remote diff,
use `npm run deploy:dry -- --transport rsync` with an account that has shell
access and rsync on the server.

The production document root directory must be named after the bare domain.
Point the bare domain and its `www` alias at that document root and enable TLS
for both. Apache uses the directory name to redirect HTTP requests and
requests to the `www` alias to HTTPS on the bare domain. Enable `mod_rewrite`
and allow `FileInfo` overrides for the document root.

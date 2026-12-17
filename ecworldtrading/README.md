# EC World Trading

Run these commands from the `ecworldtrading` directory.

```sh
npm run start
npm run wp -- theme list
```

- WordPress lives at <http://localhost:8400/> and its admin lives at <http://localhost:8400/wp-admin/>.
- MariaDB is available at `127.0.0.1:8401` and phpMyAdmin at <http://localhost:8402/>.
- WordPress core and the database use Docker volumes. Theme files live under `wp-content/themes/ecworldtrading/`.
- The static design demo lives under `temp/`.

On a fresh database, finish setup in the browser and activate **EC World Trading** if prompted.

## Deploy the theme

Add an `ecworldtrading` entry to the repository’s gitignored `deploy.config.json`, using the sample entry in `deploy.config.example.json`. Set `remoteDir` to the hosted WordPress installation or its themes directory.

```sh
npm run deploy:dry
npm run deploy
```

The deploy script previews and uploads theme files. Activate the theme from **Appearance → Themes** on the hosted site.

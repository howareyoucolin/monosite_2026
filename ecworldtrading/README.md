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

## Products

WordPress loads `wp-content/mu-plugins/ecworldtrading-products.php` automatically. Copy that file to the same directory on the host and save **Settings → Permalinks** once if the site uses pretty URLs. The theme deploy covers the theme files.

Manage products and nested categories under **Products** in WordPress. Use the editor for the description, care notes, and tables, and set a featured image for each product.
Use the **Homepage** checkbox in the product editor to include a product in Featured Plants. New Arrivals shows the latest eight published products.

Import `cz_postmeta.sql` into the WordPress database through phpMyAdmin before editing prices or item numbers. The custom table is always named `cz_postmeta`. If your host uses a different WordPress table prefix, adjust the references to `wp_posts` and `wp_postmeta` in the SQL file for that host.

Edit both fields in the **Product Details** panel. Saved item numbers appear on product detail pages. Homepage cards display the saved price or “Price on request” when the price is blank.

Run `npm run seed:products` on an installed local WordPress site to populate the eight demo products.

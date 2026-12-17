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

WordPress loads `wp-content/mu-plugins/ecworldtrading-products.php` automatically. Copy the loader and the entire `ecworldtrading-products/` folder into `wp-content/mu-plugins/` on the host. Save **Settings → Permalinks** once if the site uses pretty URLs. The theme deploy covers the theme files.

Manage products and nested categories under **Products** in WordPress. Use the editor for the description, care notes, and tables, and set a featured image for each product.
Use the **Images** tab in the product editor sidebar to add, drag to reorder, and remove product images. The first row is the featured image. Removing every row also clears the featured image. The product page displays each attachment only once.
The All Plants page lives at `/products/`. Each category has its own page at `/products/category/<parent>/<child>/`, and that page includes products from its child categories. Each page lists 20 products, newest first. The header search sends its text as `?q=`, which works on any catalog page. Old `?category=` links redirect to the category's page.
The site needs **Settings → Permalinks → Post name**. After you deploy the updated plugin, save that screen once so the new URLs resolve.
Use the **Homepage** checkbox in the product editor to include a product in Featured Plants. New Arrivals shows the latest eight published products.

Import `sql/cz_postmeta.sql` into the WordPress database through phpMyAdmin before editing prices or item numbers. The custom table is always named `cz_postmeta`. If your host uses a different WordPress table prefix, adjust the references to `wp_posts` and `wp_postmeta` in the SQL file for that host.
If the table already exists and lacks the `product_images` column, run `sql/cz_postmeta_images.sql` once before using the Images tab.

Edit both fields in the **Product Details** panel. Saved item numbers appear on product detail pages. Homepage cards display the saved price or “Price on request” when the price is blank.

Run `npm run seed:products` on an installed local WordPress site to populate the eight demo products.
Run `npm run seed:mock` to add 50 mock products and a nested category tree for testing the All Plants page. The mock products reuse the demo images. Running the command again updates their categories. `npm run seed:mock -- remove` deletes the mock products.

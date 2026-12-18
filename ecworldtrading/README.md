# EC World Trading

Run these commands from the `ecworldtrading` directory.

```sh
npm run start
npm run wp -- theme list
```

- WordPress lives at <http://localhost:8400/> and its admin lives at <http://localhost:8400/wp-admin/>.
- MariaDB is available at `127.0.0.1:8401` and phpMyAdmin at <http://localhost:8402/>.
- WordPress core and the database use Docker volumes. Theme files live under `wp-content/themes/ecworldtrading/`.
- The static demo in `temp/` is for reference only. Skip it when editing or testing the WordPress site unless explicitly asked to work on the demo.

On a fresh database, finish setup in the browser and activate **EC World Trading** if prompted.

## Deploy the theme

Add an `ecworldtrading` entry to the repository’s gitignored `deploy.config.json`, using the sample entry in `deploy.config.example.json`. Set `remoteDir` to the hosted WordPress installation or its themes directory.

```sh
npm run deploy:dry
npm run deploy
```

The deploy script previews and uploads theme files. Activate the theme from **Appearance → Themes** on the hosted site.

## Manager role

`wp-content/mu-plugins/ecworldtrading-manager-role.php` adds a **Manager** role. A Manager can do everything an Editor can, and can also add, edit, delete, and change the role of users. They can assign any role except Administrator, including Manager. A Manager cannot edit, delete, or change the role of an Administrator. Plugins, themes, and settings stay limited to Administrators. The same file retires the Author and Contributor roles. Neither role appears in any role dropdown. Each one is deleted once no user holds it, so first move any remaining Authors or Contributors to another role under **Users**. `npm run deploy` does not upload mu-plugins, so copy the file to `wp-content/mu-plugins/` on the host by hand. The role is created on the first request after the copy.

## Search titles and descriptions

Every page title reads “EC World Trading - <page>”, and every page has a search description. `wp-content/themes/ecworldtrading/inc/seo.php` sets both. Pages, posts, and products have an **SEO** box in the editor, where you can override the title or the description. If you leave a field blank, the title comes from the page title, and the description comes from the excerpt or the start of the content. A category's description comes from its **Description** field under **Products → Categories**. The descriptions for Contact, Wholesale Inquiry, Login, and Cart are set in `ecworldtrading_virtual_pages()`. Search engines are told to skip Login, Cart, and catalog search results.

## About Us page

Create a page with the slug `about-us` and choose the **About** template. The header and footer link to it once it is published. The page's editor content is the main text. The page's featured image, meant to be a warehouse photo, appears beside it, and its caption appears below the image. The page excerpt, set in the page sidebar, appears under the title. The category links and the wholesale call to action come from the template and the catalog.

## Pages served by the theme

Login (`/login/`), Cart (`/cart/`), Contact Us (`/contact/`), and Wholesale Inquiry (`/wholesale-inquiry/`) need no page in wp-admin. The theme registers their URLs and renders `pages/login.php`, `pages/cart.php`, `pages/contact.php`, and `pages/wholesale-inquiry.php`. Edit their text in those files. To add another page like these, add an entry to `ecworldtrading_virtual_pages()` in `functions.php` and create its template under `pages/`. If the URL rules are missing after a deploy, the theme rebuilds them on the next request.

The wholesale inquiry form is shared by the home page and the Wholesale Inquiry page through `template-parts/wholesale-form.php`. The Work with us card is shared by About and Contact through `template-parts/work-with-us.php`.

## Products

WordPress loads `wp-content/mu-plugins/ecworldtrading-products.php` automatically. Copy the loader and the entire `ecworldtrading-products/` folder into `wp-content/mu-plugins/` on the host. Save **Settings → Permalinks** once if the site uses pretty URLs. The theme deploy covers the theme files.

Manage products and nested categories under **Products** in WordPress. Use the editor for the description, care notes, and tables, and set a featured image for each product.
Use the **Images** tab in the product editor sidebar to add, drag to reorder, and remove product images. The first row is the featured image. Removing every row also clears the featured image. The product page displays each attachment only once.
The All Plants page lives at `/products/`. Each category has its own page at `/products/category/<parent>/<child>/`, and that page includes products from its child categories. Each page lists 20 products, newest first. The header search sends its text as `?q=`, which works on any catalog page. On a category page, it searches only that category. A product matches when every search word appears in its name, description, item number, or category names, including parent categories. The words can come in any order, and plurals match the singular, so “pet friendly ferns” finds ferns in Pet-Friendly Plants. An item number matches with or without its hyphen, so “mk025” finds MK-025, and that product appears first. Matches in the product name rank next. Old `?category=` links redirect to the category's page.
The site needs **Settings → Permalinks → Post name**. After you deploy the updated plugin, save that screen once so the new URLs resolve.
Use the **Homepage** checkbox in the product editor to include a product in Featured Plants. Featured Plants shows the eight newest products with that box ticked. New Arrivals shows the eight newest published products.

Import `sql/cz_postmeta.sql` into the WordPress database through phpMyAdmin before editing prices or item numbers. The custom table is always named `cz_postmeta`. If your host uses a different WordPress table prefix, adjust the references to `wp_posts` and `wp_postmeta` in the SQL file for that host.
If the table already exists and lacks the `product_images` column, run `sql/cz_postmeta_images.sql` once before using the Images tab.

Edit both fields in the **Product Details** panel. Saved item numbers appear on product detail pages. Homepage cards display the saved price or “Price on request” when the price is blank.

Run `npm run seed:products` on an installed local WordPress site to populate the eight demo products.
Run `npm run seed:mock` to add 50 mock products and a nested category tree for testing the All Plants page. The mock products reuse the demo images. Running the command again updates their categories. `npm run seed:mock -- remove` deletes the mock products.

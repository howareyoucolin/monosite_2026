# deyutcm — local WordPress

`wp-content/themes/` is the only part of the site committed here. WordPress core
comes from the Docker image, and the database is a local copy pulled from prod.

## First run

    npm run pull:db       # copy the prod database into the local one
    npm run pull:files    # fetch uploads/ and plugins/ from prod
    npm run dev           # start the site

Then open http://localhost:8300 (admin at `/wp-admin`, using the real site's
logins, since the users table came from prod).

### Getting `pull:db` access to prod

The prod DB user's grant rejects connections from arbitrary IPs, so the pull
needs one of two things. The script supports both and tells you which is missing:

1. **Direct** — allow this machine's IP on the database user in the hosting
   panel, then leave `PROD_SSH` empty in `.env`. The dump then runs from here
   through a throwaway `mariadb` container; no SSH, no password prompt.
2. **Over SSH** — set `PROD_SSH=user@host` in `.env`. This needs *real shell
   access* on that account. An SFTP-only account authenticates fine but cannot
   run commands, which looks like a silent hang; the script now detects that and
   says so. `ssh-copy-id` on that host avoids retyping the password.

## Scripts

### Character wiki

With the Kungfu 2026 theme active, use **Characters → Add New Character** in
WordPress admin. Character pages use a form rather than requiring JSON editing:

- Profile and power fields accept measurements, ranks, descriptions, and `?` for unknowns.
- Enter height and weight as numbers only; labels show **Height (cm)** and
  **Weight (lb)** in admin and on the page. Older matching unit suffixes are
  stripped when loading/importing, without converting between units.
- **Power states** supports 1–100 named states with Add, Remove, Move up, and
  Move down controls. Each state has its own rank, strength, agility, wisdom,
  skills, and optional fighting style, signature technique, and activation description.
  Names must be unique. Multiple states appear as comparison columns in one
  horizontally scrollable table on small screens. The last state cannot be removed.
  Only the five ratings appear in the table. Fighting style, signature technique,
  and description/activation appear as prose under **Skills & abilities**, grouped
  by state when applicable. Existing JSON and form fields retain their values.
- **Character type** is a dropdown with **Main Character** and **Side Character**.
  It is stored as `profile.character_type` in JSON and displayed in the profile table.
  Older profiles default to Main Character (including Canelo and Robinson); choose
  Side Character for minor or unnamed figures such as RamenHood's daughter or Lazy Guy.
- Appearance includes a portrait picker and gallery picker; an existing featured portrait is used when no form portrait is supplied.
- Personality has traits, a description, and motivations.
- Abilities, weapons, equipment, background, relationships, and references have repeatable
  entries with Add, Remove, Move up, and Move down buttons.
- **Import / Export JSON** accepts a complete profile, fills the form for review, and
  can export, copy, or download the current values. Import does not publish or save.
  Lists such as nicknames, traits, and affiliations are JSON arrays and appear as
  one-entry-per-line fields in the form. Prose is plain text, with paragraph breaks.

Use **Update** or **Publish** to save the form. New characters default to **Use the
structured profile layout**. Existing pages keep their previous layout until that
option is enabled. Their previous page content remains available in a collapsible
editor, and disabling the option restores it. Earlier profile custom fields seed the
new form without changing the original metadata. The structured document and layout
choice participate in WordPress revisions. Chapters retain their existing editor.

The public character template renders the structured data once, with profile and
power tables followed by the shared biography sections. Missing power ratings appear as `—`.
It does not also render the previous body, so imported profiles cannot duplicate its
tables. Existing content-authored profile tables take precedence over automatic
metadata tables in the legacy layout.

A ready-to-import Canelo example lives in `drafts/canelo.json`; unknown facts and
unestablished ratings use `?`. The field definitions and server validation are in
`inc/character-profile.php`, the form is in `js/character-editor.js`, and the shared
public view is in `template-parts/character-profile.php` inside the theme.

Power data now uses a list, for example:

```json
"power": [
  {"name": "Local Hero State", "strength": "—", "fighting_style": "Unarmed"},
  {"name": "Gangster State", "strength": "—", "fighting_style": "Two wrenches"}
]
```

Old imports with a single flat `power` object still work: their five ratings become
one **Base State**. Reading a legacy profile does not rewrite its stored document;
the next form export or save uses the list format. Include every state when replacing
a full profile through MCP. `drafts/sean-power-states.json` contains a complete Sean
import with two named states and his updated measurements.

With the local WordPress containers running, run the integration checks with:

    docker compose run --rm -v "$PWD/scripts:/tmp/kungfu-tests:ro" wpcli eval-file /tmp/kungfu-tests/test-character-profile.php
    docker compose run --rm wpcli eval-file wp-content/themes/kungfu_2026/tests/character-power-states.php

The checks create and delete a temporary local character, exercising validation,
authorization, save/read behavior, legacy preservation, safe rendering, and revision
restoration. They refuse to run against a non-local site.

Published entries appear in two alphabetical, names-only groups at `/characters/`, with individual pages
at `/characters/{slug}/`. Characters are separate from chapter posts and arc
tags. Run `npm run seed` (or `npm run seed:local`) to add **Characters** to the
sidebar menu. This repeatable seeder preserves existing menu links and character
content, creates a primary menu with Home if none exists, and adds the character
archive link without duplicating it on later runs. The native archive menu item
uses the current site domain. There is no separate static Page to maintain: the
directory automatically lists **Main Characters** and **Side Characters**, each
alphabetically sorted with linked names only. It loads all published entries so
the two groups are complete, without portraits, descriptions, or pagination.

Check directory grouping and visibility locally with:

    docker compose run --rm wpcli eval-file wp-content/themes/kungfu_2026/tests/character-directory.php

After deploying the updated theme, run `npm run seed:prod` (or
`npm run seed -- --prod`) to seed the production menu over SSH. This reads
`sites.kungfu` from `../deploy.config.json`, or the file specified by
`DEPLOY_CONFIG`, just like deployment. Production needs WP-CLI installed and
Kungfu 2026 already active. The command does not deploy or activate themes.
Use `npm run seed:prod -- --dry-run` to check the target without connecting or
changing anything. Plain `npm run seed` only changes the local Docker database.
Registration lives in the theme, so it requires
Kungfu 2026 to remain active. On an existing site, the first administrator visit
after deploying the theme refreshes the new permalink routes automatically.

### Commands

| script | what it does |
| --- | --- |
| `npm run dev` | build + start, logs in foreground |
| `npm run start` | same, detached |
| `npm run stop` | stop; local database survives |
| `npm run logs` | tail the WordPress container |
| `npm run wp -- <args>` | run any wp-cli command |
| `npm run seed` / `npm run seed:local` | add Characters to the local sidebar menu; safe to repeat |
| `npm run seed:prod` | add Characters to the production sidebar menu over SSH; safe to repeat |
| `npm run pull:db` | fresh dump from prod, then import |
| `npm run pull:db <file.gz>` | re-import an earlier dump from `backups/` |
| `npm run pull:files` | fetch `uploads/` and `plugins/` from prod |
| `npm run pull:uploads` | just `uploads/` |
| `npm run pull:plugins` | just `plugins/` |
| `npm run deploy` | push `wp-content/themes/` up to prod (asks first) |
| `npm run deploy:dry` | show what a deploy would change, then stop |
| `npm run reset` | drop the local database and WP core volumes |

## The database

Local MariaDB, published on **8301**, so a GUI client can connect:

    host 127.0.0.1   port 8301   user deyutcm   password deyutcm   db deyutcm

phpMyAdmin runs alongside it at **http://localhost:8302** and signs itself in
against the same local credentials — no login screen. Its upload limit is raised
to 512M so a dump from `backups/` can be imported through the browser.

Since it is local, edit posts, activate plugins, and change settings freely —
nothing reaches the live site. `pull:db` only ever *reads* prod, with
`--skip-lock-tables` so the live site is never locked by the dump. Dumps are kept
in `backups/` (gitignored) so you can roll back without hitting prod again.

The imported database holds the live domain in `siteurl`/`home`. `WP_HOME` and
`WP_SITEURL` are set as constants in `docker-compose.yml`, which overrides that
so the copy serves on localhost — no search-replace needed, and nothing is
written back.

## wp-cli

    npm run wp -- plugin list
    npm run wp -- option get blogname

Note the `--`, which passes the arguments through to wp-cli.

## What is committed

Only `wp-content/themes/` and the `index.php` guards. Plugins, uploads, and
`upgrade/` are gitignored — they stay on disk and are still mounted, but are not
tracked.

One consequence: a fresh clone has no plugin files while an imported database
still lists them as active, so opening wp-admin → Plugins makes WordPress
deactivate them. Harmless locally (it only drifts the local copy) — run
`npm run pull:files` before touching that screen.

## Pulling files from prod

    npm run pull:files              uploads and plugins
    npm run pull:uploads            just uploads
    npm run pull:plugins            just plugins
    ./pull-files.sh themes          themes (overwrites tracked files — careful)
    ./pull-files.sh --delete ...    also remove local files that are gone on prod

Read-only on the prod side, over SSH. It uses `rsync` when the remote has it and
falls back to `tar` over the SSH pipe when it does not, so repeat pulls only move
what changed. The remote site root is `PROD_WP_DIR` in `.env`; leave it empty and
the script looks for `~/*/wp-content` itself, reporting what it found.

## Deploying themes to prod

Themes are the only thing this repo pushes upward. Plugins, uploads, and the
database are never sent.

    npm run deploy:dry              show what differs from prod, change nothing
    npm run deploy                  push every theme, after confirming
    npm run deploy -- mytheme       push just one theme
    npm run deploy -- --delete      also remove theme files that are gone locally
    npm run deploy -- --yes         skip the prompt (for scripted runs)

The push is incremental: `rsync` compares against prod and moves only what
changed, printing that list and waiting for a `y` before it writes anything. A
theme prod has never seen is flagged as `new on prod` before the upload. Hosts
without a remote `rsync` fall back to `tar` over the SSH pipe, which cannot diff
— it says so and asks before overwriting.

Target settings live in the repo-root `deploy.config.json` (gitignored) under the
`deyutcm` site key, the same file and shape `usaxy/deploy.sh` uses:

    "deyutcm": {
      "sourceDir": "wp-content/themes",
      "transport": "rsync",
      "user": "ssh-user",
      "host": "yourserver.example.com",
      "remoteDir": "/home/ssh-user/example.com",
      "port": 22
    }

`remoteDir` can point at the site root, its `wp-content`, or `wp-content/themes`
— the script probes for the themes directory. Add `"sshKey"` to use a key
instead of a password. Every setting also has a flag (`--host`, `--remote-dir`,
`--identity-file`, …); run `./deploy.sh --help` for the list.

Nothing here writes to prod's database, so `home`/`siteurl` are untouched by a
deploy. `themes/` holds exactly one theme — `twentysixteen`, the site's own fork
of Twenty Sixteen 1.1, which is what prod serves — so a bare `npm run deploy`
pushes that and nothing else. The stock Twenty Twenty-One/Two/Three copies that
used to sit beside it were removed; recover them from commit `06db8d4` if a
default theme is ever needed as a fallback.

## Layout

- `package.json` — the npm scripts above; no dependencies, nothing to install.
- `pull-db.sh` — what `pull:db` runs.
- `deploy.sh` — what `deploy` runs; pushes `wp-content/themes/` only.
- `.env` — prod credentials, used only for dumping. Gitignored.
- `backups/` — timestamped dumps. Gitignored.
- `wp-content/` — bind-mounted into the container. Only `themes/` is tracked.
- `Dockerfile` — strips the themes/plugins bundled in the upstream image so the
  entrypoint cannot copy them into `wp-content/` on first boot.
- WordPress core and the database live in Docker volumes, not on disk here.

## Notes

The committed plugins are old (Yoast 7.9, Akismet 4.0.8) and emit PHP warnings on
PHP 8.2. Nothing fatal — the front end and admin both render — but that is why
`WORDPRESS_DEBUG` is on. Drop the PHP version in `Dockerfile` if the noise gets in
the way.

### Character access through MCP

The existing authenticated MCP endpoint also exposes:

- `get_character_schema` — read the JSON format used by the admin form.
- `search_posts` with `post_type: "character"` — find an entry by title.
- `get_character_for_editing` — read the full profile and `profile_revision`.
- `add_character` — create a structured character; defaults to a draft and a preview.
- `update_character` — update the full profile or its publication status, slug,
  excerpt, or layout. Omitted arguments remain unchanged. Supplying `profile`
  replaces the full document, so include all values to retain.

Character writes default to `dry_run: true`. Preview first, then apply the same
request with `dry_run: false` after the existing MCP `POST` confirmation. Updates
require the exact `profile_revision` from the character reader. The profile is a
JSON object in the same format as `drafts/canelo.json` and `drafts/robinson.json`;
its `name` is the WordPress title. Missing facts may use `?`. WordPress capability
checks still apply, including separate permission to publish. Allowed explicit
publication statuses are `draft`, `pending`, `publish`, and `private`; omitted
status is preserved during updates. Existing scheduled entries keep their current
status unless an allowed status is explicitly requested.

The connector has **no delete or trash tools**. Unknown write arguments, `trash`
status, arbitrary post types, and arbitrary metadata writes are rejected. During
MCP requests, WordPress deletion capabilities and record/attachment delete/trash
hooks are blocked as well. This restriction does not change the owner's normal
WordPress admin permissions. Content and profile fields can still be edited or
replaced; entries cannot be deleted through MCP. Normal revision retention may
prune historical revisions.

Character updates lock the post and metadata rows, reject stale fingerprints,
and save a native pre-edit revision with the prior profile JSON and layout choice.
The previous body content remains intact. Deploy the theme through the existing
process, then refresh/reconnect the MCP client to discover the new tools. Server
version `0.9.0` advertises ten tools in total; the server URL and authentication
are unchanged.

Local regression checks:

    docker compose run --rm wpcli eval-file wp-content/themes/kungfu_2026/tests/mcp-characters.php
    docker compose run --rm wpcli eval-file wp-content/themes/kungfu_2026/tests/mcp-block-editing.php
    docker compose run --rm wpcli eval-file wp-content/themes/kungfu_2026/tests/mcp-search.php
    python3 wp-content/themes/kungfu_2026/tests/mcp-character-concurrency.py
    python3 wp-content/themes/kungfu_2026/tests/mcp-concurrency.py

These checks use temporary local fixtures and remove them outside MCP after the
checks; they refuse to run against a live site.

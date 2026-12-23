# genaro.com.do: portfolio

Source code for my portfolio site, **genaro.com.do**. It's a WordPress site built from scratch, with no base theme and no page builder:

- **Block theme** with `theme.json`. Every text on the home page can be edited in the admin.
- **Two dynamic blocks** (React in the editor, PHP on the page). *Projects* shows my stores, websites, brands and products from a custom post type, in four layouts. *Year bar* draws a job on a timeline that keeps growing until today.
- **English and Spanish** with Polylang. Texts are translated one by one; links, images and sizes are shared, so they are edited once. A project without a translation appears in English.
- **SEO without a big plugin**: description, sharing tags and structured data come from what is written in the admin. The rest (title, sitemap, canonical) is WordPress itself.
- **One command to rebuild the site**: a WP-CLI script turns an empty WordPress into this one, in both languages, with its 34 projects and their images.
- **GitHub Actions** on every push: code standards, a build, and a smoke test on a fresh WordPress.

## Stack

| Area | Tools |
| --- | --- |
| CMS | WordPress, PHP 8.3 |
| Languages | [Polylang](https://wordpress.org/plugins/polylang/) |
| Local environment | [`@wordpress/env`](https://www.npmjs.com/package/@wordpress/env) (Docker) |
| Front end | Block theme, `theme.json`, React blocks, plain CSS and JavaScript |
| Quality | PHPCS (WordPress Coding Standards, PHPCompatibility), ESLint, Stylelint |
| CI | GitHub Actions |

## Run it locally

Requirements: Docker Desktop and Node.js 22+.

```bash
npm install
npm run build
npm run env:start
npm run seed
```

`npm run seed` creates what is missing and never touches content you already have. Add `-- --force` to overwrite the home page, the projects and the case studies.

The site runs at <http://localhost:8888> (admin at `/wp-admin`). To stop it:

```bash
npm run env:stop
```

Port busy? Create a `.wp-env.override.json` file (it's git-ignored) with another port, e.g. `{ "port": 8890 }`.

## Check the code

```bash
composer install
composer lint       # PHP
npm run lint:js
npm run lint:css
npm run check       # Smoke test. Another port: npm run check -- http://localhost:8890
```

## Put it on a server

```bash
npm run package     # Makes dist/genaro-portfolio.zip
```

Unzip it in the WordPress folder, install Polylang, activate the plugins and run `wp-content/seed/seed.sh` once with WP-CLI. Delete `wp-content/seed` afterwards.

To update a site that is already running, copy `dist/genaro-update.tar.gz` and `dist/update-server.sh` to the server and run the script. It keeps the texts edited in the admin.

### Automatic deploys

Every push to `main` that passes CI publishes the theme and the plugins on genaro.com.do.

- The key kept in GitHub belongs to a user that can only run [one script](bin/deploy/deploy-genaro) on the server.
- The package is unpacked as the user of the site, and its PHP is checked before anything changes.
- If the site does not answer well afterwards, the previous version comes back and the run fails.
- Texts, images and the database are never touched: they are edited in the admin.

`bin/deploy/setup.sh` sets it up once: server user, key and GitHub secrets.

## Structure

```
theme/                        Block theme (mounted as wp-content/themes/genaro)
plugins/portfolio-projects/   Project post type, its editor panel and the two blocks
plugins/portfolio-seo/        Description, sharing tags, structured data and hidden user names
plugins/case-study-block/     Case study post type
bin/seed.sh                   Turns an empty WordPress into this site
bin/check.sh                  Smoke test
bin/package.sh                Makes the zip for the server
bin/content/                  Starting content in English, with the Spanish texts in es/
.github/workflows/ci.yml      Checks that run on every push
.wp-env.json                  Local environment
```

## License

[GPL-2.0-or-later](LICENSE), like WordPress itself.

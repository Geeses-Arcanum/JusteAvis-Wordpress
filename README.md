# JusteAvis for WordPress

Show the customer reviews from your [JusteAvis](https://justeavis.com/) page on a WordPress site, and add a button that asks for new ones. There are two blocks and two shortcodes. You need a JusteAvis account, which is a paid service; the plugin itself is free.

For installation, settings, shortcode attributes and the external services it uses, see [readme.txt](readme.txt).

## Screenshots

The reviews on a page, shown with sample data:

![A WordPress page titled "What our customers say" with two sample reviews and a "Leave a review" button](.wordpress-org/screenshot-1.png)

The testimonials block in the editor, with its settings in the sidebar:

![The WordPress block editor with the JusteAvis testimonials block selected](.wordpress-org/screenshot-2.png)

Settings > JusteAvis, where you paste the embed code once:

![The JusteAvis settings page with the connected workspace and the embed code field](.wordpress-org/screenshot-3.png)

## What is where

| Path | What it is |
|---|---|
| `juste-avis.php`, `includes/`, `blocks/`, `assets/`, `uninstall.php`, `readme.txt`, `LICENSE` | The plugin. There is no build step, and `assets/editor.js` is the source. |
| `.wordpress-org/` | Icons, banners and screenshots for the WordPress.org page. They are not in the zip. |
| `tests/` | The tests. They are not in the zip. |
| `bin/build` | Writes the installable zip. |
| `compose.yaml` | A local WordPress with this folder installed as the plugin. |

The plugin supports WordPress 6.5 and PHP 7.4 or newer. The tests need a newer PHP, so run them with the container below.

## Local WordPress

```bash
docker compose up -d
docker compose run --rm cli wp core install --url=http://localhost:8081 --title="JusteAvis test" --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
docker compose run --rm cli wp plugin activate juste-avis
```

Open http://localhost:8081/wp-admin and sign in with `admin` / `admin`. Then paste an embed code from the JusteAvis widget editor under Settings > JusteAvis. `docker compose down -v` removes the site and its data.

## Tests

```bash
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer -v "$PWD":/app composer:2 sh -c 'composer install && composer test'
```

`tests/attributes.json` lists the widget attributes the plugin offers. The JusteAvis app keeps the same file and fails its own tests when the widget changes. When that happens, update `includes/attributes.php` and `tests/attributes.json` here, then copy the JSON file to the app.

## Release

1. Set the new version in `juste-avis.php` (twice), `readme.txt` (`Stable tag`) and both `block.json` files, and add a changelog entry to `readme.txt`. The tests fail if one is missing.
2. Run the tests and commit.
3. Run `bin/build`, install `dist/juste-avis.zip` on a WordPress site and run [Plugin Check](https://wordpress.org/plugins/plugin-check/) on it.
4. Tag the commit with the version number and attach the zip to a GitHub release:

   ```bash
   git tag 0.1.0 && git push origin 0.1.0
   bin/build 0.1.0
   gh release create 0.1.0 dist/juste-avis.zip --verify-tag --title 0.1.0
   ```

5. Once the plugin is on WordPress.org, commit the contents of the zip to SVN `trunk` and `tags/<version>`, and `.wordpress-org/` to `assets`. The WordPress.org slug must be `juste-avis`, the text domain. WordPress.org proposes one from the plugin name when you first submit, and it can't be changed after approval.

## License

GPL-2.0-or-later, like WordPress. See [LICENSE](LICENSE).

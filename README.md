# WP Share Bar

A tiny WordPress plugin that adds a row of social share buttons to the top and bottom of every blog post and event, including new ones, automatically.

![WP Share Bar](docs/screenshot.png)

- Buttons: LinkedIn, Facebook, X, WhatsApp, Email, Copy link
- Inline SVG icons with brand-colour hover, responsive, no external requests
- No tracking, no third-party scripts, no settings to configure
- On single blog posts and, when the site has an `event` post type, single events; only in the main loop (not feeds or excerpts)
- Posts that already contain a hand-made bar (`data-ss-share`) are skipped

## Install

1. Download `wp-share-bar.zip` from this repo.
2. WordPress admin: Plugins > Add New > Upload Plugin, then activate.

## Customise

Disable on a given post:

```php
add_filter( 'wp_share_bar_enabled', function ( $enabled, $post_id ) {
	return $post_id === 123 ? false : $enabled;
}, 10, 2 );
```

Choose the post types:

```php
add_filter( 'wp_share_bar_post_types', function ( $types ) {
	$types[] = 'product';
	return $types;
} );
```

Colours are CSS custom properties (dark card by default), so a theme can restyle the bar with one rule:

```css
.ss-share{--ssb-bg:#173a2a;--ssb-label:#dfc58f;--ssb-accent:#c6a15b;--ssb-copy:#c6a15b;--ssb-msg:#dfc58f}
```

Available: `--ssb-bg`, `--ssb-border`, `--ssb-label`, `--ssb-btn-bg`, `--ssb-btn-border`, `--ssb-btn-color`, `--ssb-accent`, `--ssb-accent-text`, `--ssb-copy`, `--ssb-msg`.

## Changelog

- 1.1.0: share bar on events too (when an `event` post type exists), `wp_share_bar_post_types` filter, colours as CSS custom properties, visible keyboard focus.
- 1.0.0: first release.

## License

GPL-2.0-or-later

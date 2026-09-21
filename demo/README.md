# Retropen: demo content

`demo/demo-import.php` fills an empty site (with this theme active and Classic Editor installed) with demo content. It adds 50 posts, galleries, video embeds, code listings, threaded comments, authors, menus, sidebar widgets, and Customizer settings. Run it with WP-CLI from the WordPress root:

```
wp eval-file wp-content/themes/retropen/demo/demo-import.php            # import
wp eval-file wp-content/themes/retropen/demo/demo-import.php reset      # delete demo content, then import again
wp eval-file wp-content/themes/retropen/demo/demo-import.php purge      # delete demo content and restore previous settings
wp eval-file wp-content/themes/retropen/demo/demo-import.php verify     # check the demo content without changing anything
```

Optional arguments (positional, can be combined):

- `count=N`: import only the first N posts (pages, menus, and settings are always created).
- `seed=N`: make every random choice repeatable (default `seed=1`).
- `no-comments`: skip comment generation.

Images are downloaded from picsum.photos and cached in `$TMPDIR/retropen-demo-cache`. The importer won't run on multisite, and it refuses to run a second time unless you pass `reset` or `purge`.

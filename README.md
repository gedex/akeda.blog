# akeda.blog

- `theme/`: the WordPress block theme.
- `static/`: the original static pages, kept as the design reference.
- `local/`: posts and setup for the local test site.

## Test locally

Run `bun run start`, then open http://127.0.0.1:9400. You are logged in as an admin. It uses WordPress Playground, so it needs no Docker or database. Set `PORT` to use another port.

Changes to files in `theme/` show on reload. Changes made in wp-admin are lost when the server stops, so copy anything worth keeping into `theme/`.

`python3 local/fetch-posts.py` refreshes the copied posts from akeda.blog.

## Build the upload

Run `bun run zip`. It writes `dist/akeda.zip`. Follow the setup steps in `theme/readme.txt` after activating it.

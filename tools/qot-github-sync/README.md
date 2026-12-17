# QOT GitHub Sync

A small helper plugin for test sites (such as a saved WordPress Playground). It is not for WordPress.org.

**Tools > QOT GitHub Sync** lists every plugin and theme in this repo:

- **Update / Pull again / Install from GitHub** replaces the copy on the site with the latest version from GitHub and keeps its settings. Plugins are switched on after pulling; themes are left for you to activate.
- **Readme** opens **Tools > QOT Readme Preview**, which shows the plugin's `readme.txt` laid out the way its WordPress.org page will look: banner, icon, description, screenshots, FAQ and changelog, plus checks for the short description length, tags, screenshot captions, the Stable tag and the changelog.

The Plugins screen also has a **Readme preview** link under each QOT plugin.

The readme is read fresh from GitHub each time, so after a change is pushed, just reload the page.

## Update available

Each row compares the copy on the site with GitHub, file by file, and shows **Update available** (with the new version number when it changed) or **Up to date**. Any changed, added or removed file counts, even if the version number wasn't raised. Click **Update** to pull it. Nothing updates on its own.

The tool lists itself under **Tools**, so it shows its own updates the same way.

## Private repo for work in progress

Released plugins and themes live in this public repo. Work that isn't released yet lives in a private repo (`quickonlinetips/qot-dev`), so nobody else can see it.

To read the private repo, the site needs a GitHub token. At the bottom of **Tools > QOT GitHub Sync**, under **Private repo**:

1. Type the private repo as `owner/name`.
2. Paste a **fine-grained** GitHub token with access to **only that repo** and **Contents: Read-only**. Make it on GitHub under Settings > Developer settings > Personal access tokens > Fine-grained tokens.
3. Click **Save private repo settings**.

The page shows two parts: **Work in progress** (from the private repo) at the top and **Released** (from this repo) below. When a folder is in both repos, the public one is used. The token also lifts GitHub's limit from 60 to 5,000 reads an hour, so "too many requests" stops happening. The token can also go in `wp-config.php` as `define( 'QOT_SYNC_TOKEN', '...' );`.

When a plugin is released, move its folder from the private repo to this one in the same step, so it is only in one place.

## Keeping track of work in progress

Each work-in-progress row has a **heart** and a **Ready for release** button:

- Click the heart on the ones you're working on now. They move to the **Working on** list at the top.
- Click **Ready for release** when one is done. It moves to the **Ready for release** list.
- Click either again to take the mark off.

The marks are saved on the site where you click them, not on GitHub.

## Installing it

Download [`tools/qot-github-sync.zip`](../qot-github-sync.zip) and upload it under Plugins > Add New > Upload Plugin. If the zip is older than GitHub, the tool's own row shows Update available.

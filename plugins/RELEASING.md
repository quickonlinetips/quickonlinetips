# Sending a plugin update to WordPress.org

Plugins in this folder go to WordPress.org automatically when you publish a release on GitHub. There's no need to download zips or use SVN.

## One-time setup: add your WordPress.org login

Do this once. GitHub keeps these private, and nobody can read them back, not even you.

1. **Get your SVN password from WordPress.org.** Log in to [wordpress.org](https://wordpress.org), open your profile, go to **Account & Security**, and click **Generate password** under "SVN credentials". Copy it somewhere safe for a minute. It's different from your normal WordPress.org password.
2. **Add it to GitHub.** Open this repo on GitHub and go to **Settings > Secrets and variables > Actions**. Click **New repository secret** and add two secrets:
   - Name `SVN_USERNAME`. Value: your WordPress.org username (`pchere`).
   - Name `SVN_PASSWORD`. Value: the SVN password from step 1.

That's all. The setup works for every plugin in this folder.

## Each time you release an update

1. **Check the version number** is the same in both places in the plugin folder:
   - the `Version:` line at the top of the main PHP file
   - the `Stable tag:` line in `readme.txt`

   Also add a line for the new version under `== Changelog ==` in the readme.
2. **Publish a release on GitHub.** On the repo's main page, click **Releases**, then **Draft a new release**.
   - **Choose a tag:** type the plugin's folder name, a dash and the version, then click "Create new tag". For example `quick-meta-keywords-2.0`.
   - **Release title:** anything you like, for example `Quick META Keywords 2.0`.
   - Click **Publish release**.
3. **Watch it go.** Open the **Actions** tab. A run called "Deploy plugin to WordPress.org" starts straight away and takes about a minute. A green tick means it's done. WordPress.org shows the update to users within a few minutes.

The plugin's zip is also attached to the GitHub release, in case you want a copy.

### Changing only the plugin page (no new version)

For a new description, link, video, FAQ, screenshot, banner or icon on the WordPress.org page, don't raise the version, so nobody gets an update for it.

1. Change the plugin's `readme.txt` or images and leave `Stable tag:` as it is.
2. Open the **Actions** tab, click **Update WordPress.org page**, then **Run workflow**. Pick the plugin and run it.

It sends `readme.txt` (to `trunk` and to the current version's folder), any changed images and the Live Preview file (`assets/blueprints/blueprint.json`, if the plugin has one), and no plugin code. It never deletes an image there. It stops if the Stable tag isn't the version that is live now.

### Release tags for each plugin

| Plugin | Tag example |
| --- | --- |
| Quick META Keywords | `quick-meta-keywords-2.0` |
| Quick Feed Copyright | `simple-feed-copyright-2.0` |
| Quick WordPress Version | `display-wordpress-version-2.0` |
| QOT Code Styler | `qot-code-styler-1.0` |
| QOT Move Admin Menu | `qot-move-admin-menu-1.0.0` |
| QOT Column Colors | `qot-column-colors-1.0.0` |

Only plugins that are live on WordPress.org are in this repo, and only they are listed here and in the deploy workflow. Plugins still being worked on live in the private repo `quickonlinetips/qot-dev`. When WordPress.org approves one, move its folder here (and delete it there) in the same step, then add it to both lists.

The tag uses the plugin's WordPress.org address, which never changes, even when the plugin's display name does.

Every new plugin's name starts with **QOT** (for example QOT Focus Mode, slug `qot-focus-mode`). WordPress.org doesn't accept names that start with a generic word like "Quick", and QOT brands the family and links it back to Quick Online Tips.

## What gets sent where

- **The plugin's code** (PHP, CSS, JS, `readme.txt`, `uninstall.php`) goes to WordPress.org's `trunk` and to `tags/<version>`.
- **The images** for the plugin page (everything in the plugin's `assets` folder, plus the `screenshot-1.png` files) go to WordPress.org's separate `assets` folder. They are not inside the plugin users download, so the download stays small.
- **Images are only sent when the plugin has an `assets` folder** with its banner and icon. WordPress.org's image folder is replaced as a whole, so sending only screenshots would delete the banner and icon there. Every plugin here has one. A plugin added later without an `assets` folder keeps its current page images, and the run shows a yellow warning saying so. `design/plugin-assets/render.py` makes a new banner and icon in the same style.

## If something goes wrong

- **Red cross saying "Version numbers don't match".** The version in the PHP file, the readme's Stable tag and the release tag must all be the same. Fix the files, then delete the release and its tag on GitHub and publish it again.
- **Red cross at "Send to WordPress.org".** Usually a wrong or missing SVN password. Check the two secrets from the setup.
- **A brand-new plugin.** It can't be released this way until WordPress.org has approved it and created its page. Upload the first version through the [Add your plugin](https://wordpress.org/plugins/developers/add/) form for the review. After approval its page stays hidden until the first release is published here, which sends the code and makes the page public.

## Testing without sending anything

Open the **Actions** tab, click **Deploy plugin to WordPress.org**, then **Run workflow**. Pick the plugin, type the version and leave **Test only** ticked. The run checks everything and makes the zip, but sends nothing to WordPress.org. The zip appears at the bottom of the run's page.

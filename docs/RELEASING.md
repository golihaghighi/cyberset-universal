# Releasing and testing

For maintainers. If you only want to try the theme, start with the [README](../README.md).

## Local checks

You need Python 3.10 or newer and PHP 8.2 or newer. Run everything from the repository root.

```sh
python3 tools/build.py golihaghighi/cyberset-universal
unzip -q -o dist/cyberset-theme-updater.zip -d dist/verify
php tests/updater.php dist/verify/cyberset-theme-updater/cyberset-theme-updater.php
```

On Windows PowerShell:

```powershell
python tools/build.py golihaghighi/cyberset-universal
Expand-Archive -Path .\dist\cyberset-theme-updater.zip -DestinationPath .\dist\verify -Force
php tests/updater.php .\dist\verify\cyberset-theme-updater\cyberset-theme-updater.php
Get-FileHash .\dist\cyberset-universal.zip -Algorithm SHA256
```

Leave `__CS_REPOSITORY__` as it is in the source files. The builder replaces it with the repository name in the packages. In a fork, pass your own `OWNER/REPO` with the same capital letters as on GitHub.

The minimum WordPress and PHP versions are declared in the headers of `theme/style.css` and both plugin files. All three must match. GitHub Actions reads them there and repeats its checks on exactly those versions, so to change a minimum, change the three headers.

Do not run `tests/wordpress-smoke.sh` or `tests/dashboard.php` on a real site. They are made for the disposable site in GitHub Actions.

## Make a release

Only stable three-part versions work, such as `0.3.0`. A published release and its tag are never changed. A mistake is fixed with a higher version.

1. In a pull request, set `Version` in `theme/style.css` and update [CHANGELOG.md](../CHANGELOG.md). Merge it when all checks pass.
2. Build with the tag name. The builder stops if the tag and the theme version differ.

   ```sh
   python3 tools/build.py golihaghighi/cyberset-universal v0.3.0
   ```

3. Tag the reviewed commit on `main` and push that tag only.

   ```sh
   git switch main
   git pull --ff-only origin main
   git tag -a v0.3.0 -m "Cyberset Universal 0.3.0"
   git push origin v0.3.0
   ```

4. GitHub Actions prepares a draft release with four files: three ZIP packages and `update.json`. Check that the SHA-256 of `cyberset-universal.zip` equals the value in `update.json`.
5. Test the exact ZIP files from the draft on staging.
6. Publish the draft as a stable release marked Latest. Then open the [update feed](https://github.com/golihaghighi/cyberset-universal/releases/latest/download/update.json) in a signed-out browser. The feed does not exist before the first release.

There is one feed. Once a release is Latest, every site with automatic updates on can receive it at its next check.

## Test an update on staging

Use two staging sites that run the previous release and the updater plugin.

1. On the first site, install the draft ZIP with the theme upload screen and replace the current version.
2. On the second site, keep the previous version and turn on automatic updates: Appearance > Themes > Theme Details. The switch can be missing until the feed has been read once. Dashboard > Updates > Check again starts a check.
3. Publish the release and wait for the second site to update by itself. "Update now" tests a manual update only.
4. On both sites compare the theme version, page content, media, settings, logs and mobile layout with the state before. Check that other themes still update normally.

Useful WP-CLI commands on a staging site:

```sh
wp cron test
wp theme get cyberset-universal --field=version
wp theme auto-updates enable cyberset-universal
wp theme list --update=available
```

## When something is wrong

| Problem | What to check |
| --- | --- |
| No draft release appears | Only a tag that matches the theme version and points to a commit on `main` starts the draft job |
| A site does not see the update | The theme folder is named `cyberset-universal`, the updater plugin is active, and the feed opens signed out. WordPress also caches update results for a while |
| The feed is ignored | The updater skips a feed that is missing, invalid, or needs a newer WordPress or PHP than the site has |
| The check never runs | WP-Cron or the external scheduler, Site Health, file permissions, and the host's update policy |
| The download fails | Outgoing HTTPS from the server to WordPress.org, GitHub and GitHub's download host. Another updater for the same theme can also interfere |

### Recover from a bad release

There is no automatic rollback or backup. Take a copy of the files and the database before each update.

1. Turn off automatic updates for the theme on every affected site.
2. Install the last good ZIP. Restore data from the backup if needed, and clear the caches.
3. Publish the repair as a higher version. Marking an older release as Latest does not downgrade a site.

## Keep the repository safe

- Every commit and its history is public. Never commit secrets, customer data, database exports, paid fonts or brand assets.
- The updater and theme packages contain the address of this repository. Renaming or moving it needs a planned migration of every installed site.
- No GitHub token is stored in WordPress. The draft job uses the temporary token of GitHub Actions.
- Review every change to `.github/workflows`, `tools` and `updater` with extra care.

## References

- [Theme updates from a custom host](https://developer.wordpress.org/reference/hooks/update_themes_hostname/)
- [WordPress update check](https://developer.wordpress.org/reference/functions/wp_update_themes/)
- [WordPress download filter](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/)
- [Automatic updates for plugins and themes](https://wordpress.org/documentation/article/plugins-themes-auto-updates/)
- [GitHub release links](https://docs.github.com/en/repositories/releasing-projects-on-github/linking-to-releases)
- [Secure use of GitHub Actions](https://docs.github.com/en/actions/reference/security/secure-use)

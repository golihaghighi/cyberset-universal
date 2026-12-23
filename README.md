# Cyberset Universal | GitHub release starter

**Version 0.3.0** adds an optional, independently installable [dashboard plugin](DASHBOARD.md) to the search integration and release workflow. The parent theme version advances for the release. Its templates have not changed. Read [SEARCH.md](SEARCH.md) before release. If you already published an earlier release, merge these source changes into your existing repository and tag 0.3.0 after checks. Do not initialize a second repository. The updater plugin itself remains at 0.1.0.

This is a distribution pilot for a public GitHub repository. The minimal PHP theme renders Classic Editor content. It does not implement the planned five headers, call bar, settings UI, or full design system. Replace its templates incrementally. Preserve the slug, release headers and content filters. Start on a disposable staging site.

## What ships

| Path | Purpose |
|---|---|
| theme/ | Parent theme source with a basic loop and RTL-aware CSS |
| dashboard/ | Optional standalone WP admin widgets, version 0.1.0, WordPress 6.2+ and PHP 8.2+ |
| updater/ | Separate plugin that discovers updates for this one parent theme |
| tools/build.py | Packages the theme, updater and dashboard, then computes metadata for the theme ZIP |
| tests/updater.php | PHP contract checks using fake WordPress calls and a local ZIP |
| .github/workflows/release.yml | Checks pull requests and main, then prepares a draft for a matching version tag |

**Minimums selected for this starter** WordPress 6.1 and PHP 8.2. Use a currently supported and patched installation. GitHub.com public repository, main branch, stable three-part versions only. These minimums are not a certification of compatibility with every hosting environment.

**Bootstrap** A public GitHub repository receives every committed file and its history. Start from this clean directory. Keep production exports, secrets, customer data, copyrighted brand assets, paid fonts, database dumps and site-specific code outside it. Check the source, commit email and rights to publish before pushing. The example PHP and CSS headers propose GPL-2.0-or-later. Review the included GPL v2 text, confirm the proposed license and check dependency rights before distributing. GitHub public visibility does not grant permission to reuse client assets.

## 1. Set up a repository

Create an empty public GitHub repository named cyberset-universal in the organization's account. If using the commands below, skip initialization with README, license or gitignore on GitHub. Extract this starter and open the directory that directly contains .github, theme, updater and tools. Replace YOUR-ORG in commands. Keep __CS_REPOSITORY__ in source files. The builder replaces it in the packages.

```sh
git init -b main
git add .github .gitignore README.md LICENSE theme updater tools tests examples SEARCH.md dashboard DASHBOARD.md
git diff --cached --stat
git diff --cached
git commit -m "Add the WordPress theme release pilot"
git remote add origin https://github.com/YOUR-ORG/cyberset-universal.git
git push -u origin main
```

Check Actions for a successful checks job. In repository settings protect main, require checks and all three WordPress HTML jobs, restrict pushes and creation of v* tags to release maintainers, and prevent moving or deleting release tags. Review all changes to .github/workflows, tools and updater. Enable immutable releases before the first release where available. Require MFA for maintainers. Avoid write privileges on untrusted pull request workflows.

No GitHub token is stored in WordPress. The draft job uses the temporary token provided by Actions with contents: write. If organization policy disables this permission, the release job will fail. Check the Actions log and policy with the organization owner. The release script assumes a public GitHub.com URL and the exact repository name provided by GitHub Actions. Renaming or transferring the repository requires a planned migration of the installed updater and theme headers.

## 2. First release on staging

Verify checks and tag the reviewed commit on main. The tag must be v followed by the Version value in theme/style.css.

```sh
git switch main
git pull --ff-only origin main
git tag -a v0.3.0 -m "Initial staging release"
git push origin v0.3.0
```

Under GitHub Releases, open the draft. Review the release notes and download the four attached assets. Confirm the theme ZIP matches update.json with Get-FileHash on Windows or sha256sum on Linux. Only a maintainer who can view the draft can retrieve its assets before publication.

| Asset | First installation |
|---|---|
| cyberset-universal.zip | Appearance > Themes > Add New Theme > Upload Theme |
| cyberset-theme-updater.zip | Plugins > Add New Plugin > Upload Plugin, then activate |
| cyberset-dashboard.zip | Optional. Install separately with Plugins > Add New Plugin > Upload Plugin. |
| update.json | Public feed metadata only. Never install it. |

Do not install the outer starter archive, GitHub's automatic Source code archive, or the source directories containing the placeholder. The updater is a normal WordPress plugin. Keep it active even with a child theme. Only the parent theme receives updates. Both plugins require their own manual upgrades. Update the plugin separately after review. Do not mix it with another updater for this slug.

Activate the parent only on a test site. Keep Classic Editor installed and configured separately if using the Text tab. Add a test page, a Persian post and a menu. Verify existing page content survives an update. The starter has no custom navigation renderer yet. For the very first release, publish the tested draft as a stable release and mark it Latest. Check the following URL in a signed-out browser.

```text
https://github.com/YOUR-ORG/cyberset-universal/releases/latest/download/update.json
```

On WordPress go to Dashboard > Updates > Check again. Under Appearance > Themes, open the parent Theme Details and enable auto-updates. The control may be unavailable until the feed successfully resolves. Verify the WordPress installation permits automatic file updates and background tasks.

## 3. Develop and validate a real update

```sh
git switch -c feature/first-theme-change
```

Make a visible, reversible style change and edit only the theme Version header to 0.3.1. Commit and open a pull request.

```sh
git add theme
git commit -m "Adjust reading width and bump theme to 0.3.1"
git push -u origin feature/first-theme-change
```

Merge the reviewed PR after checks pass. Tag the merged main commit.

```sh
git switch main
git pull --ff-only origin main
git tag -a v0.3.1 -m "Theme update pilot"
git push origin v0.3.1
```

Use two staging copies. On A, test the exact draft ZIP using the theme upload and replacement screen. On B, keep 0.3.0 installed with automatic updates enabled. After verification, publish 0.3.1 as the latest stable release. Check B for automatic movement to 0.3.1 during a scheduled update cycle. Clicking Update Now only tests manual installation. Review the theme version, logs, settings, page content, media and mobile layout. Confirm that the unrelated themes have unchanged update behavior.

For future production releases, always validate the exact draft on staging before publishing. The starter provides one global stable feed. Once you publish Latest, every opted-in client becomes eligible on its next check. For gradual deployment keep auto-updates disabled on the remaining production sites or add a separately controlled channel. Do not use a public prerelease for sensitive testing.

## 4. Local checks and troubleshooting

With Python 3.10+ and PHP 8.2+ available, run from the repository root. Supply the actual owner and repository, matching GitHub's capitalization.

```sh
python tools/build.py YOUR-ORG/cyberset-universal v0.3.0
```

Windows PowerShell example for the initial version, after building.

```powershell
Get-FileHash .\dist\cyberset-universal.zip -Algorithm SHA256
Get-Content .\dist\update.json
Expand-Archive -Path .\dist\cyberset-theme-updater.zip -DestinationPath .\dist\verify -Force
php tests/updater.php .\dist\verify\cyberset-theme-updater\cyberset-theme-updater.php
```

Optional WP-CLI diagnostics on the staging site, run from the WordPress installation directory.

```sh
wp cron test
wp theme get cyberset-universal --field=version
wp theme auto-updates enable cyberset-universal
wp theme list --update=available
```

- No release appears after a normal commit. Only a matching stable version tag triggers the draft job. The workflow can reject tags outside main. A tag failure should be corrected with a fresh reviewed commit and higher version, never by rewriting a published release.
- Check the exact parent folder name, plugin activation, current and remote versions, and the Update URI header. The feed must be public, compatible, and attached to the latest stable release. Missing, invalid and incompatible manifests are ignored. The WordPress update cache can delay discovery. No remote request is needed to render regular content.
- Check outbound HTTPS to WordPress.org, GitHub and the release asset redirect host. WordPress core can exit before the custom theme check if its update service is unavailable. Check the host's automatic update policy, file permissions, WP-Cron or external scheduler, Site Health and any custom updater that preempts downloads.
- The plugin validates the version, repository, slug, WP/PHP minimums and expected version-specific ZIP URL. It checks the ZIP against the SHA-256 value from the feed before installation through the WordPress upgrader. Manual uploads require a separate check. This hash detects corruption or mismatched assets. It does not protect against a publisher who can replace both metadata and ZIP. Before larger rollouts consider an independent release-signing and verification process and a review gate.
- No automatic rollback or backup service is included. Snapshot the files and database before release. If a release fails in production, pause automatic updates, restore the previous tested ZIP and affected data from a compatible backup, purge relevant caches and validate. Publish the repair as a higher version. Moving Latest to an older version does not downgrade an installed theme. Do not assume changing Latest immediately clears previously cached updates.
- Keep client-specific edits out of the parent folder. Use site settings for brands and child themes for isolated PHP overrides. A repository ZIP and release history are not backups of WordPress data.

## References

- [WordPress custom theme updates](https://developer.wordpress.org/reference/hooks/update_themes_hostname/)
- [WordPress update flow](https://developer.wordpress.org/reference/functions/wp_update_themes/)
- [WordPress download filter](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/)
- [Theme auto-updates](https://wordpress.org/documentation/article/plugins-themes-auto-updates/)
- [GitHub release assets](https://docs.github.com/en/repositories/releasing-projects-on-github/linking-to-releases)
- [GitHub CLI release command](https://cli.github.com/manual/gh_release_create)
- [GitHub Actions secure use](https://docs.github.com/en/actions/reference/security/secure-use)
- [GNU GPL version 2](https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt)

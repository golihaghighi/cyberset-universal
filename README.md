<p align="center">
  <img src=".github/assets/banner.svg" alt="Cyberset Universal: one WordPress parent theme, left to right and right to left" width="100%">
</p>

<p align="center">
  <a href="https://github.com/golihaghighi/cyberset-universal/actions/workflows/release.yml"><img src="https://github.com/golihaghighi/cyberset-universal/actions/workflows/release.yml/badge.svg?branch=main" alt="Checks on main"></a>
  <a href="theme/style.css"><img src="https://img.shields.io/badge/dynamic/regex?url=https%3A%2F%2Fraw.githubusercontent.com%2Fgolihaghighi%2Fcyberset-universal%2Fmain%2Ftheme%2Fstyle.css&amp;search=%5EVersion%3A%20(.%2B)%24&amp;replace=%241&amp;flags=m&amp;label=source%20version&amp;color=1340bd" alt="Theme version in source"></a>
  <a href="#status"><img src="https://img.shields.io/badge/status-development%20pilot-b45309" alt="Status: development pilot"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GPL--2.0--or--later-1340bd" alt="License: GPL-2.0-or-later"></a>
</p>

<p align="center">
  <a href="#status">Status</a> ·
  <a href="#what-is-inside">What is inside</a> ·
  <a href="#try-it-on-a-test-site">Try it</a> ·
  <a href="#how-updates-work">Updates</a> ·
  <a href="#documentation">Documentation</a>
</p>

Cyberset Universal is a small parent theme for WordPress sites written in the Classic Editor. It is plain PHP and CSS, with no page builder. A separate plugin brings theme updates from this repository, and an optional plugin adds editorial panels to the WordPress dashboard.

> [!WARNING]
> This is a development pilot. Updating a real site has not been tested. Use it on a disposable test site only.

## Status

_Last reviewed: 2026-12-23. The checks badge above is live._

| Part | Version in source | State |
| --- | --- | --- |
| Theme | 0.3.1 | 🟡 Basic page, post and list output. No menu, footer or settings screen |
| Updater plugin | 0.1.0 | 🟡 Passes simulated checks and runs on one hosted test site. No real update tested yet |
| Dashboard plugin | 0.1.0 | 🟡 Passes automated role checks. Not yet reviewed on screen |

### Checked automatically

These checks run on every pull request and on `main`:

- ✅ PHP syntax, package contents and the checksum in `update.json`
- ✅ Updater logic, with simulated WordPress calls
- ✅ The HTML of a sample page and post on a fresh install of the current WordPress, in three setups: WordPress alone, Yoast SEO and Rank Math
- ✅ Which dashboard panels each user role can see
- ✅ The same checks on the lowest supported versions, WordPress 7.0 with PHP 8.2, without an SEO plugin

### Not tested yet

- ⬜ A real update on a live WordPress install, by hand or automatic
- ⬜ Going back to an earlier version
- ⬜ Real browsers and phones, and the Persian dashboard on screen

### What comes next

1. Rehearse an update and a recovery on test sites, from the first release, 0.3.0, to 0.3.1.
2. Build the visible parts: brand settings, header with a menu, mobile bar, footer and page templates.

Finished work is listed in the [changelog](CHANGELOG.md).

## What is inside

| Folder | What it is | Declared minimum |
| --- | --- | --- |
| [`theme/`](theme) | The parent theme. Renders Classic Editor content, supports right-to-left text, and leaves SEO metadata to WordPress or your SEO plugin | WordPress 7.0, PHP 8.2 |
| [`updater/`](updater) | Plugin that finds new theme versions here and checks each download before it is installed | WordPress 7.0, PHP 8.2 |
| [`dashboard/`](dashboard) | Optional plugin with six panels for editors and administrators, in English and Persian. Works with any theme | WordPress 7.0, PHP 8.2 |
| [`tools/`](tools), [`tests/`](tests) | The package builder and the automated checks | Python 3.10, PHP 8.2 |

## Try it on a test site

Download the ZIP files from the [releases page](https://github.com/golihaghighi/cyberset-universal/releases). If the version you want is not there, build the packages yourself with Python 3.10 or newer; they are written to `dist/`.

```sh
git clone https://github.com/golihaghighi/cyberset-universal.git
cd cyberset-universal
python3 tools/build.py golihaghighi/cyberset-universal
```

Then install the files:

| File | Where to install it |
| --- | --- |
| `cyberset-universal.zip` | Appearance > Themes > Add New Theme > Upload Theme |
| `cyberset-theme-updater.zip` | Plugins > Add New Plugin > Upload Plugin, then activate |
| `cyberset-dashboard.zip` | Optional. Plugins > Add New Plugin > Upload Plugin, then activate |

Do not install GitHub's "Source code" archive or the source folders. They contain a placeholder that only the builder replaces.

Keep site-specific changes in a child theme or a small plugin. An update replaces everything in the parent theme folder.

## How updates work

```mermaid
flowchart TD
    A[Change passes the checks] --> B[Version tag creates a draft release]
    B --> C[Draft is tested on staging]
    C --> D[Release is published]
    D --> E[Updater verifies and installs the theme]
```

This is the intended path. An update from one release to the next has not been rehearsed yet.

- The updater compares each download with the SHA-256 checksum in the release. A file that does not match is refused.
- The checksum catches a damaged or wrong file. It does not protect against someone who controls this repository.
- Only the theme updates this way. New versions of the two plugins are installed by hand.
- Pages load without contacting GitHub. The check follows the normal WordPress update schedule.

## Documentation

| Document | Read it for |
| --- | --- |
| [CHANGELOG.md](CHANGELOG.md) | What changed in each version |
| [SEARCH.md](SEARCH.md) | How the theme works with Yoast SEO, Rank Math or neither |
| [DASHBOARD.md](DASHBOARD.md) | The dashboard panels and who can see them |
| [docs/RELEASING.md](docs/RELEASING.md) | Local checks, releases, staging tests and troubleshooting |
| [SECURITY.md](SECURITY.md) | How to report a vulnerability in private |

## License

[GPL-2.0-or-later](LICENSE).

# Changelog

Changes that a site owner would notice, newest first. Version numbers follow the theme. Each plugin has its own number, named in the entry.

## 0.3.1

A small release that is also used to rehearse the first real update. Pages look the same as in 0.3.0.

### Theme 0.3.1

- The theme details in WordPress now name Cyberset as the author and show a short description. Version 0.3.0 showed "Anonymous".

The two plugins have not changed. If you installed them with 0.3.0, keep them.

## 0.3.0

The first public release. It is a pilot for test sites only. The [releases page](https://github.com/golihaghighi/cyberset-universal/releases) shows when it was published.

### Theme 0.3.0

- Shows pages, posts and lists written in the Classic Editor, with one main heading on each page.
- Supports left-to-right and right-to-left text.
- Leaves titles, canonical links and structured data to WordPress or to one SEO plugin. Shows breadcrumbs from Yoast SEO or Rank Math, and warns administrators when both are active.
- Shows the author and publication date on posts. Filters can hide them or add the date of the last update. See [SEARCH.md](SEARCH.md).
- Has no menu, footer or settings screen yet.

### Updater plugin 0.1.0

- Finds new theme versions in this repository and supports WordPress automatic updates for the theme.
- Refuses a download that does not match the checksum of the release.
- Fixed before release: the checksum is now also verified for bulk updates and the "Update now" link. An early development copy skipped the check there. If you have such a copy, replace it by hand, because the plugin does not update itself.

### Dashboard plugin 0.1.0 (optional)

- Adds up to six panels to the WordPress dashboard: quick actions, publishing queue, content checks, content to revisit, search visibility, and updates. Each user sees only the panels their role allows.
- Uses Persian for users with a Persian profile language, and English for everyone else. See [DASHBOARD.md](DASHBOARD.md).

### Requirements

- WordPress 7.0 and PHP 8.2 or newer, for the theme and both plugins. Development copies named WordPress 6.1 and 6.2, which were never tested.
- The automated checks run on these lowest versions and on the current WordPress.

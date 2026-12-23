# Cyberset Dashboard 0.1.0

Install the plugin ZIP from Plugins > Add New Plugin > Upload Plugin on staging. Activate it and visit Dashboard > Home. The six native widgets work independently of the active theme and theme updater. Use Screen Options to show or hide them. Drag the panels into your preferred order. WordPress 6.2+ and PHP 8.2+ are the minimums selected for this plugin. Use a maintained release of both.

The dashboard uses Persian labels for a Persian user locale and American English otherwise. Date, time and layout direction follow WordPress. Labels use built-in translations. The plugin does not add a public widget, tracking code, database tables, network requests to analytics providers, publishing actions, or a new cron task. Links open when clicked. Other plugins or core can still run their own hooks.

## Daily workflow

| Widget | How to use it |
|---|---|
| Quick actions | Create a post or page and reach content lists, media, site design and the front end. Links respect capabilities. |
| Publishing queue | Review the oldest pending edits, earliest scheduled entries and recently changed drafts. Up to three per group. Check an entry more than ten minutes overdue before republishing. |
| Content checks | Open recent published entries with missing titles, empty body, an H1 in content, missing image alt attributes, repeated IDs or questionable jump links. An intentionally empty alt is accepted. |
| Content to revisit | Inspect up to five of the oldest pages and posts unedited for 180 days. Confirm relevance with an editor. The age threshold alone never justifies changing the date. |
| Search visibility | Check the Rank Math or Yoast detection, both-plugin conflict and WordPress visibility preference. Test the default sitemap address yourself. This does not confirm indexing, validate a sitemap or retrieve GSC data. |
| Updates and maintenance | Check active theme, Cyberset parent status when present, saved auto-update preference, cached plugin and theme update counts and the next scheduled theme check. Open the core updates page or Site Health for details. |

**Scope and limits** Administrators normally see six panels, editors and contributors see four, and subscribers see none. The search panel requires manage_options. Network-level update data is restricted to users with manage_network on multisite. The plugin is designed for each site's dashboard, not the network dashboard. Native custom roles can differ. Content lists exclude password-protected entries. When cross-author rights are incomplete the feed is conservatively limited to the user's own work. Each edit link requires edit_post for that ID.

The content check reviews up to ten recently edited published posts and pages, not an entire site. It parses stored markup locally with WP_HTML_Tag_Processor. Bodies over 200,000 bytes are marked for manual review. Template links, shortcode output and JavaScript-generated markup can change results. This is a review queue, not a usability score, a GEO/AEO ranking prediction or a substitute for checking live HTML.

Use this optional site-specific filter to change the review window. Keep client customizations outside the parent theme and this plugin.

```php
add_filter( 'csd_review_days', static function () { return 90; } );
```

## Verification before client rollout

1. Confirm the three isolated GitHub jobs for the plugin-free SEO path, Yoast and Rank Math. They install this plugin and test widget callbacks, role restrictions and local HTML checks.
2. On staging, open the real dashboard as administrator, editor, contributor and subscriber. Confirm no private draft or administrative data is exposed. Verify links, keyboard focus, collapsed panels and Screen Options.
3. Switch one user to Persian. Check RTL, long bilingual titles, localized dates and phone widths. Leave the site language unchanged.
4. Check a decorative image, a missing alt attribute and a duplicate ID. Verify an intentional template anchor before treating it as broken. Confirm the Reading preference warning on private staging without changing that setting.
5. Check site-specific cache, cron and host policy separately. No dashboard message guarantees automatic installation. The existing updater covers only the parent theme. Install future dashboard releases separately after review. Deactivation removes the panels and leaves posts and settings unchanged.

References: [Dashboard widgets](https://developer.wordpress.org/reference/functions/wp_add_dashboard_widget/), [WordPress dashboard](https://wordpress.org/documentation/article/dashboard-screen/), [HTML Tag Processor](https://developer.wordpress.org/reference/classes/wp_html_tag_processor/).

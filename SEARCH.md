# Search integration | Cyberset Universal 0.2.0

This release targets WordPress core, Rank Math SEO Free, or Yoast SEO Free. Choose one SEO plugin for a given installation. The public source package is a pilot. It does not certify third-party compatibility until the included checks and the site's staging checks have passed.

## Responsibilities

| Area | Owner |
|---|---|
| Page structure, visible H1, headings in archives, content rendering, post dates, link styles | Parent theme and authors |
| Title tag | WordPress title-tag support with the chosen plugin's filters |
| Canonical, meta description, crawl directives, social metadata, structured data and sitemap | Chosen SEO plugin and WordPress defaults. Configure and review per site. |
| Visible breadcrumb | Theme placement with the active provider's renderer |
| Internal links, direct answers, supporting evidence, original observations, review status | Editors and the publishing pipeline |
| Robots policy, CDN, HTTP response headers and crawler access | Site owner, hosting and SEO configuration |

The theme adds no hand-written title, canonical, robots meta, sitemap, Open Graph, FAQPage or JSON-LD generator. The core-only path is a fallback. It does not supply all features of an SEO plugin. Multiple legitimate JSON-LD nodes can describe one page. Verify their meaning and identifiers instead of enforcing a single script.

## Setup and migration

1. Back up files and data. Inventory existing title templates, redirects, canonical overrides, noindex rules, breadcrumbs, schema, sitemap location and social profiles. Preserve per-post settings. Migrate between SEO providers using the chosen provider's supported import path on staging. Compare output before retiring the old configuration.
2. Select Rank Math Free as the proposed default on new sites or keep Yoast on an existing Yoast installation. Configure the site's identity, indexable post types, archive rules, social defaults and sitemap. Include business or author information only when it is accurate and public.
3. Enable breadcrumbs in the selected plugin if wanted. The theme calls rank_math_the_breadcrumbs() or yoast_breadcrumb() outside the front page and 404 template. Remove any second trail inserted by an old shortcode or content template. No custom breadcrumb schema is generated. A missing renderer is skipped. When both plugins are detected, a dashboard notice appears and the theme skips both trails. This cannot stop the plugins from independently creating conflicting metadata.
4. Use the WordPress title field for the single visible H1. Use the SEO provider's title field for search metadata when needed. Start the Classic Editor fragment with a paragraph or H2. Keep the_content() intact. Do not import an entire HTML document, embedded scripts, a second H1 or hand-written canonical tags.
5. The theme displays the WordPress author's public display name and publication date on posts. Review the author profile before launch. The modified date is opt-in. Enable it only when the site's editorial process distinguishes substantive updates from housekeeping. A byline is not evidence of clinical or legal review. Publish reviewer names and credentials only following real verification and approval.
6. If needed, use these filters in site-specific code. Do not modify the parent theme for individual clients.

```php
// Disable this placement if an existing integration renders the trail.
add_filter( 'csu_show_breadcrumbs', '__return_false' );
// Suppress the byline if the WordPress account is an automation identity.
add_filter( 'csu_show_author', '__return_false' );
// Optional. Only when updates are editorially meaningful.
add_filter( 'csu_show_modified_date', '__return_true' );
```

The filter csu_show_post_credit controls the entire metadata row. Select only the filters appropriate for the site.

## SEO, generative engine optimization (GEO) and answer engine optimization (AEO)

Use examples/answer-fragment.html as an offline example of the HTML structure. Paste it into the Text tab on a test page, save and reopen, then inspect the resulting source. Replace the sample copy and citations before using it on a client site. The example is a fixture, not a finished client post.

- Answer the visitor's actual question in a visible paragraph. Include conditions, limits and units where they matter. Avoid artificial word counts, repeated questions and hidden content for crawlers.
- Choose an ordered list for a sequence or a table with a caption and header cells for comparable facts. Give each linked section a unique stable ID. Optional classes include cs-answer, cs-toc, cs-table, cs-question and cs-sources. Use either the inline contents navigation or a table-of-contents plugin on a page.
- Name the company, geographic service area and services accurately. Keep branch addresses and phone numbers consistent. Link claims to relevant sources and include original examples or measurements. Use expert review where the subject calls for it.
- Generate contextual links in the content workflow. Do not insert fixed numbers of unrelated links in the theme, duplicate them in navigation or rewrite old anchors on update. For Cyberset production work, separately verify three contextual outgoing internal links, three distinct incoming internal pages and one or two relevant authoritative external links under the existing editorial policy. Jump links within a page do not count.
- Use only structured data that accurately describes the visible content and the actual business. Coordinate one owner for each entity. Never fabricate reviews, ratings, medical credentials or locations. There is no special AI schema requirement. A visible Q&A section does not guarantee a featured snippet, AI citation or FAQ search feature.
- Check normal Googlebot accessibility, indexability and snippet restrictions on intended public pages. If the owner wants visibility in ChatGPT search, review OAI-SearchBot access separately from the GPTBot training preference, including CDN rules. This theme does not edit robots.txt, inject llms.txt, change preview limits or override intentional noindex directives.

## Checks and boundaries

The GitHub workflow starts three independent disposable jobs with WordPress, Classic Editor and either no SEO plugin, wordpress-seo or seo-by-rank-math. Each installs the built ZIP and publishes a sample page and post to the local CI site. The jobs check provider detection, HTML titles, headings, canonical targets, obvious duplicate metadata, local anchors, parseable JSON-LD when present and visible answer text in HTML source. They do not operate on a client's site. They use current upstream packages, so record the actual WordPress, PHP and plugin versions from the job logs. Treat third-party download failures separately from compatibility failures.

For a saved HTML source file from an ordinary indexable single page with a self-canonical URL, run the following from the repository root with Python 3.10+.

```sh
python tests/check_page.py page.html https://example.org/service/
```

The optional third script argument "post" or "page" activates extra assertions for the included fixture only. Do not apply this self-canonical check blindly to staging pages protected by noindex, intentional cross-canonicals, redirects, searches or archives. It is an HTML check, not an index status report. It does not follow links or inspect HTTP headers.

Before a release, verify each plugin separately with production-like settings. Check the home page, service page, post, category, paginated list, search and 404. Confirm one breadcrumb trail where configured, correct title overrides and social previews, sitemap membership, structured data relevance, HTTP status, X-Robots-Tag, canonicals, footer and header links, author identity and content after a Classic Editor round trip. Inspect RTL and narrow screens, keyboard operation and the actual reader-facing layout. Repeat after caching and optimization layers are enabled. Use Google Search Console URL Inspection and the Rich Results Test for appropriate public pages. Keep staging private. Monitor conversions, search traffic and identifiable referral traffic separately from citations.

## References

- [Rank Math breadcrumb integration](https://rankmath.com/kb/breadcrumbs/)
- [Yoast breadcrumb integration](https://yoast.com/help/how-to-implement-yoast-seo-breadcrumbs/)
- [One SEO plugin at a time](https://rankmath.com/kb/keep-only-one-seo-plugin-active/)
- [Google guidance for generative search](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide)
- [Featured snippets](https://developers.google.com/search/docs/appearance/featured-snippets)
- [OpenAI crawlers](https://developers.openai.com/api/docs/bots)

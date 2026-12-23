<?php
/**
 * Plugin Name: Cyberset Dashboard
 * Description: Editorial queues, HTML checks, search visibility and update information on the site dashboard. English and Persian.
 * Version: 0.1.0
 * Requires at least: 7.0
 * Requires PHP: 8.2
 * Update URI: false
 * License: GPL-2.0-or-later
 */
namespace Cyberset\Dashboard;

defined( 'ABSPATH' ) || exit;

function t( string $english, string $persian ): string {
    return 'fa' === substr( get_user_locale(), 0, 2 ) ? $persian : $english;
}

function widgets(): array {
    $list = array();
    if ( current_user_can( 'edit_posts' ) || current_user_can( 'edit_pages' ) ) {
        $list['actions'] = t( 'Quick actions', 'دسترسی سریع' );
        $list['queue']   = t( 'Publishing queue', 'صف انتشار' );
        $list['quality'] = t( 'Content checks', 'بررسی محتوای تازه' );
        $list['refresh'] = t( 'Content to revisit', 'بازبینی محتوای قدیمی' );
    }
    if ( current_user_can( 'manage_options' ) ) {
        $list['search'] = t( 'Search visibility', 'وضعیت نمایش در جست‌وجو' );
        if ( ! is_multisite() || current_user_can( 'manage_network' ) ) {
            $list['updates'] = t( 'Updates and maintenance', 'به‌روزرسانی و نگهداری' );
        }
    }
    return $list;
}

function setup(): void {
    if ( is_network_admin() || is_user_admin() ) {
        return;
    }
    foreach ( widgets() as $key => $title ) {
        wp_add_dashboard_widget(
            'csd_' . $key,
            'Cyberset · ' . esc_html( $title ),
            static function () use ( $key ) { render( $key ); }
        );
    }
}
add_action( 'wp_dashboard_setup', __NAMESPACE__ . '\\setup' );

add_action( 'admin_enqueue_scripts', static function ( $hook ) {
    if ( 'index.php' === $hook && ! is_network_admin() && ! is_user_admin() && widgets() ) {
        wp_enqueue_style( 'cyberset-dashboard', plugins_url( 'dashboard.css', __FILE__ ), array(), '0.1.0' );
    }
} );

function render( string $key ): void {
    if ( ! isset( widgets()[ $key ] ) ) {
        return;
    }
    echo '<div class="csd-box">';
    switch ( $key ) {
        case 'actions': actions(); break;
        case 'queue': queue(); break;
        case 'quality': quality(); break;
        case 'refresh': refresh(); break;
        case 'search': search(); break;
        case 'updates': updates(); break;
    }
    echo '</div>';
}

function note( string $text ): void {
    echo '<p class="csd-note">' . esc_html( $text ) . '</p>';
}

function heading( string $text ): void {
    echo '<h3 class="csd-heading">' . esc_html( $text ) . '</h3>';
}

function item( string $title, string $detail, string $url = '', bool $warning = false ): void {
    echo '<div class="csd-row' . ( $warning ? ' csd-warn' : '' ) . '"><strong>';
    if ( $url ) {
        echo '<a href="' . esc_url( $url ) . '">';
    }
    echo '<bdi>' . esc_html( $title ) . '</bdi>';
    if ( $url ) {
        echo '</a>';
    }
    echo '</strong><span>';
    if ( $warning ) {
        echo '<b class="csd-badge">' . esc_html( t( 'Check', 'بررسی' ) ) . '</b> ';
    }
    echo esc_html( $detail ) . '</span></div>';
}

function link_to( string $label, string $url ): void {
    echo '<a class="csd-link" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function actions(): void {
    echo '<div class="csd-actions">';
    foreach ( array( 'post', 'page' ) as $type ) {
        $object = get_post_type_object( $type );
        if ( ! $object ) {
            continue;
        }
        $post = 'post' === $type;
        if ( current_user_can( $object->cap->create_posts ) ) {
            link_to( $post ? t( 'New post', 'نوشته تازه' ) : t( 'New page', 'برگه تازه' ), admin_url( 'post-new.php?post_type=' . $type ) );
        }
        if ( current_user_can( $object->cap->edit_posts ) ) {
            link_to( $post ? t( 'All posts', 'فهرست نوشته‌ها' ) : t( 'All pages', 'فهرست برگه‌ها' ), admin_url( 'edit.php?post_type=' . $type ) );
        }
    }
    if ( current_user_can( 'upload_files' ) ) {
        link_to( t( 'Media library', 'کتابخانه رسانه' ), admin_url( 'upload.php' ) );
    }
    if ( current_user_can( 'edit_theme_options' ) ) {
        link_to( t( 'Site design', 'طراحی سایت' ), admin_url( wp_is_block_theme() ? 'site-editor.php' : 'customize.php' ) );
    }
    link_to( t( 'View site', 'نمایش سایت' ), home_url( '/' ) );
    echo '</div>';
}

// Query only allowed post types. Restrict authors without cross-author permissions.
function entries( array $args ): array {
    $types = array();
    $own_only = false;
    foreach ( array( 'post', 'page' ) as $type ) {
        $object = get_post_type_object( $type );
        if ( $object && current_user_can( $object->cap->edit_posts ) ) {
            $types[] = $type;
            $own_only = $own_only || ! current_user_can( $object->cap->edit_others_posts );
        }
    }
    if ( ! $types ) {
        return array();
    }
    if ( $own_only ) {
        $args['author'] = get_current_user_id();
    }
    $q = new \WP_Query( array_merge( $args, array(
        'post_type' => $types, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
        'has_password' => false, 'update_post_meta_cache' => false, 'update_post_term_cache' => false,
    ) ) );
    return array_values( array_filter( $q->posts, static function ( $post ) {
        return $post instanceof \WP_Post && current_user_can( 'edit_post', $post->ID );
    } ) );
}

function entry( \WP_Post $post, string $detail, bool $warn = false ): void {
    $url = get_edit_post_link( $post->ID, 'raw' );
    if ( ! $url || ! current_user_can( 'edit_post', $post->ID ) ) {
        return;
    }
    $title = trim( wp_strip_all_tags( $post->post_title ) );
    $type = 'page' === $post->post_type ? t( 'Page', 'برگه' ) : t( 'Post', 'نوشته' );
    item( '' === $title ? t( 'Untitled', 'بدون عنوان' ) : $title, $type . ' · ' . $detail, $url, $warn );
}

function stamp( int $timestamp ): string {
    return (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
}

function queue(): void {
    note( t( 'Up to three per group. Site time', 'حداکثر سه مورد در هر گروه. زمان سایت' ) . ' · ' . wp_timezone_string() );
    $groups = array(
        'pending' => t( 'Waiting for review', 'در انتظار بازبینی' ),
        'future'  => t( 'Scheduled', 'زمان‌بندی‌شده' ),
        'draft'   => t( 'Recent drafts', 'پیش‌نویس‌های اخیر' ),
    );
    foreach ( $groups as $status => $label ) {
        $scheduled = 'future' === $status;
        $posts = entries( array(
            'post_status' => $status, 'posts_per_page' => 3,
            'orderby' => $scheduled ? 'date' : 'modified',
            'order' => 'draft' === $status ? 'DESC' : 'ASC',
        ) );
        heading( $label );
        if ( ! $posts ) {
            note( t( 'No items to show.', 'موردی برای نمایش نیست.' ) );
        }
        foreach ( $posts as $post ) {
            $when = get_post_timestamp( $post, $scheduled ? 'date' : 'modified' );
            $late = $scheduled && $when && $when < time() - 10 * MINUTE_IN_SECONDS;
            $prefix = $late ? t( 'Overdue', 'تأخیر در انتشار' ) : ( $scheduled ? t( 'Due', 'انتشار' ) : t( 'Edited', 'ویرایش' ) );
            entry( $post, $prefix . ' · ' . ( $when ? stamp( $when ) : t( 'Date unavailable', 'زمان نامشخص' ) ), $late );
        }
    }
}

function refresh(): void {
    $days = max( 1, min( 3650, (int) apply_filters( 'csd_review_days', 180 ) ) );
    note( sprintf( t( 'Up to five oldest public items with no edit in %d days. Review relevance before changing dates.', 'حداکثر پنج مورد قدیمی که حداقل %d روز ویرایش نشده‌اند. ابتدا ضرورت تغییر را بررسی کنید.' ), $days ) );
    $posts = entries( array(
        'post_status' => 'publish', 'posts_per_page' => 5, 'orderby' => 'modified', 'order' => 'ASC',
        'date_query' => array( array( 'column' => 'post_modified', 'before' => wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ),
    ) );
    foreach ( $posts as $post ) {
        entry( $post, t( 'Edited', 'ویرایش' ) . ' · ' . get_the_modified_date( '', $post ) );
    }
    if ( ! $posts ) {
        note( t( 'No matching items.', 'موردی پیدا نشد.' ) );
    }
}

function flags( \WP_Post $post ): array {
    $issues = array();
    if ( '' === trim( $post->post_title ) ) {
        $issues[] = t( 'Missing title', 'عنوان خالی' );
    }
    $html = $post->post_content;
    if ( '' === trim( $html ) ) {
        $issues[] = t( 'Empty editor content', 'محتوای ویرایشگر خالی است' );
        return $issues;
    }
    if ( strlen( $html ) > 200000 || ! class_exists( '\\WP_HTML_Tag_Processor' ) ) {
        $issues[] = t( 'Manual HTML review needed', 'بررسی دستی HTML لازم است' );
        return $issues;
    }
    $parser = new \WP_HTML_Tag_Processor( $html );
    $seen = array();
    $targets = array();
    $duplicate = false;
    $h1 = false;
    $alt = 0;
    while ( $parser->next_tag() ) {
        $tag = $parser->get_tag();
        $h1 = $h1 || 'H1' === $tag;
        if ( 'IMG' === $tag && null === $parser->get_attribute( 'alt' ) ) {
            ++$alt;
        }
        $id = $parser->get_attribute( 'id' );
        if ( is_string( $id ) && '' !== $id ) {
            $duplicate = $duplicate || isset( $seen[ $id ] );
            $seen[ $id ] = true;
        }
        if ( 'A' === $tag ) {
            $href = $parser->get_attribute( 'href' );
            if ( is_string( $href ) && str_starts_with( $href, '#' ) && strlen( $href ) > 1 && ! str_starts_with( $href, '#:~:' ) ) {
                $targets[ rawurldecode( substr( $href, 1 ) ) ] = true;
            }
        }
    }
    if ( $h1 ) {
        $issues[] = t( 'H1 in body', 'وجود H1 داخل محتوا' );
    }
    if ( $alt ) {
        $issues[] = sprintf( t( 'Images missing alt attribute (%d)', 'تصویر بدون ویژگی alt (%d)' ), $alt );
    }
    if ( $duplicate ) {
        $issues[] = t( 'Duplicate ID', 'شناسه تکراری' );
    }
    if ( array_diff_key( $targets, $seen ) ) {
        $issues[] = t( 'Check jump links', 'بررسی لینک‌های درون صفحه' );
    }
    return $issues;
}

function quality(): void {
    $posts = entries( array(
        'post_status' => 'publish', 'posts_per_page' => 10, 'orderby' => 'modified', 'order' => 'DESC',
    ) );
    note( sprintf( t( 'Checked %d recently edited items. Saved HTML only. Templates and shortcodes can change the result.', '%d مورد از آخرین ویرایش‌ها بررسی شد. قالب و شورت‌کدها ممکن است خروجی HTML ذخیره‌شده را تغییر دهند.' ), count( $posts ) ) );
    $count = 0;
    foreach ( $posts as $post ) {
        $issues = flags( $post );
        if ( $issues ) {
            ++$count;
            entry( $post, implode( ' · ', $issues ), true );
        }
    }
    if ( ! $count && $posts ) {
        note( t( 'No flags in this sample.', 'در این نمونه هشداری یافت نشد.' ) );
    }
}

function provider(): string {
    $rank = defined( 'RANK_MATH_VERSION' ) || function_exists( 'rank_math_the_breadcrumbs' );
    $yoast = defined( 'WPSEO_VERSION' ) || function_exists( 'yoast_breadcrumb' );
    return $rank && $yoast ? 'conflict' : ( $rank ? 'rank-math' : ( $yoast ? 'yoast' : 'core' ) );
}

function search(): void {
    $provider = provider();
    $labels = array(
        'rank-math' => 'Rank Math',
        'yoast' => 'Yoast SEO',
        'conflict' => t( 'Rank Math and Yoast detected. Choose one.', 'هر دو افزونه Rank Math و Yoast فعال‌اند. یک مورد را انتخاب کنید.' ),
        'core' => t( 'Neither Rank Math nor Yoast detected', 'Rank Math یا Yoast شناسایی نشد' ),
    );
    item( t( 'SEO provider', 'افزونه سئو' ), $labels[ $provider ], current_user_can( 'activate_plugins' ) ? admin_url( 'plugins.php' ) : '', 'conflict' === $provider );
    $public = '1' === (string) get_option( 'blog_public' );
    item( t( 'Reading settings', 'تنظیمات خواندن' ),
        $public ? t( 'Indexing is not discouraged by WordPress', 'وردپرس درخواست عدم ایندکس ندارد' ) :
        t( 'Indexing discouraged. Verify the environment.', 'درخواست عدم ایندکس فعال است. محیط سایت را بررسی کنید.' ),
        admin_url( 'options-reading.php' ), ! $public );
    note( t( 'These are local settings. Check the actual sitemap, crawl access and indexed URLs separately.', 'این اطلاعات از تنظیمات محلی است. سایت‌مپ، دسترسی ربات‌ها و ایندکس واقعی را جداگانه بررسی کنید.' ) );
    if ( 'conflict' !== $provider ) {
        $path = 'core' === $provider ? '/wp-sitemap.xml' : '/sitemap_index.xml';
        link_to( t( 'Try default sitemap URL', 'بررسی نشانی پیش‌فرض سایت‌مپ' ), home_url( $path ) );
    }
    link_to( t( 'Open Search Console', 'ورود به Search Console' ), 'https://search.google.com/search-console' );
}

function updates(): void {
    $slug = 'cyberset-universal';
    $theme = wp_get_theme();
    item( t( 'Active theme', 'قالب فعال' ), $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) );
    $parent = wp_get_theme( $slug );
    $state = get_site_transient( 'update_themes' );
    $plugins = get_site_transient( 'update_plugins' );
    if ( $parent->exists() ) {
        $version = $parent->get( 'Version' );
        $new = $state->response[ $slug ]['new_version'] ?? '';
        $known = isset( $state->no_update[ $slug ] ) || '' !== $new;
        $available = $new && version_compare( $new, $version, '>' );
        $message = $available ? t( 'Available', 'نسخه جدید' ) . ' ' . $new :
            ( $known ? t( 'No newer version in cache', 'نسخه جدیدی در حافظه موقت نیست' ) : t( 'No update data yet', 'هنوز اطلاعات نسخه موجود نیست' ) );
        item( 'Cyberset Universal ' . $version, $message, '', $available );
        $auto = in_array( $slug, (array) get_site_option( 'auto_update_themes', array() ), true );
        item( t( 'Parent auto-update preference', 'انتخاب آپدیت خودکار قالب والد' ), $auto ? t( 'Selected', 'انتخاب شده' ) : t( 'Not selected', 'انتخاب نشده' ) );
    }
    foreach ( array( array( $state, t( 'Theme updates', 'آپدیت قالب‌ها' ) ), array( $plugins, t( 'Plugin updates', 'آپدیت افزونه‌ها' ) ) ) as $pair ) {
        $data = $pair[0];
        $found = isset( $data->response ) && is_array( $data->response );
        $detail = $found ? number_format_i18n( count( $data->response ) ) : t( 'Unknown', 'نامشخص' );
        if ( ! empty( $data->last_checked ) ) {
            $detail .= ' · ' . t( 'Checked', 'بررسی شده' ) . ' ' . stamp( (int) $data->last_checked );
        }
        item( $pair[1], $detail );
    }
    $next = wp_next_scheduled( 'wp_update_themes' );
    $late = $next && $next < time() - HOUR_IN_SECONDS;
    item( t( 'Theme check schedule', 'زمان‌بندی بررسی قالب' ), $next ? stamp( $next ) : t( 'No event found', 'رویداد یافت نشد' ), '', $late || ! $next );
    note( t( 'Cached data only. Host policy, filters and cron can affect actual updates.', 'اطلاعات از حافظه موقت است. سیاست میزبان، فیلترها و Cron بر اجرای آپدیت اثر دارند.' ) );
    if ( current_user_can( 'update_themes' ) || current_user_can( 'update_plugins' ) || current_user_can( 'update_core' ) ) {
        link_to( t( 'Review updates', 'مشاهده آپدیت‌ها' ), network_admin_url( 'update-core.php' ) );
    }
    if ( current_user_can( 'view_site_health_checks' ) ) {
        link_to( t( 'Site Health', 'سلامت سایت' ), admin_url( 'site-health.php' ) );
    }
}

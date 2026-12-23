<?php
/** Search integration. Leave head metadata, schema and indexing to core and one SEO plugin. */
defined( 'ABSPATH' ) || exit;

function csu_search_provider(): string {
    $rank  = defined( 'RANK_MATH_VERSION' ) || function_exists( 'rank_math_the_breadcrumbs' );
    $yoast = defined( 'WPSEO_VERSION' ) || function_exists( 'yoast_breadcrumb' );
    if ( $rank && $yoast ) {
        return 'conflict';
    }
    return $rank ? 'rank-math' : ( $yoast ? 'yoast' : 'core' );
}

add_action( 'admin_notices', static function () {
    if ( current_user_can( 'manage_options' ) && 'conflict' === csu_search_provider() ) {
        echo '<div class="notice notice-error"><p>';
        esc_html_e( 'Cyberset detected both Rank Math and Yoast SEO. Keep one active. Theme breadcrumbs are paused. Check metadata for duplicates.', 'cyberset-universal' );
        echo '</p></div>';
    }
} );

function csu_breadcrumbs(): void {
    if ( is_front_page() || is_404() || ! apply_filters( 'csu_show_breadcrumbs', true ) ) {
        return;
    }
    $provider = csu_search_provider();
    if ( 'rank-math' === $provider && function_exists( 'rank_math_the_breadcrumbs' ) ) {
        rank_math_the_breadcrumbs();
    } elseif ( 'yoast' === $provider && function_exists( 'yoast_breadcrumb' ) ) {
        $label = esc_attr__( 'Breadcrumbs', 'cyberset-universal' );
        yoast_breadcrumb( '<nav class="cs-crumbs" aria-label="' . $label . '">', '</nav>' );
    }
}

function csu_list_title(): string {
    if ( is_404() ) {
        return __( 'Page not found', 'cyberset-universal' );
    }
    if ( is_search() ) {
        /* translators: %s is the visitor's search query. */
        return sprintf( __( 'Search results for “%s”', 'cyberset-universal' ), get_search_query( false ) );
    }
    if ( is_archive() ) {
        return wp_strip_all_tags( get_the_archive_title() );
    }
    $page = (int) get_option( 'page_for_posts' );
    if ( is_home() && $page && 'page' === get_option( 'show_on_front' ) ) {
        return get_the_title( $page );
    }
    return __( 'Latest posts', 'cyberset-universal' );
}

function csu_post_credit(): void {
    if ( ! is_singular( 'post' ) || post_password_required() || ! apply_filters( 'csu_show_post_credit', true ) ) {
        return;
    }
    $name = get_the_author();
    ?>
    <div class="cs-credit">
        <?php if ( '' !== trim( $name ) && apply_filters( 'csu_show_author', true ) ) : ?>
            <span><?php esc_html_e( 'By', 'cyberset-universal' ); ?> <bdi><?php echo esc_html( $name ); ?></bdi></span>
        <?php endif; ?>
        <span><?php esc_html_e( 'Published', 'cyberset-universal' ); ?>
            <time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
        </span>
        <?php if ( get_the_modified_date( 'Y-m-d' ) > get_the_date( 'Y-m-d' ) && apply_filters( 'csu_show_modified_date', false ) ) : ?>
            <span><?php esc_html_e( 'Updated', 'cyberset-universal' ); ?>
                <time datetime="<?php echo esc_attr( get_the_modified_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_modified_date() ); ?></time>
            </span>
        <?php endif; ?>
    </div>
    <?php
}

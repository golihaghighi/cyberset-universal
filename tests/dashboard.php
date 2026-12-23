<?php
// Only run on the throwaway single-site CI environment.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'true' !== getenv( 'GITHUB_ACTIONS' ) || 'http://127.0.0.1:8899' !== home_url() ) {
    exit( 1 );
}
$check_csd = static function ( $condition, $why ) {
    if ( ! $condition ) {
        WP_CLI::error( $why );
    }
};
$check_csd( 6 === count( \Cyberset\Dashboard\widgets() ), 'Administrator should get six widgets.' );
$check_csd( csu_search_provider() === \Cyberset\Dashboard\provider(), 'Search providers disagree.' );
$check_csd( false !== has_action( 'wp_dashboard_setup', 'Cyberset\\Dashboard\\setup' ), 'Dashboard hook missing.' );
foreach ( array_keys( \Cyberset\Dashboard\widgets() ) as $key ) {
    ob_start();
    \Cyberset\Dashboard\render( $key );
    $markup = ob_get_clean();
    $check_csd( str_contains( $markup, 'class="csd-box"' ) && strlen( $markup ) > 45, 'Empty widget ' . $key );
}
$sample = clone get_posts( array( 'numberposts' => 1 ) )[0];
$sample->post_title = 'Sample';
$sample->post_content = '<h2 id="a">Title</h2><a href="#a">Jump</a><img alt="" src="art.png">';
$check_csd( array() === \Cyberset\Dashboard\flags( $sample ), 'Decorative image or valid anchor flagged.' );
$sample->post_content = '<h1 id="x">Title</h1><p id="x">Text</p><img src="art.png"><a href="#z">Jump</a>';
$check_csd( 4 === count( \Cyberset\Dashboard\flags( $sample ) ), 'HTML flags missing.' );
$original_admin = get_current_user_id();
$private_draft = wp_insert_post( array( 'post_status' => 'draft', 'post_title' => 'Only admin can see this draft', 'post_author' => $original_admin ) );
$check_csd( $private_draft > 0, 'Draft setup failed.' );
foreach ( array( 'editor' => 4, 'contributor' => 4, 'subscriber' => 0 ) as $role => $number ) {
    $id = wp_insert_user( array( 'user_login' => 'sample_' . $role, 'user_pass' => wp_generate_password( 30 ), 'role' => $role ) );
    $check_csd( ! is_wp_error( $id ), 'Role setup failed.' );
    wp_set_current_user( $id );
    $check_csd( count( \Cyberset\Dashboard\widgets() ) === $number, 'Role visibility ' . $role );
    ob_start();
    \Cyberset\Dashboard\render( 'updates' );
    \Cyberset\Dashboard\render( 'search' );
    $check_csd( '' === ob_get_clean(), 'Privileged widget exposed.' );
    if ( 'editor' !== $role ) {
        ob_start();
        \Cyberset\Dashboard\render( 'queue' );
        $check_csd( ! str_contains( ob_get_clean(), 'Only admin can see this draft' ), 'Draft exposure' );
    }
    wp_set_current_user( $original_admin );
}
WP_CLI::success( 'Dashboard role, sample, and markup checks passed.' );

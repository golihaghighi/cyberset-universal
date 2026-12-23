<?php
// Lightweight contract tests with local files. No live WordPress or GitHub requests.
if ( PHP_SAPI !== 'cli' ) { exit; }
define( 'ABSPATH', __DIR__ );
class WP_Error {
    public function __construct( public string $code, public string $message ) {}
}
function add_filter( $hook, $callback, $priority, $args ) { $GLOBALS['filters'][ $hook ] = $callback; }
function wp_safe_remote_get( $url, $args ) {
    check( $url === $GLOBALS['repo'] . '/releases/latest/download/update.json' );
    return $GLOBALS['manifest'];
}
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function wp_remote_retrieve_response_code( $v ) { return 200; }
function wp_remote_retrieve_body( $v ) { return json_encode( $v ); }
function is_php_version_compatible( $v ) { return $v !== '999.0'; }
function is_wp_version_compatible( $v ) { return $v !== '999.0'; }
function get_site_transient( $key ) { return $GLOBALS['state']; }
function download_url( $url, $timeout ) {
    $file = tempnam( sys_get_temp_dir(), 'cs-' );
    copy( 'dist/cyberset-universal.zip', $file );
    return $file;
}
function wp_delete_file( $f ) { unlink( $f ); }
function check( $ok ) { if ( ! $ok ) { throw new Exception( 'Update test failed' ); } }
require $argv[1];
$manifest = json_decode( file_get_contents( 'dist/update.json' ), true );
$repo = $manifest['repository'];
$slug = $manifest['theme'];
$headers = array( 'UpdateURI' => $repo );
$discover = $filters['update_themes_github.com'];
$download = $filters['upgrader_pre_download'];
check( 'other' === $discover( 'other', $headers, 'other' ) );
check( false === $discover( false, array(), $slug ) );
$item = $discover( false, $headers, $slug );
check( is_array( $item ) && $item['version'] === $manifest['version'] && ! isset( $item['autoupdate'] ) );
$manifest['requires_php'] = '999.0';
check( false === $discover( false, $headers, $slug ) );
$item['new_version'] = $item['version'];
$item['id'] = $repo;
$state = (object) array( 'response' => array( $slug => $item ) );
$extra = array( 'theme' => $slug );
check( false === $download( false, 'unrelated', null, array( 'theme' => 'different' ) ) );
check( is_wp_error( $download( false, 'untrusted', null, $extra ) ) );
foreach ( array( $extra, $extra + array( 'type' => 'theme', 'action' => 'update' ) ) as $meta ) {
    $file = $download( false, $item['package'], null, $meta );
    check( is_string( $file ) && is_file( $file ) );
    unlink( $file );
}
$state->response[ $slug ]['cs_sha256'] = str_repeat( '0', 64 );
check( is_wp_error( $download( false, $item['package'], null, $extra ) ) );
echo "Update contract tests passed.\n";

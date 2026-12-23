<?php
/**
 * Plugin Name: Cyberset Theme Updater
 * Description: Connects Cyberset Universal to the approved GitHub repository. Manage automatic updates on the parent theme.
 * Version: 0.1.0
 * Requires PHP: 8.2
 * Requires at least: 6.1
 * Update URI: false
 * License: GPL-2.0-or-later
 */
namespace Cyberset\ThemeUpdates;

defined( 'ABSPATH' ) || exit;

const SLUG = 'cyberset-universal';
const REPO = 'https://github.com/__CS_REPOSITORY__';

function is_version( $v ): bool {
    return is_string( $v ) && (bool) preg_match( '/^(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)$/D', $v );
}

function is_hash( $v ): bool {
    return is_string( $v ) && (bool) preg_match( '/^[a-f0-9]{64}$/D', $v );
}

function package_url( string $version ): string {
    return REPO . '/releases/download/v' . $version . '/' . SLUG . '.zip';
}

// Core limits how frequently the update check runs. Do not fetch on page views.
add_filter( 'update_themes_github.com', static function ( $previous, $data, $stylesheet ) {
    if ( SLUG !== $stylesheet || REPO !== ( $data['UpdateURI'] ?? '' ) || str_contains( REPO, '__CS_' ) ) {
        return $previous;
    }
    $result = wp_safe_remote_get(
        REPO . '/releases/latest/download/update.json',
        array( 'timeout' => 10, 'redirection' => 5, 'limit_response_size' => 8192 )
    );
    if ( is_wp_error( $result ) || 200 !== wp_remote_retrieve_response_code( $result ) ) {
        return false;
    }
    $m = json_decode( wp_remote_retrieve_body( $result ), true );
    if ( ! is_array( $m ) || 1 !== ( $m['schema'] ?? null ) || SLUG !== ( $m['theme'] ?? null )
        || REPO !== ( $m['repository'] ?? null ) || ! is_version( $m['version'] ?? null )
        || ! is_hash( $m['sha256'] ?? null ) ) {
        return false;
    }
    foreach ( array( 'requires', 'requires_php' ) as $key ) {
        if ( ! is_string( $m[ $key ] ?? null ) || ! preg_match( '/^[0-9]+\.[0-9]+(?:\.[0-9]+)?$/D', $m[ $key ] ) ) {
            return false;
        }
    }
    if ( ! is_wp_version_compatible( $m['requires'] ) || ! is_php_version_compatible( $m['requires_php'] ) ) {
        return false;
    }
    // Return metadata even for the current version so core can mark auto-update support.
    return array(
        'theme'        => SLUG,
        'version'      => $m['version'],
        'url'          => REPO . '/releases/tag/v' . $m['version'],
        'package'      => package_url( $m['version'] ),
        'requires'     => $m['requires'],
        'requires_php' => $m['requires_php'],
        'cs_sha256'    => $m['sha256'],
    );
}, 10, 3 );

// Validate the specific ZIP advertised during discovery. Do not affect other themes.
add_filter( 'upgrader_pre_download', static function ( $reply, $package, $upgrader, $extra ) {
    // Bulk updates and the "Update now" link send the theme slug without type or action.
    if ( SLUG !== ( $extra['theme'] ?? null ) || 'theme' !== ( $extra['type'] ?? 'theme' )
        || 'update' !== ( $extra['action'] ?? 'update' ) ) {
        return $reply;
    }
    if ( is_wp_error( $reply ) ) {
        return $reply;
    }
    $state = get_site_transient( 'update_themes' );
    $item = $state->response[ SLUG ] ?? array();
    if ( false !== $reply || ! is_version( $item['new_version'] ?? null ) ||
        ! is_hash( $item['cs_sha256'] ?? null ) || package_url( $item['new_version'] ) !== $package ||
        ( $item['package'] ?? null ) !== $package || REPO !== ( $item['id'] ?? null ) ) {
        return new \WP_Error( 'cs_unverified', 'Cannot verify this release. Refresh the theme update check.' );
    }
    $file = download_url( $package, 120 );
    if ( is_wp_error( $file ) ) {
        return $file;
    }
    $hash = hash_file( 'sha256', $file );
    if ( false === $hash || ! hash_equals( $item['cs_sha256'], $hash ) ) {
        wp_delete_file( $file );
        return new \WP_Error( 'cs_integrity', 'The downloaded theme did not match the release checksum.' );
    }
    return $file;
}, 99, 4 );

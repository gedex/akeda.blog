<?php
/**
 * Akeda theme setup. Design settings live in theme.json, layouts in templates/.
 *
 * @package Akeda
 */

declare( strict_types=1 );

namespace Akeda;

/**
 * Loads the same stylesheet in the editor as on the site.
 */
function setup(): void {
	add_editor_style( 'style.css' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\setup' );

/**
 * Loads the stylesheet on the site.
 */
function enqueue_styles(): void {
	wp_enqueue_style( 'akeda', get_stylesheet_uri(), array(), (string) wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_styles' );

/**
 * Registers the theme's blocks and list styles.
 */
function register_blocks(): void {
	wp_register_script_module(
		'akeda/glow',
		get_theme_file_uri( 'blocks/room/glow.js' ),
		array(),
		(string) wp_get_theme()->get( 'Version' )
	);

	register_block_type( __DIR__ . '/blocks/room' );
	register_block_type( __DIR__ . '/blocks/logo' );

	register_block_style(
		'core/list',
		array(
			'name'  => 'inline',
			'label' => __( 'In a row', 'akeda' ),
		)
	);
	register_block_style(
		'core/list',
		array(
			'name'  => 'stacked',
			'label' => __( 'Name and detail', 'akeda' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_blocks' );

/**
 * Marks the menu link to the current page. Core only does this for links picked from the page list.
 *
 * @param string $html  Rendered link.
 * @param array  $block Parsed block.
 * @return string
 */
function mark_current_link( string $html, array $block ): string {
	$url = (string) ( $block['attrs']['url'] ?? '' );

	if ( '' === $url || str_contains( $url, '#' ) || str_contains( $html, 'aria-current' ) ) {
		return $html;
	}

	$link_path    = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	$current_path = trim( (string) wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ), '/' );
	$tags         = new \WP_HTML_Tag_Processor( $html );

	if ( $link_path === $current_path && $tags->next_tag( 'a' ) ) {
		$tags->set_attribute( 'aria-current', 'page' );
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/navigation-link', __NAMESPACE__ . '\mark_current_link', 10, 2 );

/**
 * Lets keyboard users reach wide tables, which scroll sideways in their own box.
 *
 * @param string $html Rendered table block.
 * @return string
 */
function make_table_focusable( string $html ): string {
	$tags = new \WP_HTML_Tag_Processor( $html );

	if ( $tags->next_tag( 'figure' ) ) {
		$tags->set_attribute( 'tabindex', '0' );
		$tags->set_attribute( 'role', 'region' );
		$tags->set_attribute( 'aria-label', __( 'Table', 'akeda' ) );
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/table', __NAMESPACE__ . '\make_table_focusable' );

/**
 * Uses the theme's icon until a site icon is chosen in Settings.
 */
function fallback_icon(): void {
	if ( has_site_icon() ) {
		return;
	}

	printf(
		'<link rel="icon" href="%1$s" sizes="32x32"><link rel="icon" type="image/svg+xml" href="%2$s">' . "\n",
		esc_url( get_theme_file_uri( 'assets/img/favicon.ico' ) ),
		esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) )
	);
}
add_action( 'wp_head', __NAMESPACE__ . '\fallback_icon' );

/**
 * Sends visitors from retired pages to their replacements. A published page at the old address wins.
 */
function redirect_retired_pages(): void {
	$retired = array(
		'tentang' => '/about/',
	);

	if ( ! is_404() ) {
		return;
	}

	$path = trim( (string) wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH ), '/' );

	if ( isset( $retired[ $path ] ) ) {
		wp_safe_redirect( home_url( $retired[ $path ] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\redirect_retired_pages' );

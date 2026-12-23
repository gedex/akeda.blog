<?php
/**
 * Fills the local test site with copies of the public posts from akeda.blog.
 */

declare( strict_types=1 );

wp_delete_post( 1, true );
wp_delete_post( 2, true );
wp_delete_post( 3, true );

update_option( 'blogname', 'Akeda Bagus' );
update_option( 'blogdescription', 'Code wrangler' );
update_option( 'permalink_structure', '/%year%/%monthnum%/%day%/%postname%/' );

$posts = json_decode( (string) file_get_contents( __DIR__ . '/posts.json' ), true );
foreach ( $posts as $post ) {
	wp_insert_post( wp_slash( $post + array( 'post_status' => 'publish', 'post_author' => 1 ) ) );
}

$pages = array();
foreach ( array( 'home' => 'Home', 'posts' => 'Posts', 'about' => 'About me', 'kontak' => 'Kontak' ) as $slug => $title ) {
	$pages[ $slug ] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => '',
		)
	);
}

$about = WP_Block_Patterns_Registry::get_instance()->get_registered( 'akeda/about' );
wp_update_post(
	wp_slash(
		array(
			'ID'            => $pages['about'],
			'post_content'  => $about['content'],
			'page_template' => 'page-wide',
		)
	)
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $pages['home'] );
update_option( 'page_for_posts', $pages['posts'] );

$museum = get_page_by_path( 'museum-nasional-indonesia', OBJECT, 'post' );
$parent = wp_insert_comment( array( 'comment_post_ID' => $museum->ID, 'comment_author' => 'Sample Reader', 'comment_content' => 'Sample comment, to test the comment styles.' ) );
wp_insert_comment( array( 'comment_post_ID' => $museum->ID, 'comment_parent' => $parent, 'comment_author' => 'Sample Reply', 'comment_content' => 'Sample reply.' ) );

flush_rewrite_rules();

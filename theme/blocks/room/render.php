<?php
/**
 * Pixel art room block.
 *
 * The still image shows for visitors who prefer reduced motion. The button appears once view.js runs.
 *
 * @package Akeda
 */

$akeda_room_context = array(
	'isReady'   => false,
	'isPlaying' => true,
	'hasChosen' => false,
	'animated'  => get_theme_file_uri( 'blocks/room/lofi-room.gif' ),
	'still'     => get_theme_file_uri( 'blocks/room/lofi-room.png' ),
	'pause'     => __( 'Pause animation', 'akeda' ),
	'play'      => __( 'Play animation', 'akeda' ),
);

// The same derived state as view.js, so the first HTML is complete without JavaScript.
wp_interactivity_state(
	'akeda/room',
	array(
		'label'      => fn() => wp_interactivity_get_context()['pause'],
		'image'      => fn() => wp_interactivity_get_context()['animated'],
		'stillMedia' => fn() => '(prefers-reduced-motion: reduce)',
	)
);
?>
<div
	<?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	data-wp-interactive="akeda/room"
	<?php echo wp_interactivity_data_wp_context( $akeda_room_context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	data-wp-init="callbacks.init"
	data-wp-watch="callbacks.syncGlow"
>
	<picture>
		<source media="(prefers-reduced-motion: reduce)" srcset="<?php echo esc_url( $akeda_room_context['still'] ); ?>" data-wp-bind--media="state.stillMedia">
		<img
			src="<?php echo esc_url( $akeda_room_context['animated'] ); ?>"
			data-wp-bind--src="state.image"
			width="480"
			height="480"
			fetchpriority="high"
			alt="<?php esc_attr_e( 'Pixel art of an engineer with glasses, a small chin beard, headphones and a black t-shirt typing at a desk in a cozy apartment at night, with a steaming coffee.', 'akeda' ); ?>"
		>
	</picture>
	<button
		type="button"
		hidden
		data-wp-bind--hidden="!context.isReady"
		data-wp-bind--title="state.label"
		data-wp-class--is-paused="!context.isPlaying"
		data-wp-on--click="actions.toggle"
	>
		<svg class="icon-pause" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 2h4v12H3zM9 2h4v12H9z"/></svg>
		<svg class="icon-play" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M3 2h2v1h2v1h2v1h2v1h2v4h-2v1H9v1H7v1H5v1H3z"/></svg>
		<span class="screen-reader-text" data-wp-text="state.label"><?php echo esc_html( $akeda_room_context['pause'] ); ?></span>
	</button>
</div>

import { store, getContext } from '@wordpress/interactivity';
import { setGlow } from 'akeda/glow';

const REDUCED = '(prefers-reduced-motion: reduce)';

const { state } = store( 'akeda/room', {
	state: {
		get label() {
			const { isPlaying, pause, play } = getContext();
			return isPlaying ? pause : play;
		},
		get image() {
			const { isPlaying, hasChosen, animated, still } = getContext();
			return hasChosen && ! isPlaying ? still : animated;
		},
		// Once the visitor has used the button, their choice outranks the media query.
		get stillMedia() {
			return getContext().hasChosen ? 'not all' : REDUCED;
		},
	},
	actions: {
		toggle() {
			const context = getContext();
			context.isPlaying = ! context.isPlaying;
			context.hasChosen = true;
		},
	},
	callbacks: {
		init() {
			const context = getContext();
			const reduced = window.matchMedia( REDUCED );
			const follow = () => {
				if ( ! context.hasChosen ) {
					context.isPlaying = ! reduced.matches;
				}
			};
			follow();
			context.isReady = true;
			reduced.addEventListener( 'change', follow );
			return () => reduced.removeEventListener( 'change', follow );
		},
		syncGlow() {
			const { isReady, isPlaying } = getContext();
			setGlow( isReady && isPlaying );
		},
	},
} );

export { state };

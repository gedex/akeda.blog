// Lets visitors pause the animated room, or play it when reduced motion shows the still.
const room = document.querySelector('[data-room]');

if (room) {
	const button = room.querySelector('.room-toggle');
	const label = button.querySelector('.room-toggle-label');
	const picture = room.querySelector('picture');
	const img = picture.querySelector('img');
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const { animated, still } = room.dataset;
	let playing = !reduced.matches;

	const updateButton = () => {
		button.dataset.playing = String(playing);
		label.textContent = playing ? 'Pause animation' : 'Play animation';
		button.title = label.textContent;
		document.dispatchEvent(new CustomEvent('room:motion', { detail: { playing } }));
	};

	button.addEventListener('click', () => {
		playing = !playing;
		// The visitor's choice now outranks the media query.
		picture.querySelector('source')?.remove();
		img.src = playing ? animated : still;
		updateButton();
	});

	reduced.addEventListener('change', () => {
		if (picture.querySelector('source')) {
			playing = !reduced.matches;
			updateButton();
		}
	});

	updateButton();
	button.hidden = false;
}

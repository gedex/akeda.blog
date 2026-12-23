// A quiet gray pixel glow that follows the mouse, then rises and fades like steam.
// room.js turns it on and off, so the pause button and reduced motion cover it too.
(() => {
	const CELL = 4; // CSS px, the size of one pixel in the room art
	const RADIUS = 130; // CSS px
	const FADE = 1.2; // seconds
	const RISE = 22; // CSS px per second
	const LINGER = 900; // ms the light stays under a resting pointer
	const FRAME = 1000 / 30;
	const LEVELS = 3; // Fewer shades make the pixels easier to see.
	const COLOR = [46, 46, 46]; // A little above the page's 27, so it stays in the background.
	const BAYER = [0, 8, 2, 10, 12, 4, 14, 6, 3, 11, 1, 9, 15, 7, 13, 5].map((n) => (n + 0.5) / 16);

	const canvas = document.createElement('canvas');
	canvas.className = 'glow';
	canvas.setAttribute('aria-hidden', 'true');
	document.body.prepend(canvas);
	const context = canvas.getContext('2d');

	let width = 0;
	let height = 0;
	let heat;
	let image;
	let enabled = false;
	let frame = 0;
	let lastFrame = 0;
	let lastMove = -Infinity;
	const target = { x: 0, y: 0 };
	const light = { x: 0, y: 0, power: 0 };

	const resize = () => {
		width = canvas.width = Math.ceil(window.innerWidth / CELL);
		height = canvas.height = Math.ceil(window.innerHeight / CELL);
		canvas.style.width = `${width * CELL}px`;
		canvas.style.height = `${height * CELL}px`;
		heat = new Float32Array(width * height);
		image = context.createImageData(width, height);
		for (let i = 0; i < image.data.length; i += 4) {
			image.data.set(COLOR, i);
		}
	};

	const cool = (seconds) => {
		const keep = Math.exp(-seconds / FADE);
		const drain = 0.04 * seconds; // Finishes the last faint pixels.
		const rise = Math.min(1, (RISE * seconds) / CELL);
		const lastRow = width * (height - 1);
		for (let i = 0; i < heat.length; i++) {
			const below = i < lastRow ? heat[i + width] : 0;
			heat[i] = Math.max(0, (heat[i] + (below - heat[i]) * rise) * keep - drain);
		}
	};

	const shine = (fromX, fromY) => {
		const reach = RADIUS / CELL;
		const dx = light.x - fromX;
		const dy = light.y - fromY;
		const length = dx * dx + dy * dy || 1;
		const left = Math.max(0, Math.floor(Math.min(fromX, light.x) - reach));
		const right = Math.min(width - 1, Math.ceil(Math.max(fromX, light.x) + reach));
		const top = Math.max(0, Math.floor(Math.min(fromY, light.y) - reach));
		const bottom = Math.min(height - 1, Math.ceil(Math.max(fromY, light.y) + reach));
		for (let y = top; y <= bottom; y++) {
			for (let x = left; x <= right; x++) {
				// Distance to the path since the last frame, so fast moves leave no gaps.
				const along = Math.max(0, Math.min(1, ((x - fromX) * dx + (y - fromY) * dy) / length));
				const away = Math.hypot(x - fromX - dx * along, y - fromY - dy * along) / reach;
				if (away < 1) {
					const i = y * width + x;
					heat[i] = Math.max(heat[i], (1 - away * away) ** 2 * light.power);
				}
			}
		}
	};

	const paint = () => {
		let visible = false;
		for (let i = 0; i < heat.length; i++) {
			const x = i % width;
			const y = (i / width) | 0;
			const level = Math.floor(heat[i] * LEVELS + BAYER[(y & 3) * 4 + (x & 3)]);
			image.data[i * 4 + 3] = (Math.min(level, LEVELS) / LEVELS) * 255;
			visible ||= level > 0;
		}
		context.putImageData(image, 0, 0);
		return visible;
	};

	const tick = (now) => {
		frame = requestAnimationFrame(tick);
		if (now - lastFrame < FRAME - 2) {
			return;
		}
		const seconds = Math.min(0.1, (now - lastFrame) / 1000);
		lastFrame = now;

		const awake = now - lastMove < LINGER;
		light.power += ((awake ? 1 : 0) - light.power) * (1 - Math.exp(-seconds / 0.15));
		const { x, y } = light;
		const ease = 1 - Math.exp(-seconds / 0.09);
		light.x += (target.x - x) * ease;
		light.y += (target.y - y) * ease;

		cool(seconds);
		shine(x, y);
		if (!paint() && !awake) {
			stop();
		}
	};

	const stop = () => {
		cancelAnimationFrame(frame);
		frame = 0;
		light.power = 0;
		heat.fill(0);
		context.clearRect(0, 0, width, height);
	};

	window.addEventListener(
		'pointermove',
		(event) => {
			if (!enabled || event.pointerType === 'touch') {
				return;
			}
			target.x = event.clientX / CELL;
			target.y = event.clientY / CELL;
			lastMove = performance.now();
			if (!frame) {
				light.x = target.x;
				light.y = target.y;
				lastFrame = lastMove;
				frame = requestAnimationFrame(tick);
			}
		},
		{ passive: true }
	);

	document.documentElement.addEventListener('pointerleave', () => {
		lastMove = -Infinity;
	});

	window.addEventListener('resize', resize);

	document.addEventListener('room:motion', (event) => {
		enabled = event.detail.playing;
		if (!enabled) {
			stop();
		}
	});

	resize();
})();

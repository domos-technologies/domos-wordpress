import AlpineCore from 'alpinejs';
import persist from '@alpinejs/persist';

/**
 * Alpine for the plugin's pages: the exposé and the portfolio list of [domos-portfolio].
 *
 * Both render into a shadow root, which Alpine does not look into on its own, so the plugin initializes
 * those shadow roots itself. When the theme brings its own Alpine 3 (window.Alpine), the plugin uses that one
 * and does not start a second: two Alpines on one page would both initialize the theme's components. The
 * exposé HTML from immocore uses the names slider, lottie and x-lightbox, so those stay as they are.
 * Without an Alpine 3 of the theme, the plugin starts its own Alpine, as before.
 */

type AlpinePlugin = (alpine: typeof AlpineCore) => void;

declare global {
	interface Window {
		Alpine?: typeof AlpineCore;
	}
}

/** Elements of the plugin whose shadow root holds Alpine components */
const SHADOW_HOSTS = '.domos-estate, .domos-portfolio';

/** Shadow roots that are initialized already, so a late alpine:init of the theme never initializes them twice */
const initializedRoots = new WeakSet<ShadowRoot>();

// Keep the theme's Alpine when it is there already; a theme that loads its Alpine later replaces this one
if (!window.Alpine) {
	window.Alpine = AlpineCore;
}

/**
 * The Alpine the plugin works with: the theme's when it is an Alpine 3 (it has plugin() and initTree()),
 * otherwise the plugin's own. An Alpine 2 of an old theme cannot take the plugin's components.
 */
export function getPageAlpine(alpine: unknown): typeof AlpineCore {
	if (alpine === AlpineCore || typeof alpine !== 'object' || alpine === null) {
		return AlpineCore;
	}

	const candidate = alpine as Partial<typeof AlpineCore>;

	return typeof candidate.plugin === 'function' && typeof candidate.initTree === 'function'
		? (alpine as typeof AlpineCore)
		: AlpineCore;
}

function initShadowRoots(alpine: typeof AlpineCore): void {
	for (const element of Array.from(document.querySelectorAll(SHADOW_HOSTS))) {
		const root = element.shadowRoot;

		if (!root || initializedRoots.has(root)) {
			continue;
		}

		initializedRoots.add(root);
		// @ts-ignore initTree accepts a shadow root, it walks its children
		alpine.initTree(root);
	}
}

/**
 * Adds the plugins to the Alpine of the page once the document is ready, when deferred theme scripts have
 * run and set their Alpine. With the plugin's own Alpine it starts it; the theme starts its own Alpine itself.
 */
export function startWhenReady(plugins: AlpinePlugin[] = []): void {
	const start = () => {
		const alpine = getPageAlpine(window.Alpine);

		alpine.plugin(persist);
		plugins.forEach((plugin) => alpine.plugin(plugin));

		if (alpine !== AlpineCore) {
			initShadowRoots(alpine);

			return;
		}

		window.addEventListener('alpine:init', () => initShadowRoots(alpine));
		alpine.start();
	};

	// Deferred scripts run while the document is "interactive" and before DOMContentLoaded, so a theme's
	// deferred Alpine after this script is only there at DOMContentLoaded. "load" covers a script that is
	// added after DOMContentLoaded; once the page is complete it starts at once.
	if (document.readyState === 'complete') {
		start();

		return;
	}

	let hasStarted = false;
	const startOnce = () => {
		if (!hasStarted) {
			hasStarted = true;
			start();
		}
	};

	document.addEventListener('DOMContentLoaded', startOnce, { once: true });
	window.addEventListener('load', startOnce, { once: true });
}

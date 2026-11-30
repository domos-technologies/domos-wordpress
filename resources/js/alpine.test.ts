import { beforeEach, describe, expect, it, mock } from 'bun:test';

/** A shadow host of the plugin, as document.querySelectorAll() returns it */
type FakeHost = { shadowRoot: object | null };

/** An Alpine 3: it can take plugins, initialize a tree and start */
function createAlpine() {
	return { plugin: mock(() => undefined), initTree: mock(() => undefined), start: mock(() => undefined) };
}

/** The plugin's own Alpine; the real one needs a whole DOM to load */
const ownAlpine = createAlpine();

mock.module('alpinejs', () => ({ default: ownAlpine }));
mock.module('@alpinejs/persist', () => ({ default: () => undefined }));

let hosts: FakeHost[] = [];

beforeEach(() => {
	hosts = [{ shadowRoot: { id: 'estate' } }, { shadowRoot: { id: 'portfolio' } }, { shadowRoot: null }];
	ownAlpine.plugin.mockClear();
	ownAlpine.initTree.mockClear();
	ownAlpine.start.mockClear();

	const fakeWindow = globalThis as any;
	fakeWindow.window = fakeWindow;
	fakeWindow.Alpine = undefined;
	fakeWindow.addEventListener = () => undefined;
	fakeWindow.document = {
		readyState: 'complete',
		querySelectorAll: () => hosts,
		addEventListener: () => undefined,
	};
});

describe('getPageAlpine', () => {
	it('uses the Alpine 3 of the theme', async () => {
		const { getPageAlpine } = await import('./alpine');
		const themeAlpine = createAlpine();

		expect(getPageAlpine(themeAlpine)).toBe(themeAlpine as any);
	});

	it('uses its own Alpine without one of the theme', async () => {
		const { getPageAlpine } = await import('./alpine');

		expect(getPageAlpine(undefined)).toBe(ownAlpine as any);
		expect(getPageAlpine(null)).toBe(ownAlpine as any);
	});

	it('uses its own Alpine next to an Alpine 2 of an old theme, which cannot take plugins', async () => {
		const { getPageAlpine } = await import('./alpine');

		expect(getPageAlpine({ version: '2.8.2', start: () => undefined })).toBe(ownAlpine as any);
	});
});

describe('startWhenReady', () => {
	it('adds the plugins to the Alpine of the theme, initializes the shadow roots and starts no second Alpine', async () => {
		const { startWhenReady } = await import('./alpine');
		const themeAlpine = createAlpine();
		const componentPlugin = () => undefined;
		(globalThis as any).Alpine = themeAlpine;

		startWhenReady([componentPlugin]);

		expect(themeAlpine.plugin).toHaveBeenCalledWith(componentPlugin);
		expect(themeAlpine.initTree.mock.calls.map(([root]) => (root as { id: string }).id)).toEqual(['estate', 'portfolio']);
		expect(themeAlpine.start).not.toHaveBeenCalled();
		expect(ownAlpine.start).not.toHaveBeenCalled();
	});

	it('initializes a shadow root only once when it starts again', async () => {
		const { startWhenReady } = await import('./alpine');
		const themeAlpine = createAlpine();
		hosts = [{ shadowRoot: { id: 'once' } }];
		(globalThis as any).Alpine = themeAlpine;

		startWhenReady();
		startWhenReady();

		expect(themeAlpine.initTree).toHaveBeenCalledTimes(1);
	});

	it('starts its own Alpine with the plugins when the theme has none', async () => {
		const { startWhenReady } = await import('./alpine');
		const componentPlugin = () => undefined;

		startWhenReady([componentPlugin]);

		expect(ownAlpine.plugin).toHaveBeenCalledWith(componentPlugin);
		expect(ownAlpine.start).toHaveBeenCalledTimes(1);
	});

	it('starts its own Alpine next to an Alpine 2 of an old theme and leaves the theme alone', async () => {
		const { startWhenReady } = await import('./alpine');
		const alpineTwo = { version: '2.8.2', start: mock(() => undefined) };
		(globalThis as any).Alpine = alpineTwo;

		startWhenReady();

		expect(ownAlpine.start).toHaveBeenCalledTimes(1);
		expect(alpineTwo.start).not.toHaveBeenCalled();
	});
});

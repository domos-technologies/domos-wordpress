import { beforeEach, describe, expect, it, mock } from 'bun:test';
import { createPortfolioList } from './index';
import type { PortfolioOptions, SearchResult } from './api';

/** search() of the list against a stubbed immocore: answers, errors, rate limit and the order of answers */

const OPTIONS: PortfolioOptions = {
	language: 'de',
	filters: { usages: [], offer_types: [], availabilities: [], sorts: [], default_sort: 'name', max_locations: 10 },
	list: { heading: '', page_size: 24, auto_load_limit: 72, max_limit: 960 },
	texts: {},
	map_url: 'https://kunde.immocore.com/api/embeds/v1/portfolio-map',
};

function createResult(total: number): SearchResult {
	return { total, limit: 24, data: [], locations: [] } as unknown as SearchResult;
}

/** Answers of the search endpoint, one per call; a function answers later or fails */
let searchAnswers: Array<() => Promise<Response>> = [];

function answerWith(body: unknown, status = 200): () => Promise<Response> {
	return async () => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

beforeEach(() => {
	searchAnswers = [];

	const fakeWindow = globalThis as any;
	fakeWindow.window = fakeWindow;
	fakeWindow.innerWidth = 1440;
	fakeWindow.location = new URL('https://example.com/immobilien/');
	fakeWindow.history = { state: null, replaceState: () => undefined };
	fakeWindow.addEventListener = () => undefined;
	fakeWindow.document = { addEventListener: () => undefined };
	fakeWindow.fetch = mock(async (url: string) => {
		if (url.includes('/api/sync/v3/portfolio')) {
			return answerWith(OPTIONS)();
		}

		const answer = searchAnswers.shift();

		return answer ? answer() : answerWith(createResult(0))();
	});
});

async function createStartedList() {
	const list = createPortfolioList() as ReturnType<typeof createPortfolioList> & Record<string, any>;

	list.$root = { dataset: { immocoreUrl: 'https://kunde.immocore.com' } };
	list.$refs = {};
	list.$nextTick = (callback: () => void) => callback();
	list.observeToolbar = () => undefined;
	list.observeEndOfList = () => undefined;
	list.sendFiltersToMap = () => undefined;

	searchAnswers.push(answerWith(createResult(5)));
	await list.init();
	await Bun.sleep(0);

	return list;
}

describe('searching', () => {
	it('shows the answer of immocore', async () => {
		const list = await createStartedList();

		expect(list.result?.total).toBe(5);
		expect(list.isLoading).toBe(false);
		expect(list.hasSearchFailed).toBe(false);
	});

	it('shows a notice instead of the spinner when the search fails, and keeps the older results', async () => {
		const list = await createStartedList();
		searchAnswers.push(answerWith({ error: 'down' }, 500));
		const consoleError = console.error;
		console.error = () => undefined;

		await list.search();

		console.error = consoleError;
		expect(list.hasSearchFailed).toBe(true);
		expect(list.result?.total).toBe(5);
		expect(list.isLoading).toBe(false);
	});

	it('removes the notice when a later search works again', async () => {
		const list = await createStartedList();
		searchAnswers.push(answerWith({ error: 'down' }, 500), answerWith(createResult(2)));
		const consoleError = console.error;
		console.error = () => undefined;

		await list.search();
		await list.search();

		console.error = consoleError;
		expect(list.hasSearchFailed).toBe(false);
		expect(list.result?.total).toBe(2);
	});

	it('tells the visitor to wait when immocore limits the requests, without the error notice', async () => {
		const list = await createStartedList();
		searchAnswers.push(answerWith({}, 429));

		await list.search();

		expect(list.hasNotice).toBe(true);
		expect(list.hasSearchFailed).toBe(false);
	});

	it('drops an older answer that arrives after a newer one', async () => {
		const list = await createStartedList();
		let answerSlowly: (response: Response) => void = () => undefined;
		searchAnswers.push(
			() => new Promise<Response>((resolve) => (answerSlowly = resolve)),
			answerWith(createResult(1)),
		);

		const older = list.search();
		await list.search();
		answerSlowly(await answerWith(createResult(99))());
		await older;

		expect(list.result?.total).toBe(1);
	});

	it('leaves no empty space when immocore does not answer with the options', async () => {
		(globalThis as any).fetch = mock(async () => new Response('', { status: 503 }));
		const list = createPortfolioList() as ReturnType<typeof createPortfolioList> & Record<string, any>;
		list.$root = { dataset: { immocoreUrl: 'https://kunde.immocore.com' } };
		list.$refs = {};
		const consoleError = console.error;
		console.error = () => undefined;

		await list.init();

		console.error = consoleError;
		expect(list.hasFailed).toBe(true);
		expect(list.options).toBeNull();
	});
});

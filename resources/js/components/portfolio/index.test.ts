import { beforeEach, describe, expect, it, mock } from 'bun:test';
import { createFreeAreas, createPortfolioList, readUsageIcons } from './index';
import type { PortfolioOptions } from './api';

/** The component as Alpine would hand it its magics; search() and the address are stubbed */
function createList() {
	const list = createPortfolioList() as ReturnType<typeof createPortfolioList> & Record<string, any>;
	const placeSearch = { contains: () => false, getRootNode: () => ({ activeElement: null }) };
	const extraFilters = {};
	const map = { contentWindow: { postMessage: mock(() => undefined) } };

	list.$refs = { placeSearch, extraFilters, map };
	list.$root = {};
	list.$nextTick = (callback: () => void) => callback();
	list.search = mock(async () => undefined);
	list.options = {
		language: 'de',
		filters: { usages: [], offer_types: [], availabilities: [], sorts: [], default_sort: 'name', max_locations: 2 },
		list: { heading: '', page_size: 24, auto_load_limit: 72, max_limit: 960 },
		texts: {},
		map_url: 'https://kunde.immocore.com/api/embeds/v1/portfolio-map',
	} satisfies PortfolioOptions;
	list.defaults = { sort: 'name', pageSize: 24, maxLimit: 960, maxLocations: 2 };

	return { list, map, placeSearch, extraFilters };
}

beforeEach(() => {
	(globalThis as any).window = globalThis;
});

describe('picking places', () => {
	it('adds a picked place, clears the search text and searches again', () => {
		const { list } = createList();
		list.searchText = 'Frank';

		list.pickPlace({ id: 'a', label: 'Frankfurt' });

		expect(list.filters.locations).toEqual(['a']);
		expect(list.searchText).toBe('');
		expect(list.filters.search).toBe('');
		expect(list.isPickingPlace).toBe(true);
		expect(list.search).toHaveBeenCalledTimes(1);
	});

	it('removes a place that is picked already, so the suggestions toggle', () => {
		const { list } = createList();

		list.pickPlace({ id: 'a', label: 'Frankfurt' });
		list.pickPlace({ id: 'a', label: 'Frankfurt' });

		expect(list.filters.locations).toEqual([]);
	});

	it('adds no place beyond the maximum of the options', () => {
		const { list } = createList();

		['a', 'b', 'c'].forEach((id) => list.pickPlace({ id, label: id }));

		expect(list.filters.locations).toEqual(['a', 'b']);
	});

	it('starts again with the first batch when a filter changes', () => {
		const { list } = createList();
		list.filters = { ...list.filters, limit: 72 };

		list.pickPlace({ id: 'a', label: 'Frankfurt' });

		expect(list.filters.limit).toBe(24);
	});
});

describe('closing the suggestions', () => {
	it('drops the suggestions of a text the field no longer shows after a pick', () => {
		const { list } = createList();
		list.placeText = 'Frank';
		list.places = [{ id: 'a', label: 'Frankfurt' }];
		list.isPlaceListOpen = true;
		list.searchText = '';

		list.closePlaceList();

		expect(list.isPlaceListOpen).toBe(false);
		expect(list.placeText).toBe('');
		expect(list.places).toEqual([]);
	});

	it('keeps the suggestions while the field still shows their text', () => {
		const { list } = createList();
		list.placeText = 'Frank';
		list.searchText = 'Frank';
		list.places = [{ id: 'a', label: 'Frankfurt' }];

		list.closePlaceList();

		expect(list.places).toHaveLength(1);
	});

	it('closes suggestions and extra filters on a click outside, but not on a click inside', () => {
		const { list, placeSearch, extraFilters } = createList();
		list.isPlaceListOpen = true;
		list.isExtraFiltersOpen = true;
		(globalThis as any).document = { documentElement: { style: { removeProperty: () => undefined } } };

		list.closeOnOutsideClick({ composedPath: () => [placeSearch] } as unknown as Event);

		expect(list.isPlaceListOpen).toBe(true);
		expect(list.isExtraFiltersOpen).toBe(false);

		list.closeOnOutsideClick({ composedPath: () => [extraFilters] } as unknown as Event);

		expect(list.isPlaceListOpen).toBe(false);
	});

	it('moves through the suggestions within their bounds', () => {
		const { list } = createList();
		list.places = [{ id: 'a', label: 'A' }, { id: 'b', label: 'B' }];

		list.movePlace(1);
		list.movePlace(1);
		list.movePlace(1);

		expect(list.activePlace).toBe(1);
		expect(list.isPlaceListOpen).toBe(true);

		list.movePlace(-1);
		list.movePlace(-1);

		expect(list.activePlace).toBe(0);
	});

	it('picks the active suggestion with Enter only while the list is open', () => {
		const { list } = createList();
		list.places = [{ id: 'a', label: 'A' }];
		list.activePlace = 0;

		expect(list.pickActivePlace()).toBe(false);

		list.isPlaceListOpen = true;

		expect(list.pickActivePlace()).toBe(true);
		expect(list.filters.locations).toEqual(['a']);
	});
});

describe('messages of the map', () => {
	const message = (data: unknown, source: unknown, origin = 'https://kunde.immocore.com') => ({ data, source, origin }) as unknown as MessageEvent;

	it('accepts the map being ready only from the map window and origin, then tells it the layout', () => {
		const { list, map } = createList();

		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:ready' }, {}));
		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:ready' }, map.contentWindow, 'https://evil.example'));

		expect(list.isMapReady).toBe(false);

		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:ready' }, map.contentWindow));

		expect(list.isMapReady).toBe(true);
		expect(map.contentWindow.postMessage).toHaveBeenCalledWith({ type: 'immocore:portfolio-map:layout', narrow: false }, 'https://kunde.immocore.com');
	});

	it('follows the popup of the map, so phones can hide the list/map switch', () => {
		const { list, map } = createList();

		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:popup-opened', id: 'x' }, map.contentWindow));

		expect(list.isPopupOpen).toBe(true);

		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:popup-closed' }, map.contentWindow));

		expect(list.isPopupOpen).toBe(false);
	});

	it('sends the map nothing before it is ready', () => {
		const { list, map } = createList();

		list.postToMap({ type: 'immocore:portfolio-map:show-estate', id: 'x' });

		expect(map.contentWindow.postMessage).not.toHaveBeenCalled();
	});

	it('sends changed filters to the map only once', () => {
		const { list, map } = createList();
		list.receiveMapMessage(message({ type: 'immocore:portfolio-map:ready' }, map.contentWindow));
		map.contentWindow.postMessage.mockClear();
		list.filters = { ...list.filters, usage: 'office' };

		list.sendFiltersToMap();
		list.sendFiltersToMap();

		expect(map.contentWindow.postMessage).toHaveBeenCalledTimes(1);
		expect(map.contentWindow.postMessage).toHaveBeenCalledWith({ type: 'immocore:portfolio-map:filters', query: { language: 'de', usage: 'office', sort: 'name' } }, 'https://kunde.immocore.com');
	});
});

describe('usage icons', () => {
	it('reads the icons the shortcode prints', () => {
		expect(readUsageIcons({ textContent: '{"office":"<svg></svg>"}' } as HTMLElement)).toEqual({ office: '<svg></svg>' });
	});

	it('ignores missing or broken icons', () => {
		expect(readUsageIcons(undefined)).toEqual({});
		expect(readUsageIcons({ textContent: '{broken' } as HTMLElement)).toEqual({});
		expect(readUsageIcons({ textContent: '["svg"]' } as HTMLElement)).toEqual({});
	});

	it('shows the default icon for a usage without its own icon', () => {
		const { list } = createList();
		list.usageIcons = { office: 'office-svg', default: 'default-svg' };

		expect(list.getUsageIcon('office')).toBe('office-svg');
		expect(list.getUsageIcon('custom-usage')).toBe('default-svg');
	});
});

describe('free areas of a tile', () => {
	it('opens and closes the free areas', () => {
		(globalThis as any).requestAnimationFrame = (callback: () => void) => callback();
		const areas = createFreeAreas() as ReturnType<typeof createFreeAreas> & Record<string, any>;
		areas.$refs = { areaList: { scrollHeight: 400, scrollTop: 0, clientHeight: 200 } };

		areas.toggle();

		expect(areas.isOpen).toBe(true);
		expect(areas.hasMoreBelow).toBe(true);

		areas.toggle();

		expect(areas.isOpen).toBe(false);
	});

	it('hides the hint once the end of the areas is reached', () => {
		const areas = createFreeAreas() as ReturnType<typeof createFreeAreas> & Record<string, any>;
		areas.$refs = { areaList: { scrollHeight: 400, scrollTop: 198, clientHeight: 200 } };

		areas.measure();

		expect(areas.hasMoreBelow).toBe(false);
	});
});

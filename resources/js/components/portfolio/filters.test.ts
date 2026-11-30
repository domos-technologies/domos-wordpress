import { describe, expect, it } from 'bun:test';
import {
	countActiveExtraFilters,
	createEmptyFilters,
	LIMITS,
	hasActiveFilters,
	parseAmount,
	parseLocations,
	readFilters,
	sanitizeLimit,
	toFilterQuery,
	toSearchQuery,
	togglePlace,
	writeFilters,
} from './filters';
import type { FilterDefaults } from './filters';

const defaults: FilterDefaults = { sort: 'name', pageSize: 24, maxLimit: 960, maxLocations: 10 };

describe('readFilters', () => {
	it('cuts values of a hand-edited address down to what immocore accepts, so the search still answers', () => {
		const filters = readFilters(
			new URLSearchParams(`suche=${'a'.repeat(300)}&flaeche_bis=99999999&miete_bis=5000000&sortierung=${'x'.repeat(150)}`),
			defaults,
		);

		expect(filters.search).toHaveLength(LIMITS.searchLength);
		expect(filters.areaMax).toBe(LIMITS.area);
		expect(filters.rentMax).toBe(LIMITS.rent);
		expect(filters.sort).toHaveLength(LIMITS.textLength);
	});

	it('reads the filters under the URL names of the page /objekte', () => {
		const filters = readFilters(
			new URLSearchParams('suche=Hafen&ort=a,b&nutzung=office&flaeche_von=100&flaeche_bis=500&provisionsfrei=ja&verfuegbar=sofort&miete_bis=20&angebot=miete&sortierung=neueste&anzahl=48'),
			defaults,
		);

		expect(filters).toEqual({
			search: 'Hafen',
			locations: ['a', 'b'],
			usage: 'office',
			areaMin: 100,
			areaMax: 500,
			commissionFree: 'ja',
			availability: 'sofort',
			rentMax: 20,
			offerType: 'miete',
			sort: 'neueste',
			limit: 48,
		});
	});

	it('starts empty without parameters', () => {
		expect(readFilters(new URLSearchParams(''), defaults)).toEqual(createEmptyFilters(defaults));
	});

	it('ignores broken values from an old or crafted link', () => {
		const filters = readFilters(new URLSearchParams('flaeche_von=viel&miete_bis=-5&provisionsfrei=vielleicht&anzahl=999999'), defaults);

		expect(filters.areaMin).toBeNull();
		expect(filters.rentMax).toBeNull();
		expect(filters.commissionFree).toBe('');
		expect(filters.limit).toBe(960);
	});

	it('ignores the old feature filter of an outdated link', () => {
		expect(readFilters(new URLSearchParams('merkmale[0]=aufzug'), defaults)).toEqual(createEmptyFilters(defaults));
	});
});

describe('writeFilters', () => {
	it('writes changed filters and keeps the other parameters of the page', () => {
		const filters = { ...createEmptyFilters(defaults), usage: 'office', limit: 48 };

		const url = writeFilters(new URL('https://example.com/objekte/?page_id=7'), filters, defaults);

		expect(url.searchParams.get('page_id')).toBe('7');
		expect(url.searchParams.get('nutzung')).toBe('office');
		expect(url.searchParams.get('anzahl')).toBe('48');
	});

	it('leaves out empty filters and defaults', () => {
		const url = writeFilters(new URL('https://example.com/objekte/?suche=alt&sortierung=neueste'), createEmptyFilters(defaults), defaults);

		expect(url.search).toBe('');
	});

	it('restores the same filters it wrote', () => {
		const filters = { ...createEmptyFilters(defaults), search: 'Büro am Hafen', locations: ['x', 'y'], areaMin: 10, commissionFree: 'nein', rentMax: 25 };

		const url = writeFilters(new URL('https://example.com/'), filters, defaults);

		expect(readFilters(url.searchParams, defaults)).toEqual(filters);
	});
});

describe('toFilterQuery', () => {
	it('turns the filters into the parameters of the search API v3', () => {
		const filters = { ...createEmptyFilters(defaults), search: ' Hafen ', locations: ['a', 'b'], areaMin: 100, commissionFree: 'ja' };

		expect(toFilterQuery(filters, 'en')).toEqual({
			language: 'en',
			search: 'Hafen',
			locations: 'a,b',
			area_min: '100',
			commission_free: '1',
			sort: 'name',
		});
	});

	it('sends commission with "0" and leaves out empty filters', () => {
		expect(toFilterQuery({ ...createEmptyFilters(defaults), commissionFree: 'nein' }, 'de')).toEqual({ language: 'de', commission_free: '0', sort: 'name' });
	});
});

describe('togglePlace', () => {
	it('adds a new place at the end', () => {
		expect(togglePlace(['a'], 'b', 10)).toEqual(['a', 'b']);
	});

	it('removes a place that was picked before', () => {
		expect(togglePlace(['a', 'b', 'c'], 'b', 10)).toEqual(['a', 'c']);
	});

	it('adds no place beyond the maximum but still removes one', () => {
		expect(togglePlace(['a', 'b'], 'c', 2)).toEqual(['a', 'b']);
		expect(togglePlace(['a', 'b'], 'a', 2)).toEqual(['b']);
	});
});

describe('toSearchQuery', () => {
	it('adds the number of estates and the link to the exposé pages of the website', () => {
		const filters = { ...createEmptyFilters(defaults), usage: 'office', limit: 48 };

		expect(toSearchQuery(filters, 'de', 'https://example.com/objekte/{slug}')).toEqual({
			language: 'de',
			usage: 'office',
			sort: 'name',
			limit: '48',
			estate_url: 'https://example.com/objekte/{slug}',
		});
	});

	it('leaves out the exposé link when the list links to the pages of the portfolio', () => {
		expect(toSearchQuery(createEmptyFilters(defaults), 'en', null)).toEqual({ language: 'en', sort: 'name', limit: '24' });
	});
});

describe('helpers', () => {
	it('parses whole amounts of at least zero', () => {
		expect(parseAmount('12.7', 100)).toBe(12);
		expect(parseAmount('', 100)).toBeNull();
		expect(parseAmount('-1', 100)).toBeNull();
		expect(parseAmount(null, 100)).toBeNull();
		expect(parseAmount('250', 100)).toBe(100);
	});

	it('keeps place ids once, without empty parts, at most the maximum', () => {
		expect(parseLocations(' a, ,b,a ', 10)).toEqual(['a', 'b']);
		expect(parseLocations('1,2,3', 2)).toEqual(['1', '2']);
	});

	it('rounds the amount up to whole batches within the bounds', () => {
		expect(sanitizeLimit(25, defaults)).toBe(48);
		expect(sanitizeLimit(1, defaults)).toBe(24);
		expect(sanitizeLimit(null, defaults)).toBe(24);
		expect(sanitizeLimit(5000, defaults)).toBe(960);
	});

	it('counts the area range once among the extra filters', () => {
		expect(countActiveExtraFilters({ ...createEmptyFilters(defaults), areaMin: 1, areaMax: 2, rentMax: 20 })).toBe(2);
	});

	it('ignores the rent/buy filter when the portfolio does not offer both', () => {
		const filters = { ...createEmptyFilters(defaults), offerType: 'kauf' };

		expect(hasActiveFilters(filters, false)).toBe(false);
		expect(hasActiveFilters(filters, true)).toBe(true);
	});
});

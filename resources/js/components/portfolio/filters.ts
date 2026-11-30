import type { MapFilterQuery } from './map-messages';

/**
 * The filters of the portfolio list and where they live: in the address of the page, under the same
 * names as on immocore's page /objekte (?suche=…&ort=…&nutzung=…), so a visitor can share or bookmark the
 * list and the back button restores it. Other parameters of the website's page stay untouched.
 */
export type ListFilters = {
	search: string;
	/** Geoapify place ids of the picked places, in the order they were picked */
	locations: string[];
	usage: string;
	areaMin: number | null;
	areaMax: number | null;
	/** 'ja', 'nein' or '' for both, as on the page /objekte */
	commissionFree: string;
	availability: string;
	rentMax: number | null;
	offerType: string;
	sort: string;
	/** Estates shown, in whole batches */
	limit: number;
};

export type FilterDefaults = {
	sort: string;
	pageSize: number;
	maxLimit: number;
	maxLocations: number;
};

/** URL names of the filters, the same as on the page /objekte (EstateList's #[Url] attributes) */
export const URL_KEYS = {
	search: 'suche',
	locations: 'ort',
	usage: 'nutzung',
	areaMin: 'flaeche_von',
	areaMax: 'flaeche_bis',
	commissionFree: 'provisionsfrei',
	availability: 'verfuegbar',
	rentMax: 'miete_bis',
	offerType: 'angebot',
	sort: 'sortierung',
	limit: 'anzahl',
} as const;

export function createEmptyFilters(defaults: FilterDefaults): ListFilters {
	return {
		search: '',
		locations: [],
		usage: '',
		areaMin: null,
		areaMax: null,
		commissionFree: '',
		availability: '',
		rentMax: null,
		offerType: '',
		sort: defaults.sort,
		limit: defaults.pageSize,
	};
}

/**
 * Upper bounds of the search API v3 (SearchPortfolioEstatesRequest): a value above them would make immocore
 * reject the whole search, so a hand-edited or old address is cut down to them instead.
 */
export const LIMITS = {
	searchLength: 200,
	textLength: 100,
	area: 10_000_000,
	rent: 100_000,
} as const;

/** A whole number from 0 to max, or null for anything else */
export function parseAmount(value: string | null | undefined, max: number): number | null {
	if (value === null || value === undefined || value.trim() === '') return null;

	const amount = Number(value);

	return Number.isFinite(amount) && amount >= 0 ? Math.min(Math.floor(amount), max) : null;
}

/** A text of the address, cut to the length immocore accepts */
function readText(params: URLSearchParams, key: string, maxLength: number = LIMITS.textLength): string {
	return (params.get(key) ?? '').slice(0, maxLength);
}

/** The place ids of a comma-separated value, without duplicates and empty parts, at most maxLocations */
export function parseLocations(value: string | null, maxLocations: number): string[] {
	const ids = (value ?? '')
		.split(',')
		.map((id) => id.trim())
		.filter((id) => id !== '');

	return [...new Set(ids)].slice(0, maxLocations);
}

/** The limit rounded up to whole batches, within one batch and the maximum, like the page /objekte */
export function sanitizeLimit(limit: number | null, defaults: FilterDefaults): number {
	const batches = Math.ceil(Math.max(limit ?? defaults.pageSize, defaults.pageSize) / defaults.pageSize);

	return Math.min(batches * defaults.pageSize, defaults.maxLimit);
}

export function readFilters(params: URLSearchParams, defaults: FilterDefaults): ListFilters {
	return {
		search: readText(params, URL_KEYS.search, LIMITS.searchLength),
		locations: parseLocations(params.get(URL_KEYS.locations), defaults.maxLocations),
		usage: readText(params, URL_KEYS.usage),
		areaMin: parseAmount(params.get(URL_KEYS.areaMin), LIMITS.area),
		areaMax: parseAmount(params.get(URL_KEYS.areaMax), LIMITS.area),
		commissionFree: ['ja', 'nein'].includes(params.get(URL_KEYS.commissionFree) ?? '') ? (params.get(URL_KEYS.commissionFree) as string) : '',
		availability: readText(params, URL_KEYS.availability),
		rentMax: parseAmount(params.get(URL_KEYS.rentMax), LIMITS.rent),
		offerType: readText(params, URL_KEYS.offerType),
		sort: readText(params, URL_KEYS.sort) || defaults.sort,
		limit: sanitizeLimit(parseAmount(params.get(URL_KEYS.limit), defaults.maxLimit), defaults),
	};
}

/** The address with the filters, leaving out defaults like the page /objekte does; other parameters stay */
export function writeFilters(url: URL, filters: ListFilters, defaults: FilterDefaults): URL {
	const next = new URL(url.toString());
	const params = next.searchParams;

	const values: Record<string, string> = {
		[URL_KEYS.search]: filters.search,
		[URL_KEYS.locations]: filters.locations.join(','),
		[URL_KEYS.usage]: filters.usage,
		[URL_KEYS.areaMin]: filters.areaMin === null ? '' : String(filters.areaMin),
		[URL_KEYS.areaMax]: filters.areaMax === null ? '' : String(filters.areaMax),
		[URL_KEYS.commissionFree]: filters.commissionFree,
		[URL_KEYS.availability]: filters.availability,
		[URL_KEYS.rentMax]: filters.rentMax === null ? '' : String(filters.rentMax),
		[URL_KEYS.offerType]: filters.offerType,
		[URL_KEYS.sort]: filters.sort === defaults.sort ? '' : filters.sort,
		[URL_KEYS.limit]: filters.limit === defaults.pageSize ? '' : String(filters.limit),
	};

	Object.entries(values).forEach(([name, value]) => (value === '' ? params.delete(name) : params.set(name, value)));

	return next;
}

/**
 * The filters as parameters of the search API v3 and of the embedded map; empty filters are left out.
 * The rent/buy filter is only sent when the portfolio offers both, like on the page /objekte.
 */
export function toFilterQuery(filters: ListFilters, language: string): MapFilterQuery {
	const query: MapFilterQuery = { language };

	const optional: Record<string, string> = {
		search: filters.search.trim(),
		locations: filters.locations.join(','),
		usage: filters.usage,
		area_min: filters.areaMin === null ? '' : String(filters.areaMin),
		area_max: filters.areaMax === null ? '' : String(filters.areaMax),
		commission_free: filters.commissionFree === 'ja' ? '1' : filters.commissionFree === 'nein' ? '0' : '',
		availability: filters.availability,
		rent_max: filters.rentMax === null ? '' : String(filters.rentMax),
		offer_type: filters.offerType,
		sort: filters.sort,
	};

	Object.entries(optional).forEach(([key, value]) => {
		if (value !== '') query[key] = value;
	});

	return query;
}

/**
 * The places after a click on a suggested place: a picked place is removed, another one is added at the
 * end, but only up to the maximum, like EstateList::pickLocation() and removeLocation() on the page /objekte.
 */
export function togglePlace(locations: string[], placeId: string, maxLocations: number): string[] {
	if (locations.includes(placeId)) {
		return locations.filter((location) => location !== placeId);
	}

	return locations.length >= maxLocations ? locations : [...locations, placeId];
}

/**
 * The parameters of a search for the list: the filters, the number of estates and the website's link to
 * its exposé pages (null links to the portfolio's own pages).
 */
export function toSearchQuery(filters: ListFilters, language: string, estateUrl: string | null): MapFilterQuery {
	return {
		...toFilterQuery(filters, language),
		limit: String(filters.limit),
		...(estateUrl ? { estate_url: estateUrl } : {}),
	};
}

/** Filters of the "more filters" panel in use; the area range counts once, like on the page /objekte */
export function countActiveExtraFilters(filters: ListFilters): number {
	return [
		filters.areaMin !== null || filters.areaMax !== null,
		filters.rentMax !== null,
		filters.availability !== '',
		filters.commissionFree !== '',
	].filter(Boolean).length;
}

/** Whether the visitor narrowed the list with any filter */
export function hasActiveFilters(filters: ListFilters, hasOfferTypeFilter: boolean): boolean {
	return (
		filters.search.trim() !== '' ||
		filters.locations.length > 0 ||
		filters.usage !== '' ||
		(filters.offerType !== '' && hasOfferTypeFilter) ||
		countActiveExtraFilters(filters) > 0
	);
}

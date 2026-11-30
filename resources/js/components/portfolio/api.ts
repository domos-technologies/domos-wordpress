import type { MapFilterQuery } from './map-messages';

/**
 * The calls of the portfolio list to immocore: its options and the search API v3 with the place
 * suggestions. All are plain GET requests from the visitor's browser without cookies.
 */

export type Choice = { id: string; label: string };

export type PortfolioOptions = {
	language: string;
	filters: {
		usages: Choice[];
		/** Empty when the portfolio does not offer both renting and buying */
		offer_types: Choice[];
		availabilities: Choice[];
		sorts: Choice[];
		default_sort: string;
		max_locations: number;
	};
	list: { heading: string; page_size: number; auto_load_limit: number; max_limit: number };
	/** Texts of the list in its language, by key (see trans.ts) */
	texts: Record<string, unknown>;
	map_url: string;
};

export type FreeRentable = {
	id: string;
	name: string;
	area: number;
	floor: string;
	rent_per_m2: string | null;
	availability: string;
	url: string;
};

export type EstateCard = {
	id: string;
	name: string;
	city: string | null;
	image: { src: string; alt: string | null } | null;
	url: string;
	usages: Choice[];
	free_rentable_count: number;
	free_area: number | null;
	smallest_unit_area: number | null;
	is_commission_free: boolean;
	rent_per_m2_from: string | null;
	is_rent_on_request: boolean;
	is_for_sale: boolean;
	sale_area: number | null;
	purchase_price: string | null;
	features: string[];
	more_feature_count: number;
	has_map_position: boolean;
	free_rentables: FreeRentable[];
};

export type SearchResult = {
	data: EstateCard[];
	total: number;
	limit: number;
	/** The picked places with their names */
	locations: Choice[];
};

/** The API answered 429: the visitor searches faster than the rate limit allows */
export class TooManyRequestsError extends Error {}

export class PortfolioApi {
	constructor(protected baseUrl: string) {}

	async fetchOptions(language: string | null): Promise<PortfolioOptions> {
		return this.get('/api/sync/v3/portfolio', language ? { language } : {});
	}

	async search(query: MapFilterQuery, signal?: AbortSignal): Promise<SearchResult> {
		return this.get('/api/sync/v3/search', query, signal);
	}

	async searchPlaces(search: string, language: string, signal?: AbortSignal): Promise<Choice[]> {
		const response = await this.get<{ data: Choice[] }>('/api/sync/v3/search/places', { search, language }, signal);

		return response.data;
	}

	protected async get<T>(path: string, query: MapFilterQuery, signal?: AbortSignal): Promise<T> {
		const response = await fetch(`${this.baseUrl}${path}?${new URLSearchParams(query)}`, {
			headers: { Accept: 'application/json' },
			credentials: 'omit',
			signal,
		});

		if (response.status === 429) {
			throw new TooManyRequestsError(`${path} answered 429`);
		}

		if (!response.ok) {
			throw new Error(`${path} answered ${response.status}`);
		}

		return (await response.json()) as T;
	}
}

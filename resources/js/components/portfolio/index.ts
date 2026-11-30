import type AlpineCore from 'alpinejs';
import { PortfolioApi, TooManyRequestsError } from './api';
import type { Choice, EstateCard, PortfolioOptions, SearchResult } from './api';
import {
	countActiveExtraFilters,
	createEmptyFilters,
	hasActiveFilters,
	LIMITS,
	parseAmount,
	readFilters,
	toFilterQuery,
	toSearchQuery,
	togglePlace,
	writeFilters,
} from './filters';
import type { FilterDefaults, ListFilters } from './filters';
import { formatArea } from './format';
import { parseMapMessage } from './map-messages';
import type { ParentToMapMessage } from './map-messages';
import { readMountConfig } from './mount-config';
import type { MountConfig } from './mount-config';
import { createTranslator } from './trans';
import type { Replacements, Translator } from './trans';

/** Waiting time after the last keystroke before the search text filters the list and places are suggested */
const SEARCH_DEBOUNCE_MS = 300;

/** Waiting time after the last keystroke in a number field of the extra filters */
const AMOUNT_DEBOUNCE_MS = 500;

/** Fewest characters before places are suggested, like immocore's QueryPortfolioLocationSuggestions */
export const MIN_PLACE_SEARCH_LENGTH = 3;

/** How long the notice about too many requests stays */
const NOTICE_MS = 6000;

/** From the lg breakpoint (1024 px) list and map stand side by side; below, the switch shows one of them */
const MAP_BESIDE_LIST_MIN_WIDTH = 1024;

/** Below the sm breakpoint (640 px) the extra filters are a full-screen panel and the map popup a sheet */
const NARROW_SCREEN_MAX_WIDTH = 640;

/** Distance in px before the end of the list at which the next batch loads on its own */
const AUTO_LOAD_MARGIN = '400px';

/** Stand-ins until the options arrived; the list only shows after them */
const INITIAL_DEFAULTS: FilterDefaults = { sort: 'name', pageSize: 24, maxLimit: 960, maxLocations: 10 };

/**
 * The portfolio list of the shortcode [domos-portfolio]: the list of immocore's page /objekte on the
 * website (resources/views/frontend/adler/shortcodes/portfolio.blade.php).
 *
 * It loads the filter choices and texts from immocore, then the estates of the filters from the search
 * API v3. The filters live in the address of the page, so links and the back button restore the list.
 * The map is immocore's map in an iframe; list and map only talk through the messages of map-messages.ts.
 * Without its options (immocore unreachable) the list shows nothing, so the website never shows a broken list.
 */
export function createPortfolioList() {
	let api: PortfolioApi | null = null;
	let translator: Translator | null = null;
	let searchRequest: AbortController | null = null;
	let placeRequest: AbortController | null = null;
	let searchTimer: number | undefined;
	let placeTimer: number | undefined;
	let noticeTimer: number | undefined;
	let autoLoadObserver: IntersectionObserver | null = null;
	let pendingChanges: Partial<ListFilters> = {};
	/** The filters the map shows: the first ones from its address, later the last ones sent */
	let shownMapQuery = '';

	return {
		config: null as MountConfig | null,
		options: null as PortfolioOptions | null,
		defaults: INITIAL_DEFAULTS,
		filters: createEmptyFilters(INITIAL_DEFAULTS),
		/** The search text while typing, before it reaches the filters */
		searchText: '',
		/** The text the place suggestions are for; it stays when a picked place clears the search field */
		placeText: '',
		places: [] as Choice[],
		isLoadingPlaces: false,
		isPlaceListOpen: false,
		activePlace: -1,
		result: null as SearchResult | null,
		isLoading: true,
		/** immocore did not answer with the options: the list cannot show anything and leaves its space */
		hasFailed: false,
		/** The last search failed: a notice instead of the spinner, the older results stay */
		hasSearchFailed: false,
		isPickingPlace: false,
		isExtraFiltersOpen: false,
		hasNotice: false,
		mobileView: 'list' as 'list' | 'map',
		isPopupOpen: false,
		isMapReady: false,
		mapSrc: '',
		toolbarHeight: 0,
		isNarrow: false,
		/** SVG of the usage icons by usage id, from the plugin's Blade icons; "default" for usages it does not know */
		usageIcons: {} as Record<string, string>,
		/** Longest search text immocore accepts, for the search field */
		maxSearchLength: LIMITS.searchLength,

		async init(): Promise<void> {
			const root = this.$root as HTMLElement;
			const config = readMountConfig(root);

			if (!config) {
				console.error('immocore portfolio: data-immocore-url must be the http(s) address of immocore', root);

				return;
			}

			this.config = config;
			this.usageIcons = readUsageIcons(this.$refs.usageIcons as HTMLElement | undefined);
			api = new PortfolioApi(config.immocoreUrl);

			try {
				this.setUp(await api.fetchOptions(config.language));
			} catch (error) {
				this.hasFailed = true;
				console.error('immocore portfolio: options failed', error);
			}
		},

		/** Shows the list with its options and starts the first search and the map */
		setUp(options: PortfolioOptions): void {
			const config = this.config as MountConfig;

			translator = createTranslator(options.texts, options.language);
			this.defaults = {
				sort: options.filters.default_sort,
				pageSize: options.list.page_size,
				maxLimit: options.list.max_limit,
				maxLocations: options.filters.max_locations,
			};
			this.filters = readFilters(new URLSearchParams(window.location.search), this.defaults);
			this.searchText = this.filters.search;
			this.placeText = this.filters.search;
			this.isNarrow = window.innerWidth < NARROW_SCREEN_MAX_WIDTH;

			// The first filters go into the address, so the map opens with the right markers; later ones as messages
			const mapQuery = toFilterQuery(this.filters, options.language);
			shownMapQuery = JSON.stringify(mapQuery);
			this.mapSrc = `${options.map_url}?${new URLSearchParams({
				...mapQuery,
				parent_origin: window.location.origin,
				...(config.estateUrl ? { estate_url: config.estateUrl } : {}),
				...(config.mapColor ? { color: config.mapColor } : {}),
			})}`;
			this.options = options;

			window.addEventListener('message', (event) => this.receiveMapMessage(event));
			window.addEventListener('resize', () => this.updateLayout());
			document.addEventListener('pointerdown', (event) => this.closeOnOutsideClick(event));
			document.addEventListener('keydown', (event) => event.key === 'Escape' && this.closeExtraFilters());

			this.$nextTick(() => this.observeToolbar());
			this.search();
		},

		t(path: string, replacements?: Replacements): string {
			return translator?.t(path, replacements) ?? '';
		},

		tc(path: string, count: number, replacements?: Replacements): string {
			return translator?.tc(path, count, replacements) ?? '';
		},

		formatArea,

		getUsageIcon(usageId: string): string {
			return this.usageIcons[usageId] ?? this.usageIcons.default ?? '';
		},

		get hasOfferTypeFilter(): boolean {
			return (this.options?.filters.offer_types.length ?? 0) > 0;
		},

		get total(): number {
			return this.result?.total ?? 0;
		},

		get cards(): EstateCard[] {
			return this.result?.data ?? [];
		},

		get hasMore(): boolean {
			return this.cards.length < this.total;
		},

		get activeExtraFilterCount(): number {
			return countActiveExtraFilters(this.filters);
		},

		get hasActiveFilters(): boolean {
			return hasActiveFilters(this.filters, this.hasOfferTypeFilter);
		},

		get isSearchingPlaces(): boolean {
			return this.placeText.trim().length >= MIN_PLACE_SEARCH_LENGTH;
		},

		get pickedPlaceCount(): number {
			return this.result?.locations.length ?? 0;
		},

		get hasSeveralPickedPlaces(): boolean {
			return this.pickedPlaceCount > 1;
		},

		/** Apply filter changes, after a pause in typing when asked; a new filter starts again with the first batch */
		change(changes: Partial<ListFilters>, debounceMs = 0): void {
			pendingChanges = { ...pendingChanges, ...changes };
			window.clearTimeout(searchTimer);

			const apply = () => {
				const pending = pendingChanges;

				pendingChanges = {};
				this.filters = { ...this.filters, ...pending, limit: this.defaults.pageSize };
				this.search();
			};

			if (debounceMs > 0) {
				searchTimer = window.setTimeout(apply, debounceMs);
			} else {
				apply();
			}
		},

		changeAmount(key: 'areaMin' | 'areaMax' | 'rentMax', value: string): void {
			this.change({ [key]: parseAmount(value, key === 'rentMax' ? LIMITS.rent : LIMITS.area) }, AMOUNT_DEBOUNCE_MS);
		},

		resetExtraFilters(): void {
			this.change({ areaMin: null, areaMax: null, rentMax: null, availability: '', commissionFree: '' });
		},

		loadMore(): void {
			this.filters = { ...this.filters, limit: Math.min(this.filters.limit + this.defaults.pageSize, this.defaults.maxLimit) };
			this.search();
		},

		/** Loads the estates of the filters; an older answer that arrives later is dropped */
		async search(): Promise<void> {
			if (!api || !this.options) {
				return;
			}

			searchRequest?.abort();

			const request = new AbortController();
			const config = this.config as MountConfig;

			searchRequest = request;
			this.isLoading = true;
			this.writeAddress();
			this.sendFiltersToMap();

			try {
				const found = await api.search(toSearchQuery(this.filters, this.options.language, config.estateUrl), request.signal);

				if (request.signal.aborted) {
					return;
				}

				this.result = found;
				this.hasSearchFailed = false;
				this.$nextTick(() => this.observeEndOfList());
			} catch (error) {
				if (request.signal.aborted) {
					return;
				}

				if (error instanceof TooManyRequestsError) {
					this.showNotice();
				} else {
					this.hasSearchFailed = true;
					console.error('immocore portfolio: search failed', error);
				}
			}

			this.isLoading = false;
			this.isPickingPlace = false;
		},

		/** The filters in the address, so the back button and shared links restore the list */
		writeAddress(): void {
			const url = writeFilters(new URL(window.location.href), this.filters, this.defaults);

			if (url.toString() !== window.location.href) {
				window.history.replaceState(window.history.state, '', url);
			}
		},

		/** Loads the next batch shortly before the visitor reaches the end of the list, up to the auto-load limit */
		observeEndOfList(): void {
			autoLoadObserver?.disconnect();

			const marker = this.$refs.endOfList as HTMLElement | undefined;
			const shouldAutoLoad = this.filters.limit < (this.options?.list.auto_load_limit ?? 0);

			if (!marker || !this.hasMore || !shouldAutoLoad) {
				return;
			}

			autoLoadObserver = new IntersectionObserver(
				(entries) => {
					if (entries.some((entry) => entry.isIntersecting) && !this.isLoading) {
						autoLoadObserver?.disconnect();
						this.loadMore();
					}
				},
				{ rootMargin: AUTO_LOAD_MARGIN },
			);
			autoLoadObserver.observe(marker);
		},

		showNotice(): void {
			this.hasNotice = true;
			window.clearTimeout(noticeTimer);
			noticeTimer = window.setTimeout(() => (this.hasNotice = false), NOTICE_MS);
		},

		/* Search field and place suggestions */

		typeSearch(text: string): void {
			this.searchText = text;
			this.placeText = text;
			this.change({ search: text }, SEARCH_DEBOUNCE_MS);
			this.searchPlaces();
		},

		/** Places for the typed text; the old suggestions stay until the new ones arrive */
		searchPlaces(): void {
			window.clearTimeout(placeTimer);
			placeRequest?.abort();

			if (!this.isSearchingPlaces || !api || !this.options) {
				this.places = [];
				this.isLoadingPlaces = false;
				this.isPlaceListOpen = false;

				return;
			}

			const request = new AbortController();
			const text = this.placeText.trim();
			const language = this.options.language;

			placeRequest = request;
			this.isLoadingPlaces = true;
			this.openPlaceList();

			placeTimer = window.setTimeout(async () => {
				try {
					const found = await (api as PortfolioApi).searchPlaces(text, language, request.signal);

					this.places = found;
					this.activePlace = -1;
				} catch (error) {
					if (request.signal.aborted) {
						return;
					}

					if (error instanceof TooManyRequestsError) {
						this.showNotice();
					} else {
						console.error('immocore portfolio: place search failed', error);
					}

					this.places = [];
				}

				this.isLoadingPlaces = false;
				this.openPlaceList();
			}, SEARCH_DEBOUNCE_MS);
		},

		/** Opens the suggestions while the search field has the focus and there is something to show */
		openPlaceList(): void {
			this.isPlaceListOpen = this.isSearchingPlaces && (this.places.length > 0 || this.isLoadingPlaces) && this.isFocusInside(this.$refs.placeSearch as HTMLElement);
		},

		closePlaceList(): void {
			this.isPlaceListOpen = false;
			this.activePlace = -1;

			// After a picked place the suggestions belong to a text the field no longer shows
			if (this.searchText === '' && this.placeText !== '') {
				this.placeText = '';
				this.places = [];
			}
		},

		movePlace(step: number): void {
			if (this.places.length === 0) {
				return;
			}

			this.isPlaceListOpen = true;
			this.activePlace = Math.min(Math.max(this.activePlace + step, 0), this.places.length - 1);
			this.$nextTick(() => {
				const list = this.$refs.placeList as HTMLElement | undefined;

				(list?.querySelectorAll('[role=option]')[this.activePlace] as HTMLElement | undefined)?.scrollIntoView({ block: 'nearest' });
			});
		},

		pickActivePlace(): boolean {
			const place = this.places[this.activePlace];

			if (!this.isPlaceListOpen || !place) {
				return false;
			}

			this.pickPlace(place);

			return true;
		},

		/**
		 * Add or remove a suggested place. The typed text was only used to find it, so the search field is
		 * cleared, but the suggestions stay open for the next place of the same search (like the page /objekte).
		 */
		pickPlace(place: Choice): void {
			this.searchText = '';
			this.isPickingPlace = true;
			this.change({ locations: togglePlace(this.filters.locations, place.id, this.defaults.maxLocations), search: '' });
		},

		isPicked(placeId: string): boolean {
			return this.filters.locations.includes(placeId);
		},

		removePlace(placeId: string): void {
			this.change({ locations: this.filters.locations.filter((location) => location !== placeId) });
		},

		/* Extra filters */

		toggleExtraFilters(): void {
			if (this.isExtraFiltersOpen) {
				this.closeExtraFilters();

				return;
			}

			this.isExtraFiltersOpen = true;

			// The full-screen panel on phones: the page behind it does not scroll
			if (window.innerWidth < NARROW_SCREEN_MAX_WIDTH) {
				document.documentElement.style.overflow = 'hidden';
			}
		},

		closeExtraFilters(): void {
			if (!this.isExtraFiltersOpen) {
				return;
			}

			this.isExtraFiltersOpen = false;
			document.documentElement.style.removeProperty('overflow');
		},

		/**
		 * Closes the suggestions and the extra filters on a click outside of them. Alpine's .outside does not
		 * work here: from the document every click inside the shadow root seems to come from its host.
		 */
		closeOnOutsideClick(event: Event): void {
			const path = event.composedPath();

			if (this.isPlaceListOpen && !path.includes(this.$refs.placeSearch as EventTarget)) {
				this.closePlaceList();
			}

			if (this.isExtraFiltersOpen && !path.includes(this.$refs.extraFilters as EventTarget)) {
				this.closeExtraFilters();
			}
		},

		/** Whether the focus is inside the element; the shadow root keeps its own active element */
		isFocusInside(element: HTMLElement | undefined): boolean {
			const root = element?.getRootNode() as ShadowRoot | Document | undefined;

			return !!element && !!root?.activeElement && element.contains(root.activeElement);
		},

		/* Map */

		/** The toolbar height places the sticky map right below it */
		observeToolbar(): void {
			const toolbar = this.$refs.toolbar as HTMLElement | undefined;

			if (!toolbar) {
				return;
			}

			new ResizeObserver(() => (this.toolbarHeight = toolbar.offsetHeight)).observe(toolbar);
		},

		get mapStyle(): string {
			const offset = this.toolbarHeight > 0 ? `${this.toolbarHeight}px` : null;
			const height = this.mobileView === 'map' ? `calc(100svh - ${offset ?? '8rem'})` : `calc(100vh - ${offset ?? '4.5rem'})`;

			return `${offset ? `top: ${offset}; ` : ''}height: ${height};`;
		},

		get mapOrigin(): string | null {
			return this.options ? new URL(this.options.map_url).origin : null;
		},

		postToMap(message: ParentToMapMessage): void {
			const frame = this.$refs.map as HTMLIFrameElement | undefined;

			if (this.isMapReady && this.mapOrigin) {
				frame?.contentWindow?.postMessage(message, this.mapOrigin);
			}
		},

		/** The filters as a message, also when they return to earlier ones: the map still shows the last ones it got */
		sendFiltersToMap(): void {
			if (!this.options || !this.isMapReady) {
				return;
			}

			const query = toFilterQuery(this.filters, this.options.language);
			const key = JSON.stringify(query);

			if (key !== shownMapQuery) {
				shownMapQuery = key;
				this.postToMap({ type: 'immocore:portfolio-map:filters', query });
			}
		},

		/** Only messages from the map's own window and origin count */
		receiveMapMessage(event: MessageEvent): void {
			const frame = this.$refs.map as HTMLIFrameElement | undefined;

			if (!frame || event.source !== frame.contentWindow || event.origin !== this.mapOrigin) {
				return;
			}

			const message = parseMapMessage(event.data);

			switch (message?.type) {
				case 'immocore:portfolio-map:ready':
					this.isMapReady = true;
					this.postToMap({ type: 'immocore:portfolio-map:layout', narrow: this.isNarrow });
					this.sendFiltersToMap();
					break;
				case 'immocore:portfolio-map:marker-click':
					this.bringMapIntoView();
					break;
				case 'immocore:portfolio-map:popup-opened':
					this.isPopupOpen = true;
					break;
				case 'immocore:portfolio-map:popup-closed':
					this.isPopupOpen = false;
					break;
			}
		},

		updateLayout(): void {
			const isNarrow = window.innerWidth < NARROW_SCREEN_MAX_WIDTH;

			if (isNarrow !== this.isNarrow) {
				this.isNarrow = isNarrow;
				this.postToMap({ type: 'immocore:portfolio-map:layout', narrow: isNarrow });
			}
		},

		/** On large screens a selected estate brings the whole map into view, so the page edge never cuts off the popup */
		bringMapIntoView(): void {
			const aside = this.$refs.mapPanel as HTMLElement | undefined;

			if (window.innerWidth < MAP_BESIDE_LIST_MIN_WIDTH || !aside) {
				return;
			}

			const distance = aside.getBoundingClientRect().top - this.toolbarHeight;

			if (distance > 1) {
				window.scrollBy({ top: distance, behavior: 'smooth' });
			}
		},

		/** "Show on map" on a tile: phones switch to the map, then the map shows the estate like a click on its marker */
		showOnMap(id: string): void {
			if (window.innerWidth < MAP_BESIDE_LIST_MIN_WIDTH) {
				this.mobileView = 'map';
				this.scrollToTop();
			}

			this.bringMapIntoView();
			this.postToMap({ type: 'immocore:portfolio-map:show-estate', id });
		},

		toggleMobileView(): void {
			this.mobileView = this.mobileView === 'list' ? 'map' : 'list';
			this.scrollToTop();
		},

		scrollToTop(): void {
			const root = this.$root as HTMLElement;

			window.scrollTo({ top: root.getBoundingClientRect().top + window.scrollY });
		},
	};
}

/** The usage icons the shortcode prints as JSON; nothing when they are missing or broken */
export function readUsageIcons(element: HTMLElement | undefined): Record<string, string> {
	try {
		const icons = JSON.parse(element?.textContent ?? '{}');

		return typeof icons === 'object' && icons !== null && !Array.isArray(icons) ? icons : {};
	} catch {
		return {};
	}
}

/**
 * The free areas of one tile over photo and facts. They scroll inside the tile, and as long as more areas
 * wait further down, a hint at the bottom says so.
 */
export function createFreeAreas() {
	/** Pixels the browser may leave unscrolled by rounding; less is the end of the list */
	const ROUNDING_TOLERANCE = 4;

	return {
		isOpen: false,
		hasMoreBelow: false,

		toggle(): void {
			this.isOpen = !this.isOpen;

			if (this.isOpen) {
				requestAnimationFrame(() => this.measure());
			}
		},

		measure(): void {
			const list = this.$refs.areaList as HTMLElement | undefined;

			if (list) {
				this.hasMoreBelow = list.scrollHeight - list.scrollTop - list.clientHeight > ROUNDING_TOLERANCE;
			}
		},

		scrollDown(): void {
			const list = this.$refs.areaList as HTMLElement | undefined;

			list?.scrollBy({ top: list.clientHeight * 0.7, behavior: 'smooth' });
		},
	};
}

export function plugin(Alpine: Pick<typeof AlpineCore, 'data'>): void {
	Alpine.data('domosPortfolio', createPortfolioList);
	Alpine.data('domosPortfolioFreeAreas', createFreeAreas);
}


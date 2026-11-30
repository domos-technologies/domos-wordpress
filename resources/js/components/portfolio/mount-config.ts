/**
 * What the shortcode tells the list on its element (resources/views/frontend/adler/shortcodes/portfolio.blade.php):
 *
 * <div
 *     x-data="domosPortfolio"
 *     data-immocore-url="https://kunde.immocore.com"
 *     data-estate-url="https://example.com/objekte/{slug}/"
 *     data-language="de"
 *     data-map-color="#2e7d32"
 * ></div>
 */
export type MountConfig = {
	/** Address of the tenant's immocore, without a trailing slash */
	immocoreUrl: string;
	/** Exposé pages of the website with the placeholder {slug}; null links to the portfolio's own pages */
	estateUrl: string | null;
	/** Language of the website (two letters); null uses the portfolio language */
	language: string | null;
	/** Color of immocore's map: "secondary" or a hex color like "#2e7d32"; null keeps the map's own color */
	mapColor: string | null;
};

const LANGUAGE = /^[a-z]{2}$/;

/** The values immocore's map accepts as its color (ShowPortfolioMapRequest::COLOR_PATTERN) */
const MAP_COLOR = /^(secondary|#[0-9a-f]{6})$/i;

/** The http(s) URL without query, hash and trailing slash, or null for anything else */
function parseBaseUrl(value: string | undefined): string | null {
	try {
		const url = new URL(value ?? '');

		if (url.protocol !== 'https:' && url.protocol !== 'http:') {
			return null;
		}

		return `${url.origin}${url.pathname}`.replace(/\/+$/, '');
	} catch {
		return null;
	}
}

/** The configuration of an element, or null when it has no valid immocore address */
export function readMountConfig(element: HTMLElement): MountConfig | null {
	const immocoreUrl = parseBaseUrl(element.dataset.immocoreUrl);

	if (immocoreUrl === null) {
		return null;
	}

	const estateUrl = element.dataset.estateUrl ?? '';
	const language = element.dataset.language ?? '';
	const mapColor = element.dataset.mapColor ?? '';

	return {
		immocoreUrl,
		estateUrl: /^https?:\/\//.test(estateUrl) && estateUrl.includes('{slug}') ? estateUrl : null,
		language: LANGUAGE.test(language) ? language : null,
		mapColor: MAP_COLOR.test(mapColor) ? mapColor.toLowerCase() : null,
	};
}

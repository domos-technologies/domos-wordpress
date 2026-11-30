/**
 * The messages between the portfolio list of the shortcode [domos-portfolio] and its map, which immocore
 * embeds as an iframe (api/embeds/v1/portfolio-map). Both sides only accept these messages, only from the
 * window they expect and only from the expected origin; immocore checks the messages it receives itself.
 */

/** The filters of the list as query parameters of the search API v3, e.g. { usage: 'office', area_min: '200' } */
export type MapFilterQuery = Record<string, string>;

/** List → map */
export type ParentToMapMessage =
	/** The list's filters changed: the map loads the matching markers and the place outline */
	| { type: 'immocore:portfolio-map:filters'; query: MapFilterQuery }
	/** "Show on map" on a tile: the map flies to the estate and opens its popup, like a click on its marker */
	| { type: 'immocore:portfolio-map:show-estate'; id: string }
	/**
	 * Whether the website is a phone (narrower than 640 px). The map only sees its own width, which on large
	 * screens is two fifths of the page: without this it would show the phone popup at the bottom.
	 */
	| { type: 'immocore:portfolio-map:layout'; narrow: boolean };

/** Map → list */
export type MapToParentMessage =
	/** The map is ready for messages */
	| { type: 'immocore:portfolio-map:ready' }
	/** A marker was clicked; the list brings the map into view */
	| { type: 'immocore:portfolio-map:marker-click'; id: string }
	/** The popup of an estate opened; on phones the list hides its list/map switch meanwhile */
	| { type: 'immocore:portfolio-map:popup-opened'; id: string }
	| { type: 'immocore:portfolio-map:popup-closed' };

/** Longest estate id the list accepts from the map (a UUID has 36 characters) */
const MAX_ID_LENGTH = 64;

/** A message of the map, or null for anything that is not one of the messages above */
export function parseMapMessage(data: unknown): MapToParentMessage | null {
	if (typeof data !== 'object' || data === null) {
		return null;
	}

	const message = data as Record<string, unknown>;

	switch (message.type) {
		case 'immocore:portfolio-map:ready':
		case 'immocore:portfolio-map:popup-closed':
			return { type: message.type };
		case 'immocore:portfolio-map:marker-click':
		case 'immocore:portfolio-map:popup-opened':
			return typeof message.id === 'string' && message.id.length <= MAX_ID_LENGTH ? { type: message.type, id: message.id } : null;
		default:
			return null;
	}
}

import type AlpineCore from 'alpinejs';

/** The x-data of immocore's "Merken" button, e.g. starButton(JSON.parse('{…}')) */
const STAR_BUTTON_DATA = /^\s*starButton\s*\(/;

/** Attributes Alpine would evaluate: directives (x-…) and their short forms (@… and :…) */
const ALPINE_ATTRIBUTE = /^(x-|@|:)/;

/** Is this the "Merken" button of immocore's exposé HTML? */
export function isStarButton(element: Element): boolean {
	return STAR_BUTTON_DATA.test(element.getAttribute('x-data') ?? '');
}

/**
 * Hides a "Merken" button and takes its Alpine attributes away, before Alpine evaluates any of them.
 *
 * @param skip Tells Alpine not to walk into the button's icons, whose x-show would ask for "starred".
 */
export function disableStarButton(element: HTMLElement, skip: () => void): void {
	for (const name of element.getAttributeNames()) {
		if (ALPINE_ATTRIBUTE.test(name)) {
			element.removeAttribute(name);
		}
	}

	element.style.display = 'none';
	skip();
}

/**
 * The exposé HTML from immocore has a "Merken" button for each rentable (x-data="starButton(…)"), which adds it to
 * immocore's own watch list. A website has no watch list, so the button is hidden here and Alpine never evaluates
 * it: its data would fail anyway, because WordPress removes the backslashes of the JSON in it when it stores
 * the exposé (""" becomes "u0022").
 */
export function plugin(Alpine: Partial<Pick<typeof AlpineCore, 'interceptInit'>>): void {
	// An older Alpine 3 of a theme may not have it; the button then fails as before, but the other plugins still start
	if (typeof Alpine.interceptInit !== 'function') {
		return;
	}

	Alpine.interceptInit((element: HTMLElement, skip: () => void) => {
		if (isStarButton(element)) {
			disableStarButton(element, skip);
		}
	});
}

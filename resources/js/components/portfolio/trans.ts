/**
 * Texts of the portfolio list in the language of the customer website, chosen the way Laravel's
 * trans_choice() chooses them on the page /objekte (Illuminate\Translation\MessageSelector), so both
 * lists say the same: "1 Objekt gefunden", "13 Objekte gefunden".
 */

export type Replacements = Record<string, string | number>;

/** Languages without plural forms, as in Laravel */
const NO_PLURAL = ['az', 'bo', 'dz', 'id', 'ja', 'jv', 'ka', 'km', 'kn', 'ko', 'ms', 'th', 'tr', 'vi', 'zh'];

/** Languages with one form for 1 and one for all other counts */
const ONE_OTHER = [
	'af', 'bn', 'bg', 'ca', 'da', 'de', 'el', 'en', 'eo', 'es', 'et', 'eu', 'fa', 'fi', 'fo', 'fur', 'fy',
	'gl', 'gu', 'ha', 'he', 'hu', 'is', 'it', 'ku', 'lb', 'ml', 'mn', 'mr', 'nah', 'nb', 'ne', 'nl', 'nn',
	'no', 'oc', 'om', 'or', 'pa', 'pap', 'ps', 'pt', 'so', 'sq', 'sv', 'sw', 'ta', 'te', 'tk', 'ur', 'zu',
];

/** Languages that use the singular for 0 and 1 */
const ZERO_ONE_OTHER = ['am', 'bh', 'fil', 'fr', 'gun', 'hi', 'hy', 'ln', 'mg', 'nso', 'pt_BR', 'ti', 'wa'];

/** Slavic languages with forms for 1, 2–4 and 5+ */
const SLAVIC = ['be', 'bs', 'hr', 'ru', 'sh', 'sr', 'uk'];

/** Index of the plural form for a count, the same as Laravel's MessageSelector::getPluralIndex() */
export function getPluralIndex(locale: string, count: number): number {
	const language = locale.length > 3 && locale !== 'pt_BR' ? locale.slice(0, locale.lastIndexOf('_')) : locale;

	if (NO_PLURAL.includes(language)) return 0;
	if (ONE_OTHER.includes(language)) return count === 1 ? 0 : 1;
	if (ZERO_ONE_OTHER.includes(language)) return count === 0 || count === 1 ? 0 : 1;

	if (SLAVIC.includes(language)) {
		if (count % 10 === 1 && count % 100 !== 11) return 0;

		return count % 10 >= 2 && count % 10 <= 4 && (count % 100 < 10 || count % 100 >= 20) ? 1 : 2;
	}

	if (language === 'ar') {
		if (count === 0) return 0;
		if (count === 1) return 1;
		if (count === 2) return 2;
		if (count % 100 >= 3 && count % 100 <= 10) return 3;

		return count % 100 >= 11 && count % 100 <= 99 ? 4 : 5;
	}

	// Laravel's default for every other locale (also the app's own codes "ua" and "cn")
	return 0;
}

const CONDITION = /^[{[]([^[\]{}]*)[}\]]([\s\S]*)/;

/** The part whose explicit condition ({0}, [2,*]) matches the count, or null when none has one that matches */
function extractFromConditions(parts: string[], count: number): string | null {
	for (const part of parts) {
		const match = part.match(CONDITION);

		if (!match) continue;

		const [, condition, value] = match;

		if (condition.includes(',')) {
			const [from, to] = condition.split(',', 2);

			if (to === '*' && count >= Number(from)) return value;
			if (from === '*' && count <= Number(to)) return value;
			if (count >= Number(from) && count <= Number(to)) return value;
		} else if (Number(condition) === count) {
			return value;
		}
	}

	return null;
}

/** The form of a "singular|plural" text for a count, like trans_choice() */
export function chooseForm(line: string, count: number, locale: string): string {
	const parts = line.split('|');
	const explicit = extractFromConditions(parts, count);

	if (explicit !== null) return explicit.trim();

	const forms = parts.map((part) => part.replace(/^[{[]([^[\]{}]*)[}\]]/, '').trim());
	const index = getPluralIndex(locale, count);

	return forms.length === 1 || forms[index] === undefined ? forms[0] : forms[index];
}

/** Replaces :name, :Name and :NAME like Laravel, longest names first */
export function replacePlaceholders(line: string, replacements: Replacements = {}): string {
	return Object.entries(replacements)
		.sort(([a], [b]) => b.length - a.length)
		.reduce((text, [key, value]) => {
			const replacement = String(value);

			return text
				.replaceAll(`:${key}`, replacement)
				.replaceAll(`:${key.charAt(0).toUpperCase()}${key.slice(1)}`, replacement.charAt(0).toUpperCase() + replacement.slice(1))
				.replaceAll(`:${key.toUpperCase()}`, replacement.toUpperCase());
		}, line);
}

/** The text at a dot path of the texts, or the path itself when it is missing (like __() does) */
export function lookUp(texts: Record<string, unknown>, path: string): string {
	const value = path.split('.').reduce<unknown>((node, key) => (node && typeof node === 'object' ? (node as Record<string, unknown>)[key] : undefined), texts);

	return typeof value === 'string' ? value : path;
}

export type Translator = {
	t: (path: string, replacements?: Replacements) => string;
	tc: (path: string, count: number, replacements?: Replacements) => string;
};

export function createTranslator(texts: Record<string, unknown>, locale: string): Translator {
	return {
		t: (path, replacements) => replacePlaceholders(lookUp(texts, path), replacements),
		tc: (path, count, replacements) => replacePlaceholders(chooseForm(lookUp(texts, path), count, locale), { count, ...replacements }),
	};
}

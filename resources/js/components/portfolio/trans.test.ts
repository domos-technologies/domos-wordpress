import { describe, expect, it } from 'bun:test';
import { chooseForm, createTranslator, getPluralIndex, lookUp, replacePlaceholders } from './trans';

describe('chooseForm', () => {
	it('picks the singular for one and the plural for other counts in German and English', () => {
		const line = ':count Objekt gefunden|:count Objekte gefunden';

		expect(chooseForm(line, 1, 'de')).toBe(':count Objekt gefunden');
		expect(chooseForm(line, 0, 'de')).toBe(':count Objekte gefunden');
		expect(chooseForm(line, 13, 'en')).toBe(':count Objekte gefunden');
	});

	it('uses the singular for zero in French, like Laravel', () => {
		expect(chooseForm('objet|objets', 0, 'fr')).toBe('objet');
		expect(chooseForm('objet|objets', 2, 'fr')).toBe('objets');
	});

	it('prefers explicit conditions and ranges', () => {
		const line = '{0} Nichts|{1} Eins|[2,*] Viele';

		expect(chooseForm(line, 0, 'de')).toBe('Nichts');
		expect(chooseForm(line, 1, 'de')).toBe('Eins');
		expect(chooseForm(line, 99, 'de')).toBe('Viele');
	});

	it('keeps a text without plural forms', () => {
		expect(chooseForm('Karte', 5, 'de')).toBe('Karte');
	});

	it('falls back to the first form when a language has fewer forms than its index', () => {
		expect(chooseForm('a|b', 5, 'ar')).toBe('a');
	});
});

describe('getPluralIndex', () => {
	it('follows the Slavic rules for Ukrainian', () => {
		expect(getPluralIndex('uk', 1)).toBe(0);
		expect(getPluralIndex('uk', 3)).toBe(1);
		expect(getPluralIndex('uk', 11)).toBe(2);
		expect(getPluralIndex('uk', 22)).toBe(1);
	});

	it('has no plural for Turkish, Japanese and Chinese', () => {
		expect(getPluralIndex('tr', 5)).toBe(0);
		expect(getPluralIndex('ja', 5)).toBe(0);
		expect(getPluralIndex('zh', 5)).toBe(0);
	});

	it('uses the first form for the app codes "ua" and "cn", as Laravel does for unknown locales', () => {
		expect(getPluralIndex('ua', 5)).toBe(0);
		expect(getPluralIndex('cn', 5)).toBe(0);
	});

	it('reduces a regional locale to its language', () => {
		expect(getPluralIndex('de_AT', 2)).toBe(1);
	});
});

describe('replacePlaceholders', () => {
	it('replaces placeholders in their written case, longest name first', () => {
		expect(replacePlaceholders(':shown von :total, :Name/:NAME', { shown: 24, total: 40, name: 'büro' })).toBe('24 von 40, Büro/BÜRO');
	});
});

describe('createTranslator', () => {
	const translator = createTranslator(
		{ 'result-count': ':count Objekt gefunden|:count Objekte gefunden', tile: { 'rent-from': 'ab :price' } },
		'de',
	);

	it('translates nested keys with replacements', () => {
		expect(translator.t('tile.rent-from', { price: '12,50 €/m²' })).toBe('ab 12,50 €/m²');
	});

	it('chooses the form and puts in the count', () => {
		expect(translator.tc('result-count', 1)).toBe('1 Objekt gefunden');
		expect(translator.tc('result-count', 13)).toBe('13 Objekte gefunden');
	});

	it('shows the key of a missing text, like __()', () => {
		expect(lookUp({}, 'tile.unknown')).toBe('tile.unknown');
	});
});

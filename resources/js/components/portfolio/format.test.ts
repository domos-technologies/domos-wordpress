import { describe, expect, it } from 'bun:test';
import { formatArea } from './format';

describe('formatArea', () => {
	it('rounds to whole square meters with German grouping, like immocore on the page /objekte', () => {
		expect(formatArea(1234.5)).toBe('1.235 m²');
		expect(formatArea(400)).toBe('400 m²');
		expect(formatArea(1250000.2)).toBe('1.250.000 m²');
	});
});

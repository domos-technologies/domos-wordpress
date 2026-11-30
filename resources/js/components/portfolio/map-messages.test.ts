import { describe, expect, it } from 'bun:test';
import { parseMapMessage } from './map-messages';

describe('messages from the map', () => {
	it('accepts the known messages of the map', () => {
		expect(parseMapMessage({ type: 'immocore:portfolio-map:ready' })).toEqual({ type: 'immocore:portfolio-map:ready' });
		expect(parseMapMessage({ type: 'immocore:portfolio-map:popup-opened', id: 'a' })).toEqual({ type: 'immocore:portfolio-map:popup-opened', id: 'a' });
		expect(parseMapMessage({ type: 'immocore:portfolio-map:marker-click', id: 'b', extra: 'x' })).toEqual({ type: 'immocore:portfolio-map:marker-click', id: 'b' });
	});

	it('rejects unknown or incomplete messages', () => {
		expect(parseMapMessage({ type: 'immocore:portfolio-map:marker-click' })).toBeNull();
		expect(parseMapMessage({ type: 'immocore:portfolio-map:popup-opened', id: 'x'.repeat(65) })).toBeNull();
		expect(parseMapMessage({ type: 'something-else' })).toBeNull();
		expect(parseMapMessage('immocore:portfolio-map:ready')).toBeNull();
		expect(parseMapMessage(null)).toBeNull();
	});
});

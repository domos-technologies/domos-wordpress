import { describe, expect, it } from 'bun:test';
import { readMountConfig } from './mount-config';

describe('readMountConfig', () => {
	const element = (dataset: Record<string, string>): HTMLElement => ({ dataset }) as unknown as HTMLElement;

	it('reads the address of immocore, the exposé link and the language', () => {
		expect(readMountConfig(element({ immocoreUrl: 'https://kunde.immocore.com/', estateUrl: 'https://example.com/objekte/{slug}/', language: 'en' }))).toEqual({
			immocoreUrl: 'https://kunde.immocore.com',
			estateUrl: 'https://example.com/objekte/{slug}/',
			language: 'en',
		});
	});

	it('refuses an element without a valid immocore address', () => {
		expect(readMountConfig(element({ immocoreUrl: 'javascript:alert(1)' }))).toBeNull();
		expect(readMountConfig(element({}))).toBeNull();
	});

	it('ignores an exposé link without placeholder and an invalid language', () => {
		const config = readMountConfig(element({ immocoreUrl: 'https://kunde.immocore.com', estateUrl: 'https://example.com/objekte/', language: 'deutsch' }));

		expect(config?.estateUrl).toBeNull();
		expect(config?.language).toBeNull();
	});
});

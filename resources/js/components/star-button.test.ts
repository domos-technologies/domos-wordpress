import { describe, expect, it, mock } from 'bun:test';
import { disableStarButton, isStarButton, plugin } from './star-button';

/** An element with the attributes of immocore's "Merken" button */
function createButton(attributes: Record<string, string>) {
	const values = new Map(Object.entries(attributes));

	return {
		style: { display: '' },
		getAttribute: (name: string) => values.get(name) ?? null,
		getAttributeNames: () => [...values.keys()],
		removeAttribute: (name: string) => values.delete(name),
		values,
	};
}

const STAR_BUTTON = {
	class: 'transition transform scale-100 active:scale-90 group',
	'x-data': "starButton(JSON.parse('{u0022idu0022:u00221u0022}'))",
	'x-tooltip': 'tooltipText',
	'@click': 'toggle',
	':title': 'tooltipText',
};

describe('starButton', () => {
	it('recognizes the button by its x-data', () => {
		expect(isStarButton(createButton(STAR_BUTTON) as unknown as Element)).toBe(true);
		expect(isStarButton(createButton({ 'x-data': ' starButton ({})' }) as unknown as Element)).toBe(true);
	});

	it('leaves every other element alone', () => {
		expect(isStarButton(createButton({ 'x-data': 'slider' }) as unknown as Element)).toBe(false);
		expect(isStarButton(createButton({ 'x-data': 'myStarButton()' }) as unknown as Element)).toBe(false);
		expect(isStarButton(createButton({}) as unknown as Element)).toBe(false);
	});

	it('hides the button and takes away everything Alpine would evaluate, but nothing else', () => {
		const button = createButton(STAR_BUTTON);
		const skip = mock(() => undefined);

		disableStarButton(button as unknown as HTMLElement, skip);

		expect(button.style.display).toBe('none');
		expect([...button.values.keys()]).toEqual(['class']);
		expect(skip).toHaveBeenCalled();
	});

	it('disables the button before Alpine initializes it', () => {
		let interceptor: (element: HTMLElement, skip: () => void) => void = () => undefined;
		plugin({ interceptInit: (callback: typeof interceptor) => (interceptor = callback) } as never);
		const button = createButton(STAR_BUTTON);
		const other = createButton({ 'x-data': 'slider' });
		const skip = mock(() => undefined);

		interceptor(button as unknown as HTMLElement, skip);
		interceptor(other as unknown as HTMLElement, skip);

		expect(button.style.display).toBe('none');
		expect(other.values.get('x-data')).toBe('slider');
		expect(skip).toHaveBeenCalledTimes(1);
	});

	it('does nothing with an older Alpine of a theme without interceptInit', () => {
		expect(() => plugin({} as never)).not.toThrow();
	});
});

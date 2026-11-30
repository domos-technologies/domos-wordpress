/**
 * An area like AreaFormatter::text($area, 0) on the page /objekte: whole square meters, rounded half up,
 * with German digit grouping in every language ("1.235 m²").
 */
export function formatArea(area: number): string {
	const rounded = Math.round(area);
	const sign = rounded < 0 ? '-' : '';
	const digits = String(Math.abs(rounded)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

	return `${sign}${digits} m²`;
}

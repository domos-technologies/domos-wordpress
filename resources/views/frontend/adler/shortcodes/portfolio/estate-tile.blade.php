{{--
	One estate tile of [domos-portfolio], rendered by Alpine for each `card` of the search API v3, like the tile
	of immocore's page /objekte. The whole tile opens the exposé through the stretched title link; the footer
	opens the free areas over photo and facts and shows the estate on the map.
--}}
<article
	part="immocore-portfolio-tile" class="immocore-portfolio-tile group relative flex flex-col overflow-hidden rounded border border-gray-200 bg-white shadow-sm transition duration-500 ease-out hover:-translate-y-1 hover:shadow-lg"
	x-data="domosPortfolioFreeAreas"
	x-on:keydown.escape="isOpen = false"
>
	<div class="relative flex flex-1 flex-col">
		<div part="immocore-portfolio-tile-image" class="immocore-portfolio-tile-image relative aspect-[4/3] w-full overflow-hidden bg-gray-100">
			<template x-if="card.image">
				<img
					x-bind:src="card.image.src"
					x-bind:alt="card.image.alt ?? card.name"
					loading="lazy"
					class="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
					{{-- Some page builders give every image a fixed height --}}
					style="height: 100% !important;"
				/>
			</template>

			<div x-show="!card.image" class="absolute inset-0 flex items-center justify-center">
				<x-icons.portfolio.photo-placeholder class="h-10 w-10 text-gray-300" />
			</div>

			<div x-show="card.free_rentable_count !== 0 || card.is_for_sale" class="absolute left-2 top-2 flex flex-wrap gap-1 pr-2">
				<span
					x-show="card.free_rentable_count !== 0"
					part="immocore-portfolio-badge" class="immocore-portfolio-badge rounded-full bg-green-600/90 px-2 py-0.5 text-xs font-semibold text-white shadow backdrop-blur-sm"
					x-text="tc('tile.free-rentables', card.free_rentable_count)"
				></span>
				<span
					x-show="card.is_for_sale"
					part="immocore-portfolio-badge" class="immocore-portfolio-badge rounded-full bg-gray-900/90 px-2 py-0.5 text-xs font-semibold text-white shadow backdrop-blur-sm"
					x-text="t('tile.for-sale')"
				></span>
			</div>

			<span
				x-show="card.is_commission_free"
				part="immocore-portfolio-badge" class="immocore-portfolio-badge absolute bottom-2 right-2 rounded-full bg-brand-600/90 px-2 py-0.5 text-xs font-semibold text-brand-on shadow backdrop-blur-sm"
				x-text="t('filter-commission-free')"
			></span>
		</div>

		<div class="flex flex-1 flex-col gap-2.5 p-4">
			<div class="min-w-0">
				<p x-show="card.city" part="immocore-portfolio-tile-city" class="immocore-portfolio-tile-city truncate text-xs font-semibold uppercase tracking-wider text-gray-500" x-text="card.city"></p>
				<h3 part="immocore-portfolio-tile-title" class="immocore-portfolio-tile-title line-clamp-2 text-base font-semibold leading-snug text-gray-900">
					<a x-bind:href="card.url" class="outline-none after:absolute after:inset-0" x-text="card.name"></a>
				</h3>
			</div>

			{{-- Above the stretched link, so the usage names show on hover --}}
			<ul x-show="card.usages.length !== 0" class="relative z-10 flex flex-wrap gap-1.5">
				<template x-for="usage in card.usages" x-bind:key="usage.id">
					<li class="group/usage relative flex h-7 w-7 items-center justify-center rounded-md bg-gray-100 text-brand-600" tabindex="0">
						<span class="flex h-4 w-4 [&_svg]:h-full [&_svg]:w-full" aria-hidden="true" x-html="getUsageIcon(usage.id)"></span>
						<span class="sr-only" x-text="usage.label"></span>
						<span
							role="tooltip"
							class="pointer-events-none absolute bottom-full left-1/2 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded bg-gray-800 px-2 py-1 text-sm text-white group-hover/usage:block group-focus/usage:block"
							x-text="usage.label"
						></span>
					</li>
				</template>
			</ul>

			<dl
				x-show="card.free_area !== null || (card.free_rentable_count !== 0 && (card.rent_per_m2_from !== null || card.is_rent_on_request)) || card.is_for_sale"
				part="immocore-portfolio-tile-facts" class="immocore-portfolio-tile-facts space-y-1 border-t border-gray-100 pt-2 text-sm"
			>
				<div x-show="card.free_area !== null" class="flex items-baseline justify-between gap-2">
					<dt class="text-gray-500" x-text="t('tile.free-area')"></dt>
					<dd class="whitespace-nowrap text-right font-semibold text-gray-900" x-text="card.free_area !== null ? formatArea(card.free_area) : ''"></dd>
				</div>
				<div x-show="card.smallest_unit_area !== null" class="flex items-baseline justify-between gap-2">
					<dt class="text-gray-500" x-text="t('tile.smallest-unit')"></dt>
					<dd class="whitespace-nowrap text-right font-semibold text-gray-900" x-text="card.smallest_unit_area !== null ? formatArea(card.smallest_unit_area) : ''"></dd>
				</div>
				<div x-show="card.free_rentable_count !== 0 && (card.rent_per_m2_from !== null || card.is_rent_on_request)" class="flex items-baseline justify-between gap-2">
					<dt class="text-gray-500" x-text="t('tile.rent')"></dt>
					<dd class="whitespace-nowrap text-right font-semibold text-gray-900" x-text="card.is_rent_on_request ? t('tile.rent-on-request') : t('tile.rent-from', { price: card.rent_per_m2_from ?? '' })"></dd>
				</div>
				<div x-show="card.sale_area !== null && card.free_area === null" class="flex items-baseline justify-between gap-2">
					<dt class="text-gray-500" x-text="t('tile.total-area')"></dt>
					<dd class="whitespace-nowrap text-right font-semibold text-gray-900" x-text="card.sale_area !== null ? formatArea(card.sale_area) : ''"></dd>
				</div>
				<div x-show="card.is_for_sale" class="flex items-baseline justify-between gap-2">
					<dt class="text-gray-500" x-text="t('tile.purchase-price')"></dt>
					<dd class="whitespace-nowrap text-right font-semibold text-gray-900" x-text="card.purchase_price ?? t('tile.on-request')"></dd>
				</div>
			</dl>

			<p x-show="card.features.length !== 0" class="mt-auto line-clamp-2 text-xs text-gray-500">
				<span x-text="card.features.join(' · ')"></span>
				<span x-show="card.more_feature_count !== 0" class="font-medium text-gray-700" x-text="' ' + t('tile.more-features', { count: card.more_feature_count })"></span>
			</p>
		</div>

		{{-- The free areas over photo and facts; they slide up and scroll inside the tile --}}
		<div
			x-show="card.free_rentables.length !== 0 && isOpen"
			x-transition:enter="transition duration-300 ease-out motion-reduce:transition-none"
			x-transition:enter-start="translate-y-full opacity-0"
			x-transition:enter-end="translate-y-0 opacity-100"
			x-transition:leave="transition duration-200 ease-in motion-reduce:transition-none"
			x-transition:leave-start="translate-y-0 opacity-100"
			x-transition:leave-end="translate-y-full opacity-0"
			x-bind:id="'domos-portfolio-free-areas-' + card.id"
			class="absolute inset-0 z-20 bg-white"
		>
			<ul x-ref="areaList" x-on:scroll="measure()" class="h-full divide-y divide-gray-100 overflow-y-auto overscroll-contain px-1.5 py-1">
				<template x-for="rentable in card.free_rentables" x-bind:key="rentable.id">
					<li>
						<a x-bind:href="rentable.url" class="block rounded-md px-1.5 py-1.5 transition-colors hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600">
							<span class="flex items-baseline justify-between gap-2 text-sm">
								<span class="min-w-0 truncate font-semibold text-gray-900" x-text="rentable.name"></span>
								<span class="shrink-0 font-semibold text-gray-900" x-text="formatArea(rentable.area)"></span>
							</span>
							<span class="mt-0.5 flex items-baseline justify-between gap-2 text-xs text-gray-500">
								<span class="min-w-0 truncate" x-text="rentable.floor + ' · ' + rentable.availability"></span>
								<span class="shrink-0" x-text="rentable.rent_per_m2 ?? t('tile.rent-on-request')"></span>
							</span>
						</a>
					</li>
				</template>
			</ul>

			<div
				class="pointer-events-none absolute inset-x-0 bottom-0 flex h-12 items-end justify-center bg-gradient-to-t from-white via-white/90 to-transparent pb-1.5 transition-opacity"
				x-bind:class="hasMoreBelow ? 'opacity-100' : 'opacity-0'"
			>
				<button
					type="button"
					class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 shadow-sm ring-1 ring-gray-200 transition-colors hover:bg-gray-200"
					x-bind:class="hasMoreBelow && 'pointer-events-auto'"
					x-bind:tabindex="hasMoreBelow ? 0 : -1"
					x-on:click="scrollDown()"
				>
					<x-icons.portfolio.chevron-double-down class="h-3.5 w-3.5 motion-safe:animate-bounce" />
					<span x-text="t('tile.more-areas')"></span>
				</button>
			</div>
		</div>
	</div>

	{{-- Above the stretched link and the area list, so all buttons always stay clickable; wraps on narrow tiles --}}
	<footer class="relative z-20 flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5 border-t border-gray-100 bg-white px-4 py-2">
		<button
			x-show="card.free_rentables.length !== 0"
			type="button"
			class="inline-flex min-h-[1.75rem] min-w-0 items-center gap-1 rounded-md text-sm font-semibold text-brand-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600 [@media(pointer:coarse)]:min-h-[2.75rem]"
			x-bind:aria-expanded="isOpen"
			x-bind:aria-controls="'domos-portfolio-free-areas-' + card.id"
			x-on:click="toggle()"
		>
			<x-icons.portfolio.chevron-up class="h-3.5 w-3.5 shrink-0 transition-transform" x-bind:class="isOpen && 'rotate-180'" />
			<span class="truncate" x-text="tc('tile.free-rentables', card.free_rentables.length)"></span>
		</button>

		<div class="ml-auto flex shrink-0 items-center gap-2">
			<button
				x-show="card.has_map_position"
				type="button"
				part="immocore-portfolio-button" @class([$buttonClass, 'shrink-0 px-2 py-1 text-sm [@media(pointer:coarse)]:min-h-[2.75rem] [@media(pointer:coarse)]:px-4'])
				x-bind:aria-label="t('tile.show-on-map')"
				x-bind:title="t('tile.show-on-map')"
				x-on:click="showOnMap(card.id)"
			>
				<x-icons.portfolio.map-pin class="h-4 w-4" />
				<span x-text="t('tile.map')"></span>
			</button>

			<a
				x-bind:href="card.url"
				part="immocore-portfolio-button" @class([$buttonClass, 'shrink-0 px-2 py-1 text-sm [@media(pointer:coarse)]:min-h-[2.75rem] [@media(pointer:coarse)]:px-4'])
			>
				<x-icons.portfolio.expose class="h-4 w-4" />
				<span x-text="t('tile.expose')"></span>
			</a>
		</div>
	</footer>
</article>

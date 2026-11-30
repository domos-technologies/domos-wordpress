@props([
	/** @var string $immocoreUrl Address of the tenant's immocore, without a trailing slash */
	'immocoreUrl',
	/** @var string $estateUrl Exposé pages of this website with the placeholder {slug} */
	'estateUrl',
	/** @var string $language Language of the list and its exposé links */
	'language',
	/** @var string $jsUrl */
	'jsUrl',
	/** @var string $cssUrl */
	'cssUrl',
	/** @var array<string, string> $primaryChannels RGB channels of the primary shades ("30 93 179") by shade */
	'primaryChannels',
	/** @var string $onPrimaryChannels RGB channels of the text on primary buttons */
	'onPrimaryChannels',
	/** @var string $fontFamilies */
	'fontFamilies',
	/** @var array<string, string> $usageIcons SVG of each usage icon by usage id */
	'usageIcons',
])

<?php

/*
 * Classes with the prefix "immocore-portfolio" are stable names for custom styles through the action
 * domos_portfolio_escape_hatch (see README). Keep them on their elements when the markup changes; the
 * utility classes next to them may change at any time.
 */
$labelClass = 'mb-2 block text-sm font-medium text-gray-950';
$inputClass = 'immocore-portfolio-field block w-full rounded border border-gray-300 bg-white px-3 py-2 text-base text-gray-950 shadow-sm outline-none transition placeholder:text-gray-400 focus:border-brand-600 focus:ring-1 focus:ring-brand-600 sm:text-sm';
$buttonClass = 'immocore-portfolio-button inline-flex items-center justify-center gap-1.5 rounded bg-brand-600 font-semibold text-brand-on shadow-sm transition-colors hover:bg-brand-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-70';
$secondaryButtonClass = 'immocore-portfolio-button-secondary inline-flex items-center justify-center gap-1.5 rounded border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-950 shadow-sm transition-colors hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600';
$selectClass = $inputClass . ' appearance-none bg-no-repeat pr-9';
$chevronStyle = "background-image: url(\"data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e\"); background-position: right 0.5rem center; background-size: 1.5em 1.5em;";

?>

<script src="{{ $jsUrl }}" defer type="module"></script>

{{--
	The portfolio list of immocore's page /objekte, see PortfolioShortcode and resources/js/components/portfolio.
	It renders into a shadow root like the exposé, so the theme's styles and the list's never mix.
--}}
<div class="domos-portfolio">
	<template shadowrootmode="open">
		<link rel="stylesheet" href="{{ $cssUrl }}" />

		<style>
			:host {
				display: block;
				@foreach ($primaryChannels as $shade => $channels)
				--domos-portfolio-primary-{{ $shade }}: {{ $channels }};
				@endforeach
				--domos-portfolio-on-primary: {{ $onPrimaryChannels }};
				font-family: {!! $fontFamilies !!};
				/*
				 * A focused field in the shadow root makes the host count as focused, so a theme that outlines
				 * every focused element would frame the whole list. The fields show their own focus ring.
				 * "!important" because the page's styles win over :host otherwise.
				 */
				outline: none !important;
			}

			[x-cloak] {
				display: none !important;
			}
		</style>

		{{-- Custom styles and scripts inside the shadow root; after the list's own styles, so they win --}}
		<?php do_action('domos_portfolio_escape_hatch'); ?>

		<div
			part="immocore-portfolio" class="immocore-portfolio domos-portfolio-list relative text-base text-gray-950 antialiased"
			x-data="domosPortfolio"
			data-immocore-url="{{ $immocoreUrl }}"
			data-estate-url="{{ $estateUrl }}"
			data-language="{{ $language }}"
		>
			{{-- Until the options arrived; without them (immocore unreachable) the list leaves no empty space --}}
			<div x-show="!options && !hasFailed" class="min-h-[24rem]" aria-busy="true"></div>

			<script type="application/json" x-ref="usageIcons">{!! json_encode($usageIcons, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) !!}</script>

			<template x-if="options">
				<div>
					{{-- Filter toolbar: stays visible while scrolling on large screens; on phones it would cover too much --}}
					<div
						x-ref="toolbar"
						part="immocore-portfolio-toolbar" class="immocore-portfolio-toolbar relative z-30 border-b border-gray-200 bg-white lg:sticky lg:top-0 lg:bg-white/90 lg:backdrop-blur-md"
						x-bind:class="isExtraFiltersOpen && 'max-sm:z-50'"
					>
						<div class="flex flex-col gap-3 px-4 py-3 sm:px-6 lg:flex-row lg:items-center lg:px-10">
							{{-- The search field with the place suggestions under it; arrows move through them, Enter picks one --}}
							<div
								x-ref="placeSearch"
								class="relative min-w-0 flex-1"
								x-on:keydown.escape="closePlaceList()"
							>
								<div class="grid grid-cols-2 gap-3 md:grid-cols-12 md:gap-4">
									<div x-bind:class="hasOfferTypeFilter ? 'col-span-2 md:col-span-6' : 'col-span-2 md:col-span-9'">
										<label for="domos-portfolio-search" class="sr-only" x-text="t('search')"></label>
										<div class="relative">
											<x-icons.portfolio.search class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
											<input
												id="domos-portfolio-search"
												type="text"
												autocomplete="off"
												x-bind:maxlength="maxSearchLength"
												role="combobox"
												aria-autocomplete="list"
												aria-controls="domos-portfolio-place-suggestions"
												x-bind:aria-expanded="isPlaceListOpen"
												x-bind:placeholder="t('search-placeholder')"
												x-bind:value="searchText"
												x-on:input="typeSearch($event.target.value)"
												x-on:focus="isSearchingPlaces && places.length !== 0 && (isPlaceListOpen = true)"
												x-on:keydown.down.prevent="movePlace(1)"
												x-on:keydown.up.prevent="movePlace(-1)"
												x-on:keydown.enter="pickActivePlace() && $event.preventDefault()"
												part="immocore-portfolio-field" @class([$inputClass, 'pl-10'])
											/>
										</div>
									</div>

									<div x-bind:class="hasOfferTypeFilter ? 'col-span-1 md:col-span-3' : 'col-span-2 md:col-span-3'">
										<label for="domos-portfolio-usage" class="sr-only" x-text="t('usage')"></label>
										<select
											id="domos-portfolio-usage"
											x-on:change="change({ usage: $event.target.value })"
											part="immocore-portfolio-field" @class([$selectClass])
											style="{{ $chevronStyle }}"
										>
											<option value="" x-text="t('filter-type-placeholder')"></option>
											<template x-for="usage in options.filters.usages" x-bind:key="usage.id">
												<option x-bind:value="usage.id" x-bind:selected="filters.usage === usage.id" x-text="usage.label"></option>
											</template>
										</select>
									</div>

									<template x-if="hasOfferTypeFilter">
										<div class="col-span-1 md:col-span-3">
											<label for="domos-portfolio-offer-type" class="sr-only" x-text="t('filter-offer-type')"></label>
											<select
												id="domos-portfolio-offer-type"
												x-on:change="change({ offerType: $event.target.value })"
												part="immocore-portfolio-field" @class([$selectClass])
												style="{{ $chevronStyle }}"
											>
												<option value="" x-text="t('filter-offer-type')"></option>
												<template x-for="offerType in options.filters.offer_types" x-bind:key="offerType.id">
													<option x-bind:value="offerType.id" x-bind:selected="filters.offerType === offerType.id" x-text="offerType.label"></option>
												</template>
											</select>
										</div>
									</template>
								</div>

								<div
									x-cloak
									x-show="isPlaceListOpen"
									x-transition.opacity
									class="absolute left-0 top-full z-40 mt-2 w-full overflow-hidden rounded border border-gray-200 bg-white shadow-2xl"
									x-bind:class="hasOfferTypeFilter ? 'md:w-1/2' : 'md:w-3/4'"
								>
									<p class="px-4 pb-1 pt-3 text-xs font-semibold uppercase tracking-wide text-gray-500" x-text="t('location-suggestions-heading')"></p>

									<p x-show="isLoadingPlaces && places.length === 0" class="flex items-center gap-2 px-4 pb-3 pt-1 text-sm text-gray-500">
										<x-icons.loader class="h-4 w-4 animate-spin opacity-40" />
										<span x-text="t('location-suggestions-loading')"></span>
									</p>

									{{-- Five places visible, the rest by scrolling, so the list does not cover the page --}}
									<ul
										id="domos-portfolio-place-suggestions"
										x-ref="placeList"
										role="listbox"
										x-bind:aria-label="t('location-suggestions-heading')"
										class="max-h-[11.75rem] overflow-y-auto overscroll-contain pb-2"
									>
										<template x-for="(place, index) in places" x-bind:key="place.id">
											<li
												role="option"
												x-bind:aria-selected="index === activePlace"
												x-on:mousedown.prevent="pickPlace(place)"
												x-on:mouseenter="activePlace = index"
												x-bind:class="index === activePlace && 'bg-gray-100'"
												class="flex cursor-pointer items-center gap-3 px-4 py-2 text-sm text-gray-700"
											>
												<x-icons.portfolio.map-pin class="h-4 w-4 shrink-0 text-gray-400" />
												<span class="min-w-0 flex-1 truncate" x-text="place.label"></span>
												<span x-show="isPicked(place.id)" class="shrink-0 text-brand-600">
													<x-icons.check class="h-4 w-4" aria-hidden="true" />
												</span>
											</li>
										</template>
									</ul>
								</div>
							</div>

							{{-- "More filters": a dropdown, on phones a full-screen panel --}}
							<div x-ref="extraFilters" class="relative flex items-center gap-2">
								<button
									type="button"
									aria-controls="domos-portfolio-extra-filters"
									x-bind:aria-expanded="isExtraFiltersOpen"
									x-on:click="toggleExtraFilters()"
									part="immocore-portfolio-button-secondary" @class([$secondaryButtonClass, 'w-full max-sm:min-h-[2.75rem] lg:w-auto'])
								>
									<x-icons.portfolio.filters class="h-5 w-5 text-gray-400" />
									<span x-text="t('more-filters')"></span>
									<span
										x-show="activeExtraFilterCount !== 0"
										class="rounded-md bg-brand-50 px-1.5 py-0.5 text-xs font-medium text-brand-700 ring-1 ring-inset ring-brand-600/20"
										x-text="activeExtraFilterCount"
									></span>
								</button>

								<div
									x-cloak
									x-show="isExtraFiltersOpen"
									id="domos-portfolio-extra-filters"
									role="dialog"
									x-bind:aria-label="t('more-filters')"
									class="absolute left-0 top-full z-40 mt-2 w-[36rem] max-w-[calc(100vw-2rem)] rounded border border-gray-200 bg-white p-5 shadow-2xl max-sm:fixed max-sm:inset-0 max-sm:z-50 max-sm:mt-0 max-sm:flex max-sm:w-auto max-sm:max-w-none max-sm:flex-col max-sm:rounded-none max-sm:border-0 max-sm:p-0 lg:left-auto lg:right-0"
								>
									<div class="flex items-center justify-between border-b border-gray-100 px-5 py-3 sm:hidden">
										<h2 class="text-base font-semibold text-gray-900" x-text="t('more-filters')"></h2>
										<button
											type="button"
											class="-mr-2 flex h-11 w-11 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100"
											x-bind:aria-label="t('close')"
											x-on:click="closeExtraFilters()"
										>
											<x-icons.portfolio.cancel class="h-6 w-6" />
										</button>
									</div>

									<div class="grid grid-cols-1 content-start gap-4 max-sm:min-h-0 max-sm:flex-1 max-sm:overflow-y-auto max-sm:overscroll-contain max-sm:p-5 lg:grid-cols-2">
										@foreach ([
											['key' => 'areaMin', 'id' => 'area-min', 'label' => 'filter-area-min', 'suffix' => 'm²'],
											['key' => 'areaMax', 'id' => 'area-max', 'label' => 'filter-area-max', 'suffix' => 'm²'],
											['key' => 'rentMax', 'id' => 'rent-max', 'label' => 'filter-rent-max', 'suffix' => '€/m²', 'helper' => 'filter-rent-max-helper'],
										] as $amount)
											<div>
												<label for="domos-portfolio-{{ $amount['id'] }}" class="{{ $labelClass }}" x-text="t('{{ $amount['label'] }}')"></label>
												<div class="flex rounded shadow-sm">
													<input
														id="domos-portfolio-{{ $amount['id'] }}"
														type="number"
														min="0"
														step="1"
														inputmode="numeric"
														x-bind:value="filters.{{ $amount['key'] }} ?? ''"
														x-on:input="changeAmount('{{ $amount['key'] }}', $event.target.value)"
														part="immocore-portfolio-field" @class([$inputClass, 'rounded-r-none shadow-none'])
													/>
													<span class="inline-flex items-center rounded-r border border-l-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-500">{{ $amount['suffix'] }}</span>
												</div>
												@isset($amount['helper'])
													<p class="mt-2 text-sm text-gray-500" x-text="t('{{ $amount['helper'] }}')"></p>
												@endisset
											</div>
										@endforeach

										<div>
											<label for="domos-portfolio-availability" class="{{ $labelClass }}" x-text="t('filter-availability')"></label>
											<select
												id="domos-portfolio-availability"
												x-on:change="change({ availability: $event.target.value })"
												part="immocore-portfolio-field" @class([$selectClass])
												style="{{ $chevronStyle }}"
											>
												<option value="" x-text="t('all')" x-bind:selected="filters.availability === ''"></option>
												<template x-for="availability in options.filters.availabilities" x-bind:key="availability.id">
													<option x-bind:value="availability.id" x-bind:selected="filters.availability === availability.id" x-text="availability.label"></option>
												</template>
											</select>
										</div>

										<div>
											<label for="domos-portfolio-commission-free" class="{{ $labelClass }}" x-text="t('filter-commission-free')"></label>
											<select
												id="domos-portfolio-commission-free"
												x-on:change="change({ commissionFree: $event.target.value })"
												part="immocore-portfolio-field" @class([$selectClass])
												style="{{ $chevronStyle }}"
											>
												<option value="" x-text="t('all')" x-bind:selected="filters.commissionFree === ''"></option>
												<option value="ja" x-text="t('commission-free.yes')" x-bind:selected="filters.commissionFree === 'ja'"></option>
												<option value="nein" x-text="t('commission-free.no')" x-bind:selected="filters.commissionFree === 'nein'"></option>
											</select>
										</div>
									</div>

									<div class="mt-5 flex items-center justify-between gap-3 border-t border-gray-100 pt-4 max-sm:mt-0 max-sm:bg-white max-sm:px-5 max-sm:pb-[max(1rem,env(safe-area-inset-bottom))]">
										<button type="button" class="text-sm font-semibold text-brand-600 hover:underline" x-on:click="resetExtraFilters()" x-text="t('reset-filters')"></button>
										<button type="button" part="immocore-portfolio-button" @class([$buttonClass, 'px-3 py-2 text-sm']) x-on:click="closeExtraFilters()" x-text="tc('show-results', total)"></button>
									</div>
								</div>
							</div>
						</div>

						{{-- The picked places as removable chips; the first pick of a place loads its boundary, which can take a few seconds --}}
						<div x-show="isPickingPlace && isLoading" class="flex items-center gap-2 px-4 pb-3 text-sm text-gray-500 sm:px-6 lg:px-10">
							<x-icons.loader class="h-4 w-4 animate-spin opacity-40" />
							<span x-text="t('location-loading')"></span>
						</div>

						<div x-show="!(isPickingPlace && isLoading) && pickedPlaceCount !== 0" class="flex min-w-0 flex-wrap items-center gap-2 px-4 pb-3 sm:px-6 lg:px-10">
							<template x-for="place in result?.locations ?? []" x-bind:key="place.id">
								<span class="inline-flex min-w-0 max-w-full items-center gap-1.5 rounded-md bg-brand-50 px-2 py-1 text-sm font-medium text-brand-700 ring-1 ring-inset ring-brand-600/20">
									<x-icons.portfolio.map-pin class="h-4 w-4 shrink-0" />
									<span class="block truncate" x-bind:title="place.label" x-text="place.label"></span>
									<button type="button" class="-mr-0.5 shrink-0 rounded opacity-60 hover:opacity-100" x-on:click="removePlace(place.id)">
										<x-icons.portfolio.cancel class="h-4 w-4" />
										<span class="sr-only" x-text="t('remove-location')"></span>
									</button>
								</span>
							</template>

							<button
								x-show="hasSeveralPickedPlaces"
								type="button"
								class="text-sm font-semibold text-brand-600 hover:underline"
								x-on:click="change({ locations: [] })"
								x-text="t('remove-all-locations')"
							></button>
						</div>
					</div>

					{{-- The list takes three fifths, the map two; below the lg breakpoint the phone switch takes over --}}
					<div class="lg:grid lg:grid-cols-5">
						<section
							class="px-4 pb-24 pt-6 sm:px-6 lg:col-span-3 lg:block lg:px-10 lg:pb-16"
							x-bind:class="mobileView === 'map' && 'hidden'"
							x-bind:aria-busy="result === null && !hasSearchFailed"
						>
							<p
								x-show="hasSearchFailed"
								x-cloak
								role="alert"
								class="mb-6 rounded-md bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-inset ring-red-600/20"
								x-text="t('search-failed')"
							></p>

							<div x-show="result === null && !hasSearchFailed" class="flex justify-center py-24">
								<x-icons.loader class="h-8 w-8 animate-spin opacity-20" />
							</div>

							<div x-show="result !== null" x-cloak>
								<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
									<div>
										<h2 x-show="options.list.heading !== ''" part="immocore-portfolio-heading" class="immocore-portfolio-heading text-2xl font-semibold tracking-tight text-gray-900" x-text="options.list.heading"></h2>
										<p part="immocore-portfolio-count" class="immocore-portfolio-count mt-1 text-sm font-medium text-gray-500" x-bind:class="isLoading && 'opacity-50'" x-text="tc('result-count', total)"></p>
									</div>

									<div x-show="total !== 0" class="w-full sm:w-60">
										<label for="domos-portfolio-sort" class="sr-only" x-text="t('sort-label')"></label>
										<select
											id="domos-portfolio-sort"
											x-on:change="change({ sort: $event.target.value || defaults.sort })"
											part="immocore-portfolio-field" @class([$selectClass])
											style="{{ $chevronStyle }}"
										>
											<template x-for="sort in options.filters.sorts" x-bind:key="sort.id">
												<option x-bind:value="sort.id" x-bind:selected="filters.sort === sort.id" x-text="sort.label"></option>
											</template>
										</select>
									</div>
								</div>

								<div x-show="total !== 0">
									{{-- 1 to 3 columns all divide the batch size of 24, so loaded rows are always full --}}
									<div class="grid grid-cols-1 gap-x-4 gap-y-6 transition-opacity sm:grid-cols-2 2xl:grid-cols-3" x-bind:class="isLoading && 'opacity-60'">
										<template x-for="card in cards" x-bind:key="card.id">
											@include('frontend.adler.shortcodes.portfolio.estate-tile')
										</template>
									</div>

									<div x-show="hasMore" class="flex flex-col items-center gap-3 pt-12">
										<div x-ref="endOfList" aria-hidden="true"></div>

										<button type="button" part="immocore-portfolio-button" @class([$buttonClass, 'px-4 py-2.5 text-sm']) x-on:click="loadMore()" x-bind:disabled="isLoading" x-text="t('load-more')"></button>

										<p class="text-sm text-gray-500" x-text="t('shown-of-total', { shown: cards.length, total })"></p>
									</div>
								</div>

								<div x-show="total === 0" class="rounded border border-dashed border-gray-300 px-6 py-16 text-center">
									<x-icons.portfolio.no-estates class="mx-auto mb-4 h-14 w-14 text-gray-300" />
									<p class="text-lg font-medium text-gray-700" x-text="t('empty-state.title')"></p>
									<p class="mt-2 text-sm text-gray-500" x-text="hasActiveFilters ? t('empty-state.description-filtered') : t('empty-state.description-unfiltered')"></p>
								</div>
							</div>
						</section>

						{{-- immocore's map in an iframe; it sticks right below the toolbar --}}
						<aside
							x-ref="mapPanel"
							part="immocore-portfolio-map" class="immocore-portfolio-map hidden lg:sticky lg:col-span-2 lg:block"
							x-bind:class="mobileView === 'map' && '!block'"
							x-bind:style="mapStyle"
						>
							<iframe
								x-ref="map"
								x-bind:src="mapSrc"
								x-bind:title="t('show-map')"
								class="block h-full w-full border-0"
								loading="lazy"
								allow="fullscreen"
							></iframe>
						</aside>
					</div>

					{{-- Phones: switch between list and map; hidden while an estate popup covers the bottom of the map --}}
					<div
						class="fixed inset-x-0 bottom-6 z-40 flex justify-center transition-opacity lg:hidden"
						x-bind:class="isPopupOpen && mobileView === 'map' && 'pointer-events-none opacity-0'"
					>
						<button type="button" part="immocore-portfolio-button" @class([$buttonClass, 'rounded-full px-5 py-3 text-base shadow-xl']) x-on:click="toggleMobileView()">
							<span x-show="mobileView === 'list'" class="flex items-center gap-2">
								<x-icons.portfolio.map class="h-5 w-5" />
								<span x-text="t('show-map')"></span>
							</span>
							<span x-show="mobileView === 'map'" class="flex items-center gap-2">
								<x-icons.portfolio.tile-view class="h-5 w-5" />
								<span x-text="t('show-list')"></span>
							</span>
						</button>
					</div>

					{{-- When the visitor searches faster than the rate limit of immocore allows --}}
					<div
						x-cloak
						x-show="hasNotice"
						x-transition.opacity
						role="status"
						class="fixed right-4 top-4 z-50 w-full max-w-sm rounded bg-white p-4 shadow-lg ring-1 ring-gray-950/5"
					>
						<div class="flex items-start gap-3">
							<div class="min-w-0 flex-1">
								<p class="text-sm font-medium text-gray-950" x-text="t('too-many-requests.title')"></p>
								<p class="mt-1 text-sm text-gray-500" x-text="t('too-many-requests.body')"></p>
							</div>
							<button type="button" class="text-gray-400 hover:text-gray-500" x-bind:aria-label="t('close')" x-on:click="hasNotice = false">
								<x-icons.portfolio.cancel class="h-5 w-5" />
							</button>
						</div>
					</div>
				</div>
			</template>
		</div>
	</template>
</div>

<div>
    <label for="flights-search-filter" class="visually-hidden">{{ __('flights.filter_label') }}</label>
    <input
        id="flights-search-filter"
        type="search"
        class="form-control"
        placeholder="{{ __('flights.filter_placeholder') }}"
        wire:model.live.debounce.500ms="search"
    >
</div>

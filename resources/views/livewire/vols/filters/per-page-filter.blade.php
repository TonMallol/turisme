<div>
    <label for="flights-per-page" class="visually-hidden">{{ __('flights.per_page_label') }}</label>
    <select id="flights-per-page" wire:model.live="perPage" class="form-select">
        @foreach ($options as $option)
            <option wire:key="per-page-{{ $option }}" value="{{ $option }}">{{ __('flights.per_page_option', ['count' => $option]) }}</option>
        @endforeach
    </select>
</div>

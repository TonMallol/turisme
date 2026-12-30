<div>
    <label for="flights-search-filter" class="visually-hidden">Filtra els vols</label>
    <input
        id="flights-search-filter"
        type="search"
        class="form-control"
        placeholder="Filtra per data, preu o classe..."
        wire:model.live.debounce.500ms="search"
    >
</div>

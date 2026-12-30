<div>
    <label for="flights-per-page" class="visually-hidden">Resultats per pàgina</label>
    <select id="flights-per-page" wire:model.live="perPage" class="form-select">
        @foreach ($options as $option)
            <option wire:key="per-page-{{ $option }}" value="{{ $option }}">{{ $option }} / pàg.</option>
        @endforeach
    </select>
</div>

<div>
    @foreach ($this->data as $index => $item)
        @livewire('playlist-items-row', ['index' => $index, 'module' => $item['module'], 'reciter_id' => $item['reciter_id'], 'item_id' => $item['item_id']], key($index))
    @endforeach

    <div class="row">
        <div class="col-12 text-center">
            <button type="button" class="btn btn-primary btn-sm" wire:click="addItem">Add</button>
        </div>
    </div>
</div>

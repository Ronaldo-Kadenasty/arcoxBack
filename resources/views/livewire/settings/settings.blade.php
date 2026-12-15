<div class="row d-flex justify-content-center align-items-center">
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th></th>
                <th></th>
            </thead>
            <tbody>
                @foreach ($settings as $index => $setting)
                    <tr wire:key="setting-field-{{ $setting->id }}">
                        <td>{{ $setting->column_name }}</td>
                        <td> 
                            <input wire:model.lazy="settings.{{ $index }}.value" type="number" step="0.01" min="0" class="@error('settings.'.$index.'.value') is-invalid @enderror form-control">
                            @error('settings.'.$index.'.value')
                                <span class="invalid-feedback" role="alert">
                                    <strong style="color:red!important">{{ $message }}</strong>
                                </span>
                            @enderror
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="col-12">
        <button type="submit" wire:click="update" wire:target="update" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
            <span wire:target="update" wire:loading.remove >Actualizar</span>
            <div wire:target="update" wire:loading class="mx-auto">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </button>
    </div>
    
    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRACONFIGURACION.svg');
        });
    </script>

</div>

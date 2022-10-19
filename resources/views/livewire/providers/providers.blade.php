<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRAPROVEEDORES.svg') }}" alt="">
    </div>
    <div class="mb-3"></div>
    <form class="row g-3">
        @can('Crear proveedores')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-provider') }}" class="btn btn-primary">Crear<i class="fas fa-plus"></i></a>
            </div>
        @endcan
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Proveedor</th>
                <th>Categoría</th>
                <th>Editar</th>
            </thead>
            <tbody>
                @foreach ($providers as $provider)
                    <tr>
                        <td>
                            {{ $provider->name }}
                        </td>
                        <td>
                            @if($provider->category)
                                {{ $provider->category->name }} 
                            @endif
                        </td>
                        <td> 
                            @can('Editar proveedores')
                            <a href="{{ route('edit-provider', $provider->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                    </tr>
                @endforeach  
            </tbody>
        </table>
    </div>
    <hr>
    <form class="row g-3">
        <div class="col-auto">
            <label for="name">Buscar por producto</label>
            <input wire:model="name" type="text" class="form-control" placeholder="Nombre de producto">
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Producto</th>
                <th>C. De Barras</th>
                <th>Ultimo proveedor</th>
                <th>Ultimo costo</th>
                <th>Comparar precios</th>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td class="text-wrap">
                            <b>{{ $product->name }}</b>
                            <br>
                            {{ $product->description }}
                        </td>                     
                        <td>{{ $product->barcode }}</td>    
                        <td>
                            @if ($product->provider)
                                {{ $product->provider->name }} <br>
                            @endif  
                        </td> 
                        <td>  
                            {{ $product->last_price }}
                        </td>   
                        <td>
                            <button wire:click.prevent="getProduct({{ $product->id }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#providers"><i class="fa fa-shopping-cart"></i></button>
                        </td>            
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $products->links() }}
    </div>

    <!-- Modal compra a provedores -->
    <div class="modal fade" id="providers" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Precio de proveedores</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-center">
                    <div class="spinner-border text-info" wire:loading wire:target="getProduct"></div>     
                </div>
                <form class="row g-3" wire:loading.remove wire:target="getProduct">
                    <div class="col-12">
                        @if($product_name) 
                            <h3>
                                <b>{{ $product_name->name }}</b>
                                <b>{{ $product_name->description }}</b>
                            </h3>
                            @if($product_name->provider)
                                <h3>Ultimo proveedor: <b>{{ $product_name->provider->name }}</b></h3>
                                <h3>Ultimo costo: <b>{{ $product_name->last_price }}</b></h3>
                            @endif
                           
                        @else 
                            Sin stock 
                        @endif
                    </div>
                    <div class="col-12">
                        <label for="provider">Tipo de compra</label>
                        <select wire:model="type" class="form-control">
                            <option value="automatic">Automatica</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    @if ($type == 'automatic')
                        @foreach ($providers as $key=>$provider )
                            <div class="col-12">
                                <label for="provider">{{ $provider->name }}</label>
                                <input id="provi{{ $provider->id }}" wire:model="provi.{{$provider->id}}" type="number" class="form-control" placeholder="Costo" style="@if($provider->id == $option) border: 6px solid green; @else @endif" onkeypress="changeColor();">
                            </div>
                        @endforeach
                        
                        <div class="col-auto d-flex align-items-end">
                            <button type="button" wire:click="buyAutomatic" wire:target="buyAutomatic" wire:loading.attr="disabled" @if(!$provi) disabled @endif class="btn btn-dark">
                                <span wire:target="buyAutomatic" wire:loading.remove >Comprar</span>
                                <div wire:target="buyAutomatic" wire:loading class="mx-auto">
                                    <div class="spinner-border" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            </button>
                        </div>
                    @else
                        <div class="col-12">
                            <label for="provi">Elije el proveedor</label>
                            <select wire:model="provi" class="form-control">
                                <option value="" selected>Selecciona un proveedor</option>
                                @foreach ($providers as $provider )
                                    <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="last_cost">Costo</label>
                            <input type="number" wire:model="last_cost" class="form-control">
                        </div>

                        <div class="col-auto d-flex align-items-end">
                            <button type="button" wire:click="buy" wire:target="buy" wire:loading.attr="disabled" @if(!$provi) disabled @endif class="btn btn-dark">
                                <span wire:target="buy" wire:loading.remove >Comprar</span>
                                <div wire:target="buy" wire:loading class="mx-auto">
                                    <div class="spinner-border" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            </button>
                        </div>
                    @endif
                    
                </form>
            </div>
            <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
        </div>
    </div>
    <script>
        function changeColor() {
            setTimeout(() => {
                @this.changeColor();
            }, 1000);
        }
    </script>
</div>

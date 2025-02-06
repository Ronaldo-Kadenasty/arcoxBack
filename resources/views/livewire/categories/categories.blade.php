<div class="row d-flex justify-content-center align-items-center">
    <form class="row g-3">
        @can('Crear categorias')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-category') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
            </div>
        @endcan
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Foto</th>
                <th>Categoría</th>
                <th>Descripción</th>
                <th>Editar</th>
                <th>Eliminar</th>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>
                            <img class="img-thumbnail" width="100" height="100" src="{{ asset($category->image) }}" alt="{{  $category->name }}" loading="lazy">
                        </td>
                        <td>{{ $category->name }}</td>
                        <td class="text-wrap">{{ $category->description }}</td>
                        <td>
                            @can('Editar categorias')
                            <a href="{{ route('edit-category', $category->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                        <td>
                            @can('Eliminar categorias')
                                <button class="btn btn-danger" onclick="deleteCategory({{ $category->id }})" ><i class="fas fa-trash"></i></button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRACATEGORIA.svg');
        });

        function deleteCategory(category_id) {
            Swal.fire({
                    title: '¿Seguro que desea eliminar esta categoría?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.deleteCategory(category_id);
                }
            })
        }
    </script>

</div>

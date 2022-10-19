<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRACATEGORIA.svg') }}" alt="">
    </div>
    <div class="mb-3"></div>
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
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>
                            <img class="img-thumbnail" width="100" height="100" src="{{ asset($category->image) }}" alt="">
                        </td>
                        <td>{{ $category->name }}</td>
                        <td class="text-wrap">{{ $category->description }}</td>
                        <td> 
                            @can('Editar categorias')
                            <a href="{{ route('edit-category', $category->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>

</div>

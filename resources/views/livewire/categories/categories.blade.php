<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">CATEGORIAS</h1>
    </div>
    <form class="row g-3">
        <div class="col-auto d-flex align-items-end">
            <a href="{{ route('add-category') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
        </div>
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
                        <td> <a href="{{ route('edit-category', $category->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>

</div>

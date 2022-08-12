<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">CATEGORIAS</h1>
    </div>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Categoria</th>
                <th>Descripción</th>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td class="text-wrap">{{ $category->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $categories->links() }}
    </div>

</div>

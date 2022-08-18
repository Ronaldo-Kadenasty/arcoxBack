<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">DENOMINACIONES</h1>
    </div>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Tipo</th>
                <th>Valor</th>
            </thead>
            <tbody>
                @foreach ($denominations as $denomination)
                    <tr>
                        <td>{{ $denomination->type }}</td>
                        <td class="text-wrap">{{ $denomination->value }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $denominations->links() }}
    </div>

</div>

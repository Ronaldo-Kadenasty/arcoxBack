<div class="row d-flex justify-content-center align-items-top">

    <div class="row col-12 d-flex justify-content-center mb-1 ">
        <div class="col-12 col-md-4">
            <input id="barcode" wire:keydown.enter.prevent="ScanCode(document.getElementById('barcode').value, 'code')" type="text" class="form-control text-center" placeholder="Buscar producto">
        </div>
        <div class="col-12 col-md-4">
            <input id="nameSaleProducts" wire:keydown.enter.prevent="ScanCode(document.getElementById('nameSaleProducts').value, 'name')" class="form-control text-center" list="datalistSaleProducts" placeholder="Busca el nombre de un producto..." autocomplete="off">
            <datalist id="datalistSaleProducts">
                @foreach ($products as $product)
                    <option value="{{ $product->name }}">
                @endforeach
            </datalist>
        </div>
    </div>
    <div class="col-12 col-md-8">
        @include('livewire.sales.partials.detail')
    </div>
   
    <div class="col-12 col-md-4">
        @include('livewire.sales.partials.client')
        @include('livewire.sales.partials.total')
    </div>

    <script>
        function foco(){
            document.getElementById("barcode").focus();
        }

        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAGENERARVENTA.svg');
            foco();
        })

        window.addEventListener('resetBarcodeInput', () => {
            document.querySelector('#barcode').value = '';
            document.querySelector('#nameSaleProducts').value = '';
        });

        window.addEventListener('imprimirTicket', () => {
            console.log('debio imprimir');
            // const obtenerListaDeImpresoras = async () => {
            //     return await ConectorPluginV3.obtenerImpresoras();
            // }
            const amongUsComoCadena = `000001111000
                                        000010000100
                                        000100011110
                                        000100100001
                                        011100100001
                                        010100100001
                                        010100100001
                                        010100011110
                                        010100000010
                                        011100000010
                                        000100111010
                                        000100101010
                                        000111101110
                                        000000000000
                                        000000000000
                                        000000000000
                                        111010101110
                                        100010101000
                                        111010101110
                                        001010100010
                                        111011101110
                                        000000000000
                                        000000000000
                                        000000000000`;
            const URLPlugin = "http://localhost:8000";
            const init = async () => {
                const nombreImpresora = 'ECMP2';
                demostrarCapacidades(nombreImpresora);
            }
            const demostrarCapacidades = async (nombreImpresora) => {
                const conector = new ConectorPluginV3(URLPlugin);
                const respuesta = await conector
                    .Iniciar()
                    .DeshabilitarElModoDeCaracteresChinos()
                    .EstablecerAlineacion(ConectorPluginV3.ALINEACION_CENTRO)
                    // .DescargarImagenDeInternetEImprimir("http://assets.stickpng.com/thumbs/587e32259686194a55adab73.png", 0, 216)
                    .Feed(1)
                    .EscribirTexto("Distribuidora ARCOX\n")
                    // .EscribirTexto("Blog de un programador\n")
                    // .TextoSegunPaginaDeCodigos(2, "cp850", "Teléfono: 123456798\n")
                    .EscribirTexto("Fecha y hora: " + (new Intl.DateTimeFormat("es-MX").format(new Date())))
                    .EscribirTexto("\nAtendio: Marco Hernandez\n")
                    .Feed(1)
                    .EstablecerAlineacion(ConectorPluginV3.ALINEACION_IZQUIERDA)
                    .EscribirTexto("____________________\n")
                    .TextoSegunPaginaDeCodigos(2, "cp850", "5 x 10 Coca cola piece\n")
                    .EstablecerAlineacion(ConectorPluginV3.ALINEACION_IZQUIERDA)
                    .EscribirTexto("$50\n")
                    .TextoSegunPaginaDeCodigos(2, "cp850", "5 x 10 Gel Antibacterial\n")
                    .EstablecerAlineacion(ConectorPluginV3.ALINEACION_DERECHA)
                    .EscribirTexto("$50\n")
                    .EscribirTexto("____________________\n")
                    .EscribirTexto("TOTAL: $100\n")
                    .EscribirTexto("____________________\n")
                    .EstablecerAlineacion(ConectorPluginV3.ALINEACION_CENTRO)
                    .HabilitarCaracteresPersonalizados()
                    .DefinirCaracterPersonalizado("$", amongUsComoCadena)
                    .EscribirTexto("En lugar del simbolo de pesos debe aparecer un among us\n")
                    .EscribirTexto("TOTAL: $25\n")
                    .EstablecerEnfatizado(true)
                    .EstablecerTamañoFuente(1, 1)
                    .TextoSegunPaginaDeCodigos(2, "cp850", "¡Gracias por su compra!\n")
                    .Feed(1)
                    // .ImprimirCodigoQr("https://parzibyte.me/blog", 160, ConectorPluginV3.RECUPERACION_QR_MEJOR, ConectorPluginV3.TAMAÑO_IMAGEN_NORMAL)
                    // .Feed(1)
                    // .ImprimirCodigoDeBarrasCode128("parzibyte.me", 80, 192, ConectorPluginV3.TAMAÑO_IMAGEN_NORMAL)
                    // .Feed(1)
                    // .EstablecerTamañoFuente(1, 1)
                    // .EscribirTexto("parzibyte.me\n")
                    // .Feed(3)
                    .Corte(1)
                    .Pulso(48, 60, 120)
                    .imprimirEn(nombreImpresora);
                if (respuesta === true) {
                    alert("Impreso correctamente");
                } else {
                    alert("Error: " + respuesta);
                }
            }
            init();

            console.log('debio terminar');
        });
            
        

        function applyPromotion(detailId) {
            Swal.fire({
                    title: '¿Seguro que desea aplicar esta promoción?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.addPromotion(detailId);
                }
            })
        }

        function saveSale() {
            Swal.fire({
                    title: '¿Desea aplicar la compra?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.saveSale();
                }
            })
        }
    </script>

</div>

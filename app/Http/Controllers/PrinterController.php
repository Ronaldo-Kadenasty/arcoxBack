<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleDetail;
use CustomCapabilityProfile;
use Illuminate\Http\Request;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;
use Throwable;

class PrinterController extends Controller
{   

    public function print() {
        try {
            $sale = Sale::where('id',1)->first();
            $saleDetails  = SaleDetail::with('product')->where('sale_id', $sale->id)->get();
            $total = 0;
            // $printer_name = "EC MP-2";
            $connector = new WindowsPrintConnector("ECMP2");
            $printer = new Printer($connector);

            $printer->text("\n\n");

            /*Alinear a la izquierda para la cantidad y el nombre*/
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("DISTRIBUIDORA ARCOX" . "\n\n");
        
            /*Y a la derecha para el importe*/
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text(date("Y-m-d H:i:s") . "\n\n");

            foreach ($saleDetails as $product) {
                $total = $product->quantity * $product->price;
             
                /*Alinear a la izquierda para la cantidad y el nombre*/
                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text($product->quantity . " x " . $product->product->name . "\n");
             
                /*Y a la derecha para el importe*/
                $printer->setJustification(Printer::JUSTIFY_RIGHT);
                $printer->text(' $' . $total . "\n");

                $printer->text("________________________________" . "\n");
            }

            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text('Total a pagar: $' . $sale->total . "\n\n\n");



            $printer->cut();
            $printer->close();
            // return redirect()->back();
            // dd($sale);

            // $ruta_powershell = 'c:\Windows\System32\WindowsPowerShell\v1.0\powershell.exe'; #Necesitamos el powershell
            // $opciones_para_ejecutar_comando = "-c";#Ejecutamos el powershell y necesitamos el "-c" para decirle que ejecutaremos un comando
            // $espacio = " "; #ayudante para concatenar
            // $comillas = '"'; #ayudante para concatenar
            // $comando = 'get-WmiObject -class Win32_printer |ft name'; #Comando de powershell para obtener lista de impresoras
            // $lista_de_impresoras = array(); #Aquí pondremos las impresoras
            // exec(
            //     $ruta_powershell
            //     . $espacio
            //     . $opciones_para_ejecutar_comando
            //     . $espacio
            //     . $comillas
            //     . $comando
            //     . $comillas,
            //     $resultado,
            //     $codigo_salida);
        
            // if ($codigo_salida === 0) {
            //     if (is_array($resultado)) {
            //         #Omitir los primeros 3 datos del arreglo, pues son el encabezado
            //         for($x = 3; $x < count($resultado); $x++){
            //             $impresora = trim($resultado[$x]);
            //             if (strlen($impresora) > 0) # Ignorar los espacios en blanco o líneas vacías
            //                 array_push($lista_de_impresoras, $impresora);
            //         }
            //     }
            //     echo "<pre>";
            //     print_r($lista_de_impresoras);
            //     echo "</pre>";
            // } else {
            //     echo "Error al ejecutar el comando.";
            // }
        } catch (Throwable $th) {
            dd($th);
        }
       
    }
    
}

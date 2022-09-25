<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // ESTATUS DE USUARIO
        Permission::create([
            'name' => 'Activo', //1
        ]);

        // PRODUCTOS
        Permission::create([
            'name' => 'Ver productos', //2
        ]);
        Permission::create([
            'name' => 'Crear productos', //3
        ]);
        Permission::create([
            'name' => 'Editar productos', //4
        ]);
        Permission::create([
            'name' => 'Eliminar productos', //5
        ]);

        // CATEGORIAS
        Permission::create([
            'name' => 'Ver categorias', //6
        ]);
        Permission::create([
            'name' => 'Crear categorias', //7
        ]);
        Permission::create([
            'name' => 'Editar categorias', //8
        ]);
        Permission::create([
            'name' => 'Eliminar categorias', //9
        ]);
       
        // VENTAS
        Permission::create([
            'name' => 'Venta de productos', //10
        ]);
        Permission::create([
            'name' => 'Historial de ventas', //11
        ]);
        Permission::create([
            'name' => 'Exportar reporte de ventas', //12
        ]);
 
        // UDVS
        Permission::create([
            'name' => 'Ver udvs', //13
        ]);
        Permission::create([
            'name' => 'Crear udvs', //14
        ]);
        Permission::create([
            'name' => 'Editar udvs', //15
        ]);
        Permission::create([
            'name' => 'Eliminar udvs', //16
        ]);
        Permission::create([
            'name' => 'Historial de carga udvs', //17
        ]);


        // CONFIGURACIÓN
        Permission::create([
            'name' => 'Editar configuracion', //18
        ]);

        // MERMAS
        Permission::create([
            'name' => 'Agregar mermas', //19
        ]);

        // PROVEEDORES
        Permission::create([
            'name' => 'Ver proveedores', //20
        ]);
        Permission::create([
            'name' => 'Crear proveedores', //21
        ]);
        Permission::create([
            'name' => 'Editar proveedores', //22
        ]);
        Permission::create([
            'name' => 'Eliminar proveedores', //23
        ]);

        // VENDEDORES
        Permission::create([
            'name' => 'Ver vendedores', //24
        ]);
        Permission::create([
            'name' => 'Crear vendedores', //25
        ]);
        Permission::create([
            'name' => 'Editar vendedores', //26
        ]);
        Permission::create([
            'name' => 'Eliminar vendedores', //27
        ]);

        // CLIENTES
        Permission::create([
            'name' => 'Ver clientes', //28
        ]);
        Permission::create([
            'name' => 'Crear clientes', //29
        ]);
        Permission::create([
            'name' => 'Editar clientes', //30
        ]);
        Permission::create([
            'name' => 'Eliminar clientes', //31
        ]);

        // GERENTES
        Permission::create([
            'name' => 'Ver gerentes', //32
        ]);
        Permission::create([
            'name' => 'Crear gerentes', //33
        ]);
        Permission::create([
            'name' => 'Editar gerentes', //34
        ]);
        Permission::create([
            'name' => 'Eliminar gerentes', //35
        ]);

        // MENU USUARIOS
        Permission::create([
            'name' => 'Menu usuarios', //36
        ]);


        // GASTOS
        Permission::create([
            'name' => 'Ver gastos', //37
        ]);
        Permission::create([
            'name' => 'Crear gastos', //38
        ]);
        Permission::create([
            'name' => 'Editar gastos', //39
        ]);
        Permission::create([
            'name' => 'Eliminar gastos', //40
        ]);

        // PROMOCIONES
        Permission::create([
            'name' => 'Ver promociones', //41
        ]);
        Permission::create([
            'name' => 'Crear promociones', //42
        ]);
        Permission::create([
            'name' => 'Editar promociones', //43
        ]);
        Permission::create([
            'name' => 'Eliminar promociones', //44
        ]);
    }
}

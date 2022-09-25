<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $administrator = Role::create([
            'name' => 'Administrator',
        ]);

        $administrator->syncPermissions([
            //ESTATUS DE USUARIO
            'Activo',

            //PRDUCTOS
            'Ver productos',
            'Crear productos',
            'Editar productos',
            'Eliminar productos',

            // CATEGORIAS
            'Ver categorias',
            'Crear categorias',
            'Editar categorias',
            'Eliminar categorias',

            // VENTAS
            'Venta de productos',
            'Historial de ventas',
            'Exportar reporte de ventas',

            // UDVS
            'Ver udvs',
            'Crear udvs',
            'Editar udvs',
            'Eliminar udvs',
            'Historial de carga udvs',

            // CONFIGURACIÓN
            'Editar configuracion',

            // MERMAS
            'Agregar mermas',

            // PROVEEDORES
            'Ver proveedores',
            'Crear proveedores',
            'Editar proveedores',
            'Eliminar proveedores',

            // VENDEDORES
            'Ver vendedores',
            'Crear vendedores',
            'Editar vendedores',
            'Eliminar vendedores',

            // CLIENTES
            'Ver clientes',
            'Crear clientes',
            'Editar clientes',
            'Eliminar clientes',

            // GERENTES
            'Ver gerentes',
            'Crear gerentes',
            'Editar gerentes', 
            'Eliminar gerentes',

            // MENU USUARIOS
            'Menu usuarios',

            //GASTOS
            'Ver gastos',
            'Crear gastos',
            'Editar gastos',
            'Eliminar gastos',

            //PROMOCIONES
            'Ver promociones',
            'Crear promociones',
            'Editar promociones',
            'Eliminar promociones',

        ]);

        $fake_admin = Role::create([
            'name' => 'Fake Admin',
        ]);

        $fake_admin->syncPermissions([
            //ESTATUS DE USUARIO
            'Activo',

            //PRDUCTOS
            'Ver productos',
            'Crear productos',
            'Editar productos',
            'Eliminar productos',

            // CATEGORIAS
            'Ver categorias',
            'Crear categorias',
            'Editar categorias',
            'Eliminar categorias',

            // VENTAS
            'Venta de productos',
            'Historial de ventas',
            'Exportar reporte de ventas',

            // UDVS
            'Ver udvs',
            'Crear udvs',
            'Editar udvs',
            'Eliminar udvs',
            'Historial de carga udvs',

            // MERMAS
            'Agregar mermas',

            // PROVEEDORES
            'Ver proveedores',
            'Crear proveedores',
            'Editar proveedores',
            'Eliminar proveedores',

            // VENDEDORES
            'Ver vendedores',
            'Crear vendedores',
            'Editar vendedores',
            'Eliminar vendedores',

            // CLIENTES
            'Ver clientes',
            'Crear clientes',
            'Editar clientes',
            'Eliminar clientes',

            // GERENTES
            'Ver gerentes',
            'Crear gerentes',
            'Editar gerentes', 
            'Eliminar gerentes',

            // MENU USUARIOS
            'Menu usuarios',

            //GASTOS
            'Ver gastos',
            'Crear gastos',
            'Editar gastos',
            'Eliminar gastos',

            //PROMOCIONES
            'Ver promociones',
            'Crear promociones',
            'Editar promociones',
            'Eliminar promociones',

        ]);
        
        $general_manager = Role::create([
            'name' => 'General Manager',
        ]);

        $general_manager->syncPermissions([
            //ESTATUS DE USUARIO
            'Activo',

            //PRDUCTOS
            'Ver productos',
            'Crear productos',
            'Editar productos',
            'Eliminar productos',

            // CATEGORIAS
            'Ver categorias',
            'Crear categorias',
            'Editar categorias',
            'Eliminar categorias',

            // VENTAS
            'Venta de productos',
            'Historial de ventas',
            'Exportar reporte de ventas',

            // UDVS
            'Ver udvs',
            'Crear udvs',
            'Editar udvs',
            'Eliminar udvs',
            'Historial de carga udvs',

            // MERMAS
            'Agregar mermas',

            // PROVEEDORES
            'Ver proveedores',
            'Crear proveedores',
            'Editar proveedores',
            'Eliminar proveedores',

            // VENDEDORES
            'Ver vendedores',
            'Crear vendedores',
            'Editar vendedores',
            'Eliminar vendedores',

            // CLIENTES
            'Ver clientes',
            'Crear clientes',
            'Editar clientes',
            'Eliminar clientes',

            // GERENTES
            'Ver gerentes',
            'Crear gerentes',
            'Editar gerentes', 
            'Eliminar gerentes',

            // MENU USUARIOS
            'Menu usuarios',

            //GASTOS
            'Ver gastos',
            'Crear gastos',
            // 'Editar gastos',
            // 'Eliminar gastos',

            //PROMOCIONES
            'Ver promociones',
            'Crear promociones',
            // 'Editar promociones',
            // 'Eliminar promociones',

        ]);

        $seller = Role::create([
            'name' => 'Seller',
        ]);

        $seller->syncPermissions([
            //ESTATUS DE USUARIO
            'Activo',

        ]);

        $client = Role::create([
            'name' => 'Client',
        ]);

       
    }
}

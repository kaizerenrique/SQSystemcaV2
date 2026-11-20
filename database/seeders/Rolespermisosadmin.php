<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class Rolespermisosadmin extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Verificar y crear roles del sistema si no existen
        $admin = Role::firstOrCreate(['name' => 'Administrador']);
        $labor = Role::firstOrCreate(['name' => 'Laboratorio']); 
        $user = Role::firstOrCreate(['name' => 'Usuario']);

        // Crear permisos con verificaciones
        Permission::firstOrCreate(['name' => 'menuAdmin'])->syncRoles([$admin]);
        Permission::firstOrCreate(['name' => 'menuEstadistica'])->syncRoles([$admin]);
        Permission::firstOrCreate(['name' => 'menuConfiguraciones'])->syncRoles([$admin]);
        
        // ✅ NUEVO PERMISO para Laboratorio
        Permission::firstOrCreate(['name' => 'documentoslab'])->syncRoles([$labor]);

        $email = config('seeding.admin.email');
        $password = config('seeding.admin.password');
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || strlen($password) < 16) {
            throw new RuntimeException('Configure INITIAL_ADMIN_EMAIL y un INITIAL_ADMIN_PASSWORD de al menos 16 caracteres antes de sembrar el administrador.');
        }

        $administrador = User::firstOrNew(['email' => $email]);

        if (!$administrador->exists) {
            $administrador->fill([
                'name' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ])->save();

            // Asignar rol
            $administrador->assignRole('Administrador');

            $laboratorio = $administrador->laboratorio()->create([
                'rif' => 'V-123456789-0',
                'nombre' => 'admin'
            ]);

            $laboratorio->telefono()->create([
                'codigo_internacional' => '+58',
                'codigo_operador' => '412',
                'nrotelefono' => '0000000000',
                'whatsapp' => false
            ]);
            
            $this->command->info('Usuario administrador creado exitosamente.');
        } else {
            $this->command->info('El usuario administrador ya existe, se omite la creación.');
            
            if (!$administrador->hasRole('Administrador')) {
                $administrador->assignRole('Administrador');
            }
        }
    }
}

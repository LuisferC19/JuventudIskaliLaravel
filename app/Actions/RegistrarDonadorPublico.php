<?php

namespace App\Actions;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegistrarDonadorPublico
{
    public function ejecutar(array $datos, int $idRol): Usuario
    {
        return DB::transaction(function () use ($datos, $idRol): Usuario {
            $usuario = Usuario::create([
                'id_rol' => $idRol,
                'nombre' => trim((string) ($datos['nombre'] ?? $datos['razon_social'] ?? $datos['nombre_grupo'])),
                'apellido' => trim((string) ($datos['apellido'] ?? '')),
                'email' => $datos['email'],
                'contrasena_hash' => Hash::make($datos['password']),
                'estatus' => Usuario::ESTATUS_PENDIENTE,
                'intentos_fallidos' => 0,
            ]);

            $tipoDonante = match ($datos['tipo_persona']) {
                'fisica' => 'persona',
                'moral' => 'organizacion',
                'grupo' => 'grupo',
                default => throw new \InvalidArgumentException('Tipo de donador no permitido.'),
            };

            $idDonador = DB::table('donadores')->insertGetId([
                'id_usuario' => $usuario->id_usuario,
                'id_nivel' => null,
                'tipo_donante' => $tipoDonante,
                'puntos_acumulados' => 0,
                'email' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
                'activo' => false,
                'created_at' => now(),
            ]);

            match ($datos['tipo_persona']) {
                'fisica' => DB::table('donadores_fisicos')->insert([
                    'id_donador' => $idDonador,
                    'nombre' => trim($datos['nombre']),
                    'apellido' => trim($datos['apellido']),
                    'curp' => $datos['curp'] ?? null,
                    'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                ]),
                'moral' => DB::table('donadores_morales')->insert([
                    'id_donador' => $idDonador,
                    'razon_social' => trim($datos['razon_social']),
                    'rfc' => $datos['rfc'] ?? null,
                    'representante_legal' => $datos['representante_legal'] ?? null,
                    'giro_comercial' => $datos['giro_comercial'] ?? null,
                ]),
                'grupo' => DB::table('donadores_grupos')->insert([
                    'id_donador' => $idDonador,
                    'nombre_grupo' => trim($datos['nombre_grupo']),
                    'representante' => $datos['representante'] ?? null,
                ]),
            };

            return $usuario;
        });
    }
}

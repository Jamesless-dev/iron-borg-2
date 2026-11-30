<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Miembro extends Model
{
    use HasFactory;

    protected $table = 'miembros';
    protected $primaryKey = 'idMiembro';

    protected $fillable = [
        'nombre', 'apellido', 'dni', 'telefono', 'fechaRegistro', 'idUsuarioRegistra'
    ];

    protected $casts = [
        'fechaRegistro' => 'date',
    ];

    /**
     * Búsqueda por DNI, nombre, apellido o código (123 / M-123).
     * - Usa ILIKE en PostgreSQL (LIKE distingue mayúsculas allí).
     * - Escapa %, _ y \ del texto buscado.
     * - Solo compara idMiembro (bigint) cuando el texto es realmente un número,
     *   para no provocar "invalid input syntax for type bigint".
     */
    public function scopeBuscar($query, string $q)
    {
        $q = trim($q);

        $driver  = $query->getModel()->getConnection()->getDriverName();
        $op      = $driver === 'pgsql' ? 'ilike' : 'like';
        $grammar = $query->getQuery()->getGrammar();
        $patron  = '%' . addcslashes($q, '%_\\') . '%';

        $id = null;
        if (preg_match('/^M-?(\d{1,18})$/i', $q, $m) || preg_match('/^(\d{1,18})$/', $q, $m)) {
            $id = (int) $m[1];
        }

        return $query->where(function ($sub) use ($grammar, $op, $patron, $id) {
            foreach (['dni', 'nombre', 'apellido'] as $col) {
                $sub->orWhereRaw($grammar->wrap($col) . " {$op} ? escape '\\'", [$patron]);
            }
            if ($id !== null) {
                $sub->orWhere('idMiembro', $id);
            }
        });
    }

    /**
     * Búsqueda solo por nombre/apellido. Cada palabra debe aparecer en el nombre
     * o en el apellido, así "juan perez" encuentra a Juan Pérez Soto.
     * ILIKE en PostgreSQL, comodines escapados.
     */
    public function scopeBuscarNombre($query, string $texto)
    {
        $driver  = $query->getModel()->getConnection()->getDriverName();
        $op      = $driver === 'pgsql' ? 'ilike' : 'like';
        $grammar = $query->getQuery()->getGrammar();
        $palabras = preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($palabras as $palabra) {
            $patron = '%' . addcslashes($palabra, '%_\\') . '%';
            $query->where(function ($sub) use ($grammar, $op, $patron) {
                $sub->whereRaw($grammar->wrap('nombre') . " {$op} ? escape '\\'", [$patron])
                    ->orWhereRaw($grammar->wrap('apellido') . " {$op} ? escape '\\'", [$patron]);
            });
        }

        return $query;
    }

    // Relaciones
    public function usuarioRegistra()
    {
        return $this->belongsTo(Usuario::class, 'idUsuarioRegistra', 'idUsuario');
    }

    public function membresias()
    {
        return $this->hasMany(Membresia::class, 'idMiembro', 'idMiembro');
    }

    public function membresiaActual()
    {
        return $this->hasOne(Membresia::class, 'idMiembro', 'idMiembro')
                    ->latestOfMany('idMembresia');
    }
}
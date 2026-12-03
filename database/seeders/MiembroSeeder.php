<?php

namespace Database\Seeders;

use App\Models\ComprobantePago;
use App\Models\HistorialCambio;
use App\Models\Membresia;
use App\Models\Miembro;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MiembroSeeder extends Seeder
{
    public function run(): void
    {
        // Si ya hay miembros no se repite, así se puede ejecutar varias veces sin duplicar
        if (Miembro::count() > 0) {
            return;
        }

        $planes   = Plan::all();
        $usuarios = Usuario::pluck('idUsuario');
        $metodos  = ['Efectivo', 'Tarjeta', 'Transferencia'];
        $hoy      = Carbon::today();

        Miembro::factory()->count(50)->create()->each(function ($miembro) use ($planes, $usuarios, $metodos, $hoy) {
            $plan   = $planes->random();
            $inicio = Carbon::parse($miembro->fechaRegistro);
            $fin    = $inicio->copy()->addDays($plan->duracionDias);

            // Cuánto pagó de su plan: todo, la mitad o nada
            $pagado = collect([1, 1, 1, 0.5, 0])->random() * (float) $plan->costo;

            $membresia = Membresia::create([
                'fechaInicio'    => $inicio,
                'fechaFin'       => $fin,
                'costo'          => $plan->costo,
                'saldoPendiente' => round((float) $plan->costo - $pagado, 2),
                'estado'         => $fin->lt($hoy) ? 'Vencida' : 'Activa',
                'idMiembro'      => $miembro->idMiembro,
                'idPlan'         => $plan->idPlan,
            ]);

            HistorialCambio::create([
                'accion'      => 'Creación',
                'valorNuevo'  => 'Activa',
                'fechaHora'   => $inicio->copy()->setTime(9, 0),
                'idMembresia' => $membresia->idMembresia,
                'idUsuario'   => $miembro->idUsuarioRegistra,
            ]);

            if ($pagado <= 0) {
                return;
            }

            // El pago se divide en 1 o 2 cobros
            $cobros = $pagado >= (float) $plan->costo && rand(0, 1) ? [$pagado / 2, $pagado / 2] : [$pagado];

            foreach ($cobros as $monto) {
                $pago = Pago::create([
                    'monto'             => round($monto, 2),
                    'metodoPago'        => $metodos[array_rand($metodos)],
                    'fechaPago'         => $inicio->copy()->addDays(rand(0, 5))->setTime(rand(8, 20), rand(0, 59)),
                    'idMembresia'       => $membresia->idMembresia,
                    'idUsuarioRegistra' => $usuarios->random(),
                ]);

                ComprobantePago::create([
                    'numero'       => str_pad((string) $pago->idPago, 6, '0', STR_PAD_LEFT),
                    'fechaEmision' => $pago->fechaPago,
                    'monto'        => $pago->monto,
                    'idPago'       => $pago->idPago,
                ]);
            }
        });
    }
}

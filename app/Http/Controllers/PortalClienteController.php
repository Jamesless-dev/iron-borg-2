<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Membresia;
use App\Models\Miembro;
use App\Models\Plan;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Vista pública para el cliente del gimnasio: con su DNI consulta el estado de
 * su membresía. Solo expone datos mínimos (nombre de pila, plan, fechas, saldo,
 * visitas); nunca apellido, DNI, teléfono ni datos de otros miembros.
 */
class PortalClienteController extends Controller
{
    public function index()
    {
        return view('portal.index', ['datos' => null]);
    }

    public function consultar(Request $request)
    {
        $request->validate([
            'dni' => ['required', 'digits:8'],
        ], [
            'dni.required' => 'Ingrese su DNI.',
            'dni.digits'   => 'El DNI debe tener 8 dígitos numéricos.',
        ]);

        $miembro = Miembro::where('dni', $request->dni)->first();

        if (!$miembro) {
            return back()->withInput()->withErrors([
                'dni' => 'No encontramos ningún miembro con ese DNI. Consulte en recepción.',
            ]);
        }

        return view('portal.index', ['datos' => $this->armarDatos($miembro)]);
    }

    private function armarDatos(Miembro $miembro): array
    {
        $hoy = Carbon::today();

        $membresia = Membresia::with('plan')
            ->where('idMiembro', $miembro->idMiembro)
            ->orderByDesc('idMembresia')
            ->first();

        $estado = null;
        $dias = null;
        if ($membresia) {
            // Estado mostrado según la fecha real (sin modificar nada en la BD)
            $estado = $membresia->estado;
            if ($estado === 'Activa' && $membresia->fechaFin->lt($hoy)) {
                $estado = 'Vencida';
            }
            $dias = $estado === 'Activa'
                ? max(0, (int) $hoy->diffInDays($membresia->fechaFin, false))
                : 0;
        }

        $idsMembresias = Membresia::where('idMiembro', $miembro->idMiembro)->pluck('idMembresia');

        $visitasMes = Asistencia::whereIn('idMembresia', $idsMembresias)
            ->whereBetween('fechaHoraIngreso', [$hoy->copy()->startOfMonth(), $hoy->copy()->endOfMonth()])
            ->count();

        $ultimasVisitas = Asistencia::whereIn('idMembresia', $idsMembresias)
            ->orderByDesc('fechaHoraIngreso')
            ->limit(5)
            ->get()
            ->map(fn ($a) => [
                'fecha'   => $a->fechaHoraIngreso->format('d/m/Y'),
                'ingreso' => $a->fechaHoraIngreso->format('H:i'),
                'salida'  => $a->fechaHoraFin?->format('H:i'),
            ]);

        return [
            // Solo el nombre de pila
            'nombre'    => explode(' ', trim($miembro->nombre))[0],
            'codigo'    => 'M-' . str_pad($miembro->idMiembro, 4, '0', STR_PAD_LEFT),
            'membresia' => $membresia ? [
                'plan'      => $membresia->plan->nombre ?? '—',
                'inicio'    => $membresia->fechaInicio->format('d/m/Y'),
                'fin'       => $membresia->fechaFin->format('d/m/Y'),
                'estado'    => $estado,
                'dias'      => $dias,
                'porVencer' => $estado === 'Activa' && $dias <= 7,
                'saldo'     => (float) $membresia->saldoPendiente,
            ] : null,
            'visitasMes'     => $visitasMes,
            'ultimasVisitas' => $ultimasVisitas,
            'planes'         => Plan::where('activo', true)->orderBy('duracionDias')->get(),
        ];
    }
}

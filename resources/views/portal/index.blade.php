<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Iron-Borg | Mi membresía</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f4f5f9; min-height: 100vh; }
        .hero { background: #000; color: #fff; padding: 2.2rem 1rem 3.5rem; text-align: center; }
        .hero .logo { font-size: 2.2rem; font-weight: 800; letter-spacing: 4px; }
        .hero .logo span { background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .hero p { color: #aaa; margin: .4rem 0 0; }
        .wrap { max-width: 680px; margin: -2.2rem auto 2rem; padding: 0 1rem; }
        .cardx { background: #fff; border-radius: 16px; box-shadow: 0 4px 18px rgba(0,0,0,.07); padding: 1.4rem; margin-bottom: 1rem; }
        .btn-grad { background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); border: none; color: #fff; font-weight: 600; border-radius: 10px; }
        .btn-grad:hover { color: #fff; opacity: .92; }
        .label { font-size: .75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .5px; }
        .value { font-weight: 700; font-size: 1.1rem; }
        .dias { font-size: 2.6rem; font-weight: 800; line-height: 1; }
        .plan-item { display: flex; justify-content: space-between; padding: .55rem 0; border-bottom: 1px solid #eee; }
        .plan-item:last-child { border-bottom: 0; }
    </style>
</head>
<body>
    <div class="hero">
        <div class="logo">IRON<span>-BORG</span></div>
        <p>Consulta el estado de tu membresía</p>
    </div>

    <div class="wrap">
        {{-- Formulario --}}
        <div class="cardx">
            <form method="POST" action="{{ route('portal.consultar') }}" autocomplete="off">
                @csrf
                <label for="dni" class="form-label fw-semibold">Ingresa tu DNI</label>
                <div class="d-flex gap-2">
                    <input type="text" id="dni" name="dni" inputmode="numeric" maxlength="8" pattern="\d{8}"
                           class="form-control form-control-lg @error('dni') is-invalid @enderror"
                           placeholder="8 dígitos" value="{{ old('dni') }}" required autofocus>
                    <button type="submit" class="btn btn-grad px-4">Consultar</button>
                </div>
                @error('dni')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </form>
        </div>

        @isset($datos)
            @php $m = $datos['membresia']; @endphp

            <div class="cardx">
                <h4 class="fw-bold mb-0">¡Hola, {{ $datos['nombre'] }}!</h4>
                <div class="text-muted small">Código de miembro {{ $datos['codigo'] }}</div>
            </div>

            @if($m)
                {{-- Estado de la membresía --}}
                <div class="cardx">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="label">Plan</div>
                            <div class="value">{{ $m['plan'] }}</div>
                        </div>
                        @if($m['estado'] === 'Activa')
                            <span class="badge bg-success fs-6">Activa</span>
                        @elseif($m['estado'] === 'Vencida')
                            <span class="badge bg-warning text-dark fs-6">Vencida</span>
                        @else
                            <span class="badge bg-danger fs-6">Cancelada</span>
                        @endif
                    </div>

                    <div class="row g-3">
                        <div class="col-6"><div class="label">Inicio</div><div class="value">{{ $m['inicio'] }}</div></div>
                        <div class="col-6"><div class="label">Vence</div><div class="value">{{ $m['fin'] }}</div></div>
                    </div>

                    @if($m['estado'] === 'Activa')
                        <hr>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="dias">{{ $m['dias'] }}</span>
                            <span class="text-muted">día(s) restante(s)</span>
                        </div>
                    @endif

                    @if($m['porVencer'])
                        <div class="alert alert-warning mt-3 mb-0 small">
                            Tu membresía vence pronto. Acércate a recepción para renovarla.
                        </div>
                    @elseif($m['estado'] === 'Vencida')
                        <div class="alert alert-warning mt-3 mb-0 small">
                            Tu membresía venció. Acércate a recepción para renovarla.
                        </div>
                    @elseif($m['estado'] === 'Cancelada')
                        <div class="alert alert-secondary mt-3 mb-0 small">
                            Tu membresía fue cancelada. Consulta en recepción.
                        </div>
                    @endif

                    @if($m['saldo'] > 0)
                        <div class="alert alert-danger mt-3 mb-0 small">
                            Tienes un saldo pendiente de <strong>S/ {{ number_format($m['saldo'], 2) }}</strong>.
                            Puedes cancelarlo en recepción.
                        </div>
                    @endif
                </div>
            @else
                <div class="cardx">
                    <div class="alert alert-secondary mb-0">Aún no tienes una membresía registrada. Consulta en recepción.</div>
                </div>
            @endif

            {{-- Asistencia --}}
            <div class="cardx">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0">Mis visitas</h6>
                    <span class="badge bg-dark">{{ $datos['visitasMes'] }} este mes</span>
                </div>
                @forelse($datos['ultimasVisitas'] as $v)
                    <div class="plan-item">
                        <span>{{ $v['fecha'] }}</span>
                        <span class="text-muted">{{ $v['ingreso'] }}{{ $v['salida'] ? ' – ' . $v['salida'] : '' }}</span>
                    </div>
                @empty
                    <div class="text-muted small">Aún no registras visitas.</div>
                @endforelse
            </div>

            {{-- Planes --}}
            @if($datos['planes']->isNotEmpty())
                <div class="cardx">
                    <h6 class="fw-bold mb-2">Nuestros planes</h6>
                    @foreach($datos['planes'] as $p)
                        <div class="plan-item">
                            <span>{{ $p->nombre }} <span class="text-muted small">· {{ $p->duracionDias }} días</span></span>
                            <strong>S/ {{ number_format($p->costo, 2) }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif
        @endisset

    </div>
</body>
</html>

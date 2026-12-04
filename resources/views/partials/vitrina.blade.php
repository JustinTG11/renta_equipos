{{-- Carrusel del login y el registro: un equipo por categoría. Variable: $vitrina (equipos con foto) --}}
@php($total = $vitrina->count())
<div class="vitrina" id="vitrina">
    <div class="vitrina-escena">
        @foreach ($vitrina as $e)
            @php($estilo = $e->categoria->estilo())
            {{-- Lugar inicial; el script de abajo usa la misma regla --}}
            <figure class="vitrina-carta cat-{{ $estilo['color'] }}" data-lugar="{{ match (true) { $loop->first => 'centro', $loop->index === 1 => 'derecha', $loop->last => 'izquierda', default => 'atras' } }}" @if (! $loop->first) aria-hidden="true" @endif>
                <div class="vitrina-foto"><img src="{{ $e->imagenUrl() }}" alt=""></div>
                <figcaption>
                    <span class="vitrina-categoria"><x-icono :nombre="$estilo['icono']" tam="14" /> {{ $e->categoria->nombre }}</span>
                    <strong>{{ $e->nombre }}</strong>
                    <span class="vitrina-precio"><b>S/ {{ number_format((float) $e->tarifa_diaria, 2) }}</b> por día</span>
                </figcaption>
            </figure>
        @endforeach
    </div>
    @if ($total > 1)
        <div class="vitrina-controles" hidden>
            @foreach ($vitrina as $e)
                <button type="button" class="vitrina-punto" aria-label="Ver {{ $e->nombre }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"></button>
            @endforeach
            <button type="button" class="vitrina-pausa" aria-label="Pausar las fotos">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path class="pausa" d="M6 4h4v16H6zM14 4h4v16h-4z"/><path class="seguir" d="M7 4l13 8-13 8z"/></svg>
            </button>
        </div>
    @endif
</div>
@if ($total > 1)
<script>
(() => {
    const caja = document.getElementById('vitrina');
    const cartas = [...caja.querySelectorAll('.vitrina-carta')];
    const puntos = [...caja.querySelectorAll('.vitrina-punto')];
    const pausa = caja.querySelector('.vitrina-pausa');
    const n = cartas.length;
    let actual = 0, reloj = null;

    const mostrar = (nueva) => {
        actual = nueva;
        cartas.forEach((carta, i) => {
            const d = (i - nueva + n) % n;
            carta.dataset.lugar = d === 0 ? 'centro' : d === 1 ? 'derecha' : d === n - 1 ? 'izquierda' : 'atras';
            d === 0 ? carta.removeAttribute('aria-hidden') : carta.setAttribute('aria-hidden', 'true');
        });
        puntos.forEach((p, i) => p.setAttribute('aria-pressed', i === nueva));
    };
    const mover = (si) => {
        clearInterval(reloj);
        reloj = si ? setInterval(() => mostrar((actual + 1) % n), 3500) : null;
        caja.closest('.panel-bienvenida').classList.toggle('en-pausa', !si);
        pausa.setAttribute('aria-label', si ? 'Pausar las fotos' : 'Mover las fotos');
    };

    // Al elegir un equipo, se queda quieto
    [cartas, puntos].forEach((lista) => lista.forEach((e, i) => e.addEventListener('click', () => { mostrar(i); mover(false); })));
    pausa.addEventListener('click', () => mover(!reloj));
    caja.querySelector('.vitrina-controles').hidden = false;
    // Si la persona pidió menos movimiento en su equipo, empieza en pausa
    mover(!matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
</script>
@endif

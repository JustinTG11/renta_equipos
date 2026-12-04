{{-- Fotos animadas del login y el registro: una por categoría. Variable: $vitrina (equipos con foto) --}}
<div class="vitrina" id="vitrina">
    <div class="vitrina-marco">
        @foreach ($vitrina as $e)
            <figure @class(['vitrina-foto', 'activa' => $loop->first]) @if (! $loop->first) aria-hidden="true" @endif>
                <img src="{{ $e->imagenUrl() }}" alt="{{ $e->nombre }}">
                <figcaption>{{ $e->nombre }}<b>S/ {{ number_format((float) $e->tarifa_diaria, 2) }} por día</b></figcaption>
            </figure>
        @endforeach
        @if ($vitrina->count() > 1)
            <button type="button" class="vitrina-pausa" aria-label="Pausar las fotos" hidden>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path class="pausa" d="M6 4h4v16H6zM14 4h4v16h-4z"/><path class="seguir" d="M7 4l13 8-13 8z"/></svg>
            </button>
        @endif
    </div>
</div>
<div class="burbujas" id="vitrina-categorias">
    @foreach ($vitrina as $e)
        <button type="button" class="burbuja" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Ver foto de {{ $e->categoria->nombre }}">
            <x-icono :nombre="$e->categoria->estilo()['icono']" /> {{ $e->categoria->nombre }}
        </button>
    @endforeach
</div>
<script>
(() => {
    const caja = document.getElementById('vitrina');
    const fotos = [...caja.querySelectorAll('.vitrina-foto')];
    const botones = [...document.querySelectorAll('#vitrina-categorias button')];
    const pausa = caja.querySelector('.vitrina-pausa');
    let actual = 0, reloj = null;

    const mostrar = (n) => {
        actual = n;
        fotos.forEach((f, i) => { f.classList.toggle('activa', i === n); f.toggleAttribute('aria-hidden', false); if (i !== n) f.setAttribute('aria-hidden', 'true'); });
        botones.forEach((b, i) => b.setAttribute('aria-pressed', i === n));
    };
    const mover = (si) => {
        clearInterval(reloj);
        reloj = si ? setInterval(() => mostrar((actual + 1) % fotos.length), 4000) : null;
        caja.classList.toggle('en-pausa', !si);
        pausa?.setAttribute('aria-label', si ? 'Pausar las fotos' : 'Mover las fotos');
    };

    // Al elegir una categoría, su foto se queda quieta
    botones.forEach((b, i) => b.addEventListener('click', () => { mostrar(i); mover(false); }));
    if (!pausa) return;
    pausa.hidden = false;
    pausa.addEventListener('click', () => mover(!reloj));
    // Si la persona pidió menos movimiento en su equipo, empieza en pausa
    mover(!matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
</script>

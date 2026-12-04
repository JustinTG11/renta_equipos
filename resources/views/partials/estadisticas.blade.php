{{-- Tarjetas con números del dashboard. Variable: $tarjetas --}}
<div class="estadisticas">
    @foreach ($tarjetas as $t)
        <div class="tarjeta estadistica">
            <span class="chip-icono {{ $t['color'] }}"><x-icono :nombre="$t['icono']" tam="24" /></span>
            <div>
                <div class="valor">{{ $t['valor'] }}</div>
                <div class="texto">{{ $t['texto'] }}</div>
            </div>
        </div>
    @endforeach
</div>

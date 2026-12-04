@if (session('ok'))
    <div class="aviso ok" role="status"><x-icono nombre="check" /> <div>{{ session('ok') }}</div></div>
@endif
@if (session('error'))
    <div class="aviso error" role="alert"><x-icono nombre="alerta" /> <div>{{ session('error') }}</div></div>
@endif
@if ($errors->any())
    <div class="aviso error" role="alert">
        <x-icono nombre="alerta" />
        <div>
            Revisa los datos del formulario:
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

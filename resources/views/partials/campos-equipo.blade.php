{{-- Campos de registrar y editar equipo. $equipo es null al registrar. --}}
<div class="campo">
    <label for="nombre">Nombre</label>
    <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $equipo?->nombre) }}" required>
</div>
<div class="campo">
    <label for="categoria_id">Categoría</label>
    <select id="categoria_id" name="categoria_id" required>
        @foreach ($categorias as $c)
            <option value="{{ $c->id }}" @selected(old('categoria_id', $equipo?->categoria_id) == $c->id)>{{ $c->nombre }}</option>
        @endforeach
    </select>
</div>
<div class="campo">
    <label for="marca">Marca</label>
    <input type="text" id="marca" name="marca" value="{{ old('marca', $equipo?->marca) }}" required>
</div>
<div class="campo">
    <label for="modelo">Modelo</label>
    <input type="text" id="modelo" name="modelo" value="{{ old('modelo', $equipo?->modelo) }}">
</div>
<div class="campo">
    <label for="numero_serie">N.º de serie</label>
    <input type="text" id="numero_serie" name="numero_serie" value="{{ old('numero_serie', $equipo?->numero_serie) }}" required>
</div>
<div class="campo">
    <label for="tarifa_diaria">Tarifa diaria (S/)</label>
    <input type="number" id="tarifa_diaria" name="tarifa_diaria" step="0.01" min="1" value="{{ old('tarifa_diaria', $equipo?->tarifa_diaria) }}" required>
</div>
<div class="campo">
    <label for="monto_deposito">Depósito (S/)</label>
    <input type="number" id="monto_deposito" name="monto_deposito" step="0.01" min="0" value="{{ old('monto_deposito', $equipo?->monto_deposito) }}" required>
</div>
<div class="campo">
    <label for="valor_reposicion">Valor de reposición (S/)</label>
    <input type="number" id="valor_reposicion" name="valor_reposicion" step="0.01" min="1" value="{{ old('valor_reposicion', $equipo?->valor_reposicion) }}" required>
</div>

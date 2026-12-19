<table class="inventory-movements-table">
  <thead>
    <tr>
      <th>Movimiento</th>
      <th>Tipo de bien</th>
      <th class="col-nowrap">Cantidad</th>
      <th>Anterior → Posterior</th>
      <th>Referencia / motivo</th>
      <th>Usuario</th>
      <th class="col-nowrap">Fecha</th>
      @if ($historial && usuarioPuede('inventario', 'editar'))
        <th>Acciones</th>
      @endif
    </tr>
  </thead>
  <tbody>
    @forelse ($movimientos as $movimiento)
      @php
        $tipoMovimiento = strtolower((string) $movimiento->tipo_movimiento);
        $signoMovimiento = $tipoMovimiento === 'entrada' ? '+' : ($tipoMovimiento === 'salida' ? '−' : '');
      @endphp
      <tr>
        <td>
          <span class="movement-type movement-type--{{ $tipoMovimiento }}">
            @if ($tipoMovimiento === 'entrada')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5m-7 7 7-7 7 7"/></svg>
            @elseif ($tipoMovimiento === 'salida')
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14m7-7-7 7-7-7"/></svg>
            @else
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v18m9-9H3"/></svg>
            @endif
            {{ ucfirst($tipoMovimiento) }}
          </span>
        </td>
        <td class="col-texto">{{ $movimiento->tipo_bien }}</td>
        <td class="col-nowrap"><strong class="movement-quantity movement-quantity--{{ $tipoMovimiento }}">{{ $signoMovimiento }}{{ number_format(abs((float) $movimiento->cantidad), 2) }}</strong> {{ $movimiento->unidad_medida }}</td>
        <td>
          <span class="movement-balance">
            {{ number_format((float) $movimiento->cantidad_anterior, 2) }}
            <span aria-hidden="true">→</span>
            {{ number_format((float) $movimiento->cantidad_posterior, 2) }}
          </span>
        </td>
        <td class="col-texto">
          <div class="movement-reference">{{ ucfirst(str_replace('_', ' ', $movimiento->tipo_referencia)) }}{{ $movimiento->id_referencia !== null ? ' #' . $movimiento->id_referencia : '' }}</div>
          <div class="movement-motive">{{ $movimiento->motivo ?: '—' }}</div>
        </td>
        <td>{{ $movimiento->usuario ?: '—' }}</td>
        <td class="col-nowrap">{{ $movimiento->fecha }}</td>
        @if ($historial && usuarioPuede('inventario', 'editar'))
          <td>
            @if ($movimiento->puede_revertirse_ajuste)
              <form method="POST" action="{{ route('inventario.revertirAjuste') }}"
                    onsubmit="return confirm('Esto registrará un movimiento compensatorio para revertir el ajuste más reciente. ¿Deseas continuar?');">
                @csrf
                <input type="hidden" name="id_tipo_bien" value="{{ $movimiento->id_tipo_bien }}">
                <button type="submit" class="btn btn-secondary btn-sm">Revertir ajuste</button>
              </form>
            @endif
          </td>
        @endif
      </tr>
    @empty
      <tr><td colspan="{{ $historial && usuarioPuede('inventario', 'editar') ? 8 : 7 }}" style="text-align:center;color:var(--muted);">No hay movimientos registrados.</td></tr>
    @endforelse
  </tbody>
</table>

<?php
// ============================================================
// ARCHIVO: farmacia/modules/reportes/index.php
// MÓDULO:  Reportes (tabs: Costos de Compras | Ventas | Inventario | Caja)
// ============================================================

require_once '../../config/database.php';

$base_path      = '../../';
$required_roles = ['admin', 'gerente'];
$current_module = 'reportes';
$current_page   = 'reportes';
$page_title     = 'Reportes — Gravity';
$breadcrumb     = '<strong>Reportes</strong>';

include '../../includes/header.php';
?>

<style>
.rep-tabs {
    display: flex;
    gap: 6px;
    margin-bottom: 20px;
    background: var(--surface-2);
    border-radius: var(--radius);
    padding: 5px;
    width: fit-content;
    flex-wrap: wrap;
}
.rep-tab {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 8px 20px;
    border: none;
    border-radius: calc(var(--radius) - 2px);
    background: transparent;
    color: var(--text-muted);
    font-size: .88rem;
    font-weight: 500;
    cursor: pointer;
    transition: background .15s, color .15s;
    white-space: nowrap;
}
.rep-tab:hover { background: var(--surface); color: var(--text); }
.rep-tab.active { background: var(--primary); color: #fff; }
.rep-pane { }
@media (max-width: 640px) {
    .rep-tabs { width: 100%; }
}

/* Sesiones de caja: filas con color y aspecto seleccionable.
   Acento izquierdo verde = abierta, rojo = cerrada (vars del sistema). */
#se-tabla-body tr {
    cursor: pointer;
    transition: background .13s ease, box-shadow .13s ease;
}
#se-tabla-body tr.se-abierta { box-shadow: inset 3px 0 0 var(--success); }
#se-tabla-body tr.se-cerrada { box-shadow: inset 3px 0 0 var(--danger); }
#se-tabla-body tr.se-abierta:hover {
    background: var(--success-light);
    box-shadow: inset 3px 0 0 var(--success);
}
#se-tabla-body tr.se-cerrada:hover {
    background: var(--danger-light);
    box-shadow: inset 3px 0 0 var(--danger);
}
#se-tabla-body tr .se-chevron { opacity: .35; transition: opacity .13s ease; }
#se-tabla-body tr:hover .se-chevron { opacity: 1; }

/* Paginación (Stock Paralizado y Sesiones) -- mismo patrón que
   modules/inventario/index.php, no es un estilo global compartido. */
#pz-pagination, #se-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 12px 16px;
    border-top: 1px solid var(--border);
    flex-wrap: wrap;
}
.pg-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 8px;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--surface);
    color: var(--text);
    font-size: .82rem;
    font-weight: 500;
    cursor: pointer;
    transition: background .13s, color .13s, border-color .13s;
    line-height: 1;
}
.pg-btn:hover:not(:disabled) { background: var(--surface-2); border-color: var(--primary); color: var(--primary); }
.pg-btn.active { background: var(--primary); border-color: var(--primary); color: #fff; font-weight: 700; }
.pg-btn:disabled { opacity: .4; cursor: default; }
.pg-ellipsis { display: inline-flex; align-items: center; justify-content: center; min-width: 24px; height: 34px; color: var(--text-muted); font-size: .82rem; }
</style>

<div class="page-header">
    <div>
        <div class="page-title"><i class="fas fa-chart-pie" style="color:var(--primary);margin-right:8px"></i>Reportes</div>
        <div class="page-subtitle">Costos, ventas, inventario y caja — filtra y exporta</div>
    </div>
</div>

<div class="rep-tabs">
    <button class="rep-tab active" id="rep-tab-btn-costos" onclick="repSwitchTab('costos')">
        <i class="fas fa-truck-loading"></i> Costos de Compras
    </button>
    <button class="rep-tab" id="rep-tab-btn-ventas" onclick="repSwitchTab('ventas')">
        <i class="fas fa-cash-register"></i> Ventas
    </button>
    <button class="rep-tab" id="rep-tab-btn-sesiones" onclick="repSwitchTab('sesiones')">
        <i class="fas fa-door-open"></i> Sesiones de caja
    </button>
    <button class="rep-tab" id="rep-tab-btn-inventario" onclick="repSwitchTab('inventario')">
        <i class="fas fa-boxes"></i> Inventario
    </button>
    <button class="rep-tab" id="rep-tab-btn-caja" onclick="repSwitchTab('caja')">
        <i class="fas fa-cash-register"></i> Caja
    </button>
    <button class="rep-tab" id="rep-tab-btn-productos" onclick="repSwitchTab('productos')">
        <i class="fas fa-ranking-star"></i> Productos
    </button>
    <button class="rep-tab" id="rep-tab-btn-anulaciones" onclick="repSwitchTab('anulaciones')">
        <i class="fas fa-ban"></i> Anulaciones
    </button>
    <button class="rep-tab" id="rep-tab-btn-paralizado" onclick="repSwitchTab('paralizado')">
        <i class="fas fa-snowflake"></i> Stock Paralizado
    </button>
    <!-- ============================================================
         PESTAÑA "AUDITORÍA" (OCULTA a propósito) — herramienta para exportar un
         Excel de Ingresos/Salidas/Ventas día por día, con PILSEN en amarillo y
         saldo corrido, para investigar descuadres de stock.
         Sigue TODO activo: el pane (#rep-pane-audpilsen), el JS (apDescargar) y el
         backend (modules/reportes/api.php -> acción 'auditoria_pilsen_exportar').
         Para volver a mostrarla en futuras auditorías, solo DESCOMENTA este botón.
         ============================================================ -->
    <!--
    <button class="rep-tab" id="rep-tab-btn-audpilsen" onclick="repSwitchTab('audpilsen')">
        <i class="fas fa-file-excel"></i> Auditoría
    </button>
    -->
</div>

<!-- ============================================================
     PANE: COSTOS DE COMPRAS
     ============================================================ -->
<div id="rep-pane-costos" class="rep-pane">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="cc-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="cc-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:180px">
                <label class="form-label">Proveedor</label>
                <select id="cc-proveedor" class="form-control">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:160px">
                <label class="form-label">Estado</label>
                <select id="cc-estado" class="form-control">
                    <option value="">Todos</option>
                    <option value="borrador">Borrador</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="aprobada">Aprobada</option>
                    <option value="recibida">Recibida</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="ccBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cc','hoy')">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cc','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cc','mes')">Este mes</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cc','mes_ant')">Mes anterior</button>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4" id="cc-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-file-invoice"></i></div><div><div class="stat-value" id="cc-st-ordenes">—</div><div class="stat-label">Órdenes</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon green"><i class="fas fa-coins"></i></div><div><div class="stat-value" id="cc-st-subtotal">—</div><div class="stat-label">Subtotal</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-shipping-fast"></i></div><div><div class="stat-value" id="cc-st-envio">—</div><div class="stat-label">Costo de envío</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-receipt"></i></div><div><div class="stat-value" id="cc-st-total">—</div><div class="stat-label">Total general</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Detalle de órdenes de compra</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <span style="font-size:.82rem;color:var(--text-muted)" id="cc-result-count">—</span>
                <button class="btn btn-success btn-sm" onclick="ccExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>N° Orden</th><th>Fecha</th><th>Proveedor</th><th>Estado</th>
                    <th class="text-right">Subtotal</th><th class="text-right">IGV</th>
                    <th class="text-right">Envío</th><th class="text-right">Total</th>
                </tr></thead>
                <tbody id="cc-tabla-body">
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-costos -->


<!-- ============================================================
     PANE: VENTAS
     ============================================================ -->
<div id="rep-pane-ventas" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="vt-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="vt-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:160px">
                <label class="form-label">Agrupar por</label>
                <select id="vt-agrupar" class="form-control">
                    <option value="vendedor">Vendedor</option>
                    <option value="dia">Día</option>
                    <option value="comprobante">Tipo de comprobante</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="vtBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('vt','hoy')">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('vt','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('vt','mes')">Este mes</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('vt','mes_ant')">Mes anterior</button>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4" id="vt-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-receipt"></i></div><div><div class="stat-value" id="vt-st-ventas">—</div><div class="stat-label">Ventas</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon green"><i class="fas fa-sack-dollar"></i></div><div><div class="stat-value" id="vt-st-ingresos">—</div><div class="stat-label">Ingresos</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-tag"></i></div><div><div class="stat-value" id="vt-st-ticket">—</div><div class="stat-label">Ticket promedio</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-ban"></i></div><div><div class="stat-value" id="vt-st-anuladas">—</div><div class="stat-label">Anuladas</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title" id="vt-tabla-titulo">Ventas por vendedor</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <button class="btn btn-success btn-sm" onclick="vtExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th id="vt-th-etiqueta">Vendedor</th>
                    <th class="text-right">N° Ventas</th><th class="text-right">Ingresos</th>
                    <th class="text-right">IGV</th><th class="text-right">Ticket promedio</th>
                    <th class="text-right">% Participación</th><th class="text-right">vs Promedio</th>
                    <th class="text-right">Anuladas</th>
                </tr></thead>
                <tbody id="vt-tabla-body">
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-ventas -->


<!-- ============================================================
     PANE: SESIONES DE CAJA (apertura -> cierre)
     ============================================================ -->
<div id="rep-pane-sesiones" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="se-desde" class="form-control" value="<?= date('Y-m-d', strtotime('-6 days')) ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="se-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <button class="btn btn-primary" onclick="seBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="seSetDia(0)">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="seSetDia(1)">Ayer</button>
                <button class="btn btn-ghost btn-sm" onclick="seSetDia(2)">Antes de ayer</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('se','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('se','mes')">Este mes</button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Sesiones de caja <span id="se-rango-label" style="font-weight:500;font-size:.82rem;color:var(--text-muted)">— últimos 7 días</span></div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-left:auto">Clic en una sesión para ver sus ventas</div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>ID de caja</th>
                    <th>Caja</th>
                    <th>Apertura</th>
                    <th>Cierre</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right">N° Ventas</th>
                    <th class="text-right">Ingresos</th>
                </tr></thead>
                <tbody id="se-tabla-body">
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
        <div id="se-pagination"></div>
    </div>

</div><!-- /rep-pane-sesiones -->


<!-- ============================================================
     PANE: INVENTARIO (Valorización)
     ============================================================ -->
<div id="rep-pane-inventario" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:180px">
                <label class="form-label">Buscar</label>
                <input type="text" id="inv-q" class="form-control" placeholder="Nombre o código...">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:160px">
                <label class="form-label">Categoría</label>
                <select id="inv-categoria" class="form-control">
                    <option value="">Todas</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Estado</label>
                <select id="inv-solo-activos" class="form-control">
                    <option value="1">Solo activos</option>
                    <option value="0">Todos</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px">
                <label class="form-label" title="Ventana usada para calcular la velocidad de venta diaria">Días de venta a considerar</label>
                <input type="number" id="inv-dias-venta" class="form-control" value="30" min="7" max="365">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:190px">
                <label class="form-label">Orden</label>
                <select id="inv-orden" class="form-control">
                    <option value="valor_desc">Mayor valor en inventario</option>
                    <option value="valor_asc">Menor valor en inventario</option>
                    <option value="cobertura_asc">Menor días de cobertura (más urgente)</option>
                    <option value="cobertura_desc">Mayor días de cobertura</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="invBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4" id="inv-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-boxes"></i></div><div><div class="stat-value" id="inv-st-productos">—</div><div class="stat-label">Productos</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon green"><i class="fas fa-coins"></i></div><div><div class="stat-value" id="inv-st-valor-compra">—</div><div class="stat-label">Valor (costo)</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-sack-dollar"></i></div><div><div class="stat-value" id="inv-st-valor-venta">—</div><div class="stat-label">Valor (venta)</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-triangle-exclamation"></i></div><div><div class="stat-value" id="inv-st-alertas">—</div><div class="stat-label">Agotados / stock bajo</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-hourglass-half"></i></div><div><div class="stat-value" id="inv-st-riesgo">—</div><div class="stat-label">En riesgo de quiebre (≤7 días)</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Valorización por producto</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <span style="font-size:.82rem;color:var(--text-muted)" id="inv-result-count">—</span>
                <button class="btn btn-outline btn-sm" onclick="invExportarNombreStock()">
                    <i class="fas fa-file-excel"></i> Solo nombre y stock
                </button>
                <button class="btn btn-success btn-sm" onclick="invExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>Código</th><th>Producto</th><th>Categoría</th>
                    <th class="text-right">Stock</th><th class="text-right">P. Compra</th>
                    <th class="text-right">P. Venta</th><th class="text-right">Valor Inventario</th>
                    <th class="text-right">Vendido (periodo)</th><th class="text-right">Días Cobertura</th>
                </tr></thead>
                <tbody id="inv-tabla-body">
                    <tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-inventario -->


<!-- ============================================================
     PANE: CAJA (Movimientos)
     ============================================================ -->
<div id="rep-pane-caja" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="cj-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="cj-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px">
                <label class="form-label">Tipo</label>
                <select id="cj-tipo" class="form-control">
                    <option value="">Todos</option>
                    <option value="ingreso">Ingreso</option>
                    <option value="egreso">Egreso</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="cjBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cj','hoy')">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cj','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cj','mes')">Este mes</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('cj','mes_ant')">Mes anterior</button>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4" id="cj-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-exchange-alt"></i></div><div><div class="stat-value" id="cj-st-movimientos">—</div><div class="stat-label">Movimientos</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon green"><i class="fas fa-arrow-down"></i></div><div><div class="stat-value" id="cj-st-ingresos">—</div><div class="stat-label">Ingresos</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-arrow-up"></i></div><div><div class="stat-value" id="cj-st-egresos">—</div><div class="stat-label">Egresos</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-balance-scale"></i></div><div><div class="stat-value" id="cj-st-neto">—</div><div class="stat-label">Neto</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Movimientos de caja</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <button class="btn btn-success btn-sm" onclick="cjExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>Fecha</th><th>Caja</th><th>Tipo</th><th>Concepto</th>
                    <th>Usuario</th><th class="text-right">Monto</th>
                </tr></thead>
                <tbody id="cj-tabla-body">
                    <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-caja -->


<!-- ============================================================
     PANE: PRODUCTOS (Ranking ABC / Pareto 80-15-5)
     ============================================================ -->
<div id="rep-pane-productos" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="pr-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="pr-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:160px">
                <label class="form-label">Categoría</label>
                <select id="pr-categoria" class="form-control">
                    <option value="">Todas</option>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:190px">
                <label class="form-label">Orden</label>
                <select id="pr-orden" class="form-control">
                    <option value="ingreso_desc">Más vendidos (por ingreso)</option>
                    <option value="ingreso_asc">Menos vendidos (por ingreso)</option>
                    <option value="cantidad_desc">Más vendidos (por cantidad)</option>
                    <option value="cantidad_asc">Menos vendidos (por cantidad)</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="prBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('pr','hoy')">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('pr','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('pr','mes')">Este mes</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('pr','mes_ant')">Mes anterior</button>
            </div>
        </div>
    </div>

    <div class="card mb-4" style="background:var(--surface-2);border:1px dashed var(--border)">
        <div style="display:flex;gap:10px;align-items:flex-start;font-size:.85rem;color:var(--text-muted)">
            <i class="fas fa-circle-info" style="color:var(--primary);margin-top:2px"></i>
            <div>Clasificación ABC (Pareto): <strong>A</strong> = productos que juntos generan hasta el 80% del
            ingreso del periodo, <strong>B</strong> = el siguiente 15% (hasta 95% acumulado), <strong>C</strong> = el
            5% restante. "Menos vendidos" solo incluye productos que <em>sí</em> tuvieron venta en el rango —
            para productos con stock sin ninguna venta, revisa el detector de stock paralizado (próximamente).</div>
        </div>
    </div>

    <div class="row g-3 mb-4" id="pr-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-boxes-stacked"></i></div><div><div class="stat-value" id="pr-st-productos">—</div><div class="stat-label">Productos con venta</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon green"><i class="fas fa-sack-dollar"></i></div><div><div class="stat-value" id="pr-st-ingreso">—</div><div class="stat-label">Ingreso total</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-star"></i></div><div><div class="stat-value" id="pr-st-clase-a">—</div><div class="stat-label">Productos clase A</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-trophy"></i></div><div><div class="stat-value" id="pr-st-top" style="font-size:.95rem">—</div><div class="stat-label">Producto top</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Ranking de productos</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <span style="font-size:.82rem;color:var(--text-muted)" id="pr-result-count">—</span>
                <button class="btn btn-success btn-sm" onclick="prExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>Código</th><th>Producto</th><th>Categoría</th>
                    <th class="text-right">Cantidad</th><th class="text-right">Ingreso</th>
                    <th class="text-right">Margen Est.</th><th class="text-right">% Acumulado</th>
                    <th style="text-align:center;width:70px">Clase</th>
                </tr></thead>
                <tbody id="pr-tabla-body">
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-productos -->


<!-- ============================================================
     PANE: ANULACIONES
     ============================================================ -->
<div id="rep-pane-anulaciones" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px;display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Desde</label>
                <input type="date" id="an-desde" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:140px">
                <label class="form-label">Hasta</label>
                <input type="date" id="an-hasta" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <button class="btn btn-primary" onclick="anBuscar()" style="margin-bottom:0">
                <i class="fas fa-search"></i> Buscar
            </button>
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:0">
                <span style="font-size:.78rem;color:var(--text-muted)">Rápido:</span>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('an','hoy')">Hoy</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('an','semana')">Esta semana</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('an','mes')">Este mes</button>
                <button class="btn btn-ghost btn-sm" onclick="repSetPeriodo('an','mes_ant')">Mes anterior</button>
            </div>
        </div>
    </div>

    <div class="card mb-4" style="background:var(--surface-2);border:1px dashed var(--border)">
        <div style="display:flex;gap:10px;align-items:flex-start;font-size:.85rem;color:var(--text-muted)">
            <i class="fas fa-circle-info" style="color:var(--primary);margin-top:2px"></i>
            <div>La columna "Vendedor" es quien registró la venta original, no necesariamente quien hizo clic en
            anular — el sistema no guarda ese dato por separado hoy.</div>
        </div>
    </div>

    <div class="row g-3 mb-4" id="an-stats">
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon red"><i class="fas fa-ban"></i></div><div><div class="stat-value" id="an-st-total">—</div><div class="stat-label">Ventas anuladas</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-sack-dollar"></i></div><div><div class="stat-value" id="an-st-monto">—</div><div class="stat-label">Monto anulado</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-user"></i></div><div><div class="stat-value" id="an-st-vendedor" style="font-size:.95rem">—</div><div class="stat-label">Vendedor con más anulaciones</div></div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-icon blue"><i class="fas fa-box"></i></div><div><div class="stat-value" id="an-st-producto" style="font-size:.95rem">—</div><div class="stat-label">Producto más anulado</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Ventas anuladas</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <span style="font-size:.82rem;color:var(--text-muted)" id="an-result-count">—</span>
                <button class="btn btn-success btn-sm" onclick="anExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>N° Venta</th><th>Fecha</th><th>Vendedor</th>
                    <th class="text-right">Monto</th><th>Motivo</th><th>Productos</th>
                </tr></thead>
                <tbody id="an-tabla-body">
                    <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /rep-pane-anulaciones -->


<!-- ============================================================
     PANE: STOCK PARALIZADO
     ============================================================ -->
<div id="rep-pane-paralizado" class="rep-pane" style="display:none">

    <div class="card" style="margin-bottom:20px">
        <div style="padding:10px 16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Buscar</label>
                <div class="input-group">
                    <span class="input-group-icon"><i class="fas fa-search"></i></span>
                    <input type="text" id="pz-q" class="form-control" placeholder="Nombre o código...">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Productos sin movimiento</div>
            <div style="display:flex;align-items:center;gap:12px;margin-left:auto">
                <span style="font-size:.82rem;color:var(--text-muted)" id="pz-result-count">—</span>
                <button class="btn btn-primary btn-sm" id="pz-btn-crear-promo" onclick="pzAbrirPromoConSeleccionados()" disabled>
                    <i class="fas fa-tags"></i> Crear promoción con seleccionados
                </button>
                <button class="btn btn-success btn-sm" onclick="pzExportar()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th style="width:36px"><input type="checkbox" id="pz-check-all" onchange="pzToggleAll(this)"></th>
                    <th>Código</th><th>Producto</th><th>Categoría</th>
                    <th class="text-right">Stock</th><th class="text-right">Valor Inmovilizado</th>
                    <th>Última Venta</th>
                </tr></thead>
                <tbody id="pz-tabla-body">
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                </tbody>
            </table>
        </div>
        <div id="pz-pagination"></div>
    </div>

</div><!-- /rep-pane-paralizado -->

<!-- ============================================================
     PANE: AUDITORÍA (temporal) — export Ingresos/Salidas/Ventas con PILSEN en amarillo
     ============================================================ -->
<div id="rep-pane-audpilsen" class="rep-pane" style="display:none">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-file-excel" style="color:#16a34a;margin-right:8px"></i>Auditoría — Excel de movimientos</div>
        </div>
        <div style="padding:16px">
            <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:14px">
                Descarga un Excel con <strong>Ingresos, Salidas y Ventas</strong> del rango elegido.
                Las filas de <strong>PILSEN</strong> se resaltan en <span style="background:#FFFF00;padding:1px 6px;border-radius:3px">amarillo</span>.
            </p>
            <div class="row" style="align-items:end;gap:12px">
                <div class="col-6 col-md-3">
                    <label class="form-label">Desde</label>
                    <input type="date" id="ap-desde" class="form-control" value="2026-12-23">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Hasta</label>
                    <input type="date" id="ap-hasta" class="form-control" value="2026-12-28">
                </div>
                <div class="col-12 col-md-auto">
                    <button class="btn btn-success" onclick="apDescargar()">
                        <i class="fas fa-download"></i> Descargar Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div><!-- /rep-pane-audpilsen -->


<!-- ===================== MODAL: Ítems de la orden de compra ===================== -->
<div class="modal-overlay" id="modal-oc-items">
    <div class="modal" style="max-width:640px">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-box-open" style="color:var(--primary);margin-right:8px"></i>
                <span id="oci-titulo">Ítems de la orden</span>
            </h3>
            <button class="modal-close" onclick="closeModal('modal-oc-items')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div id="oci-info" style="font-size:.82rem;color:var(--text-muted);margin-bottom:10px">—</div>
            <div class="table-wrap">
                <table>
                    <thead><tr>
                        <th>Producto</th><th class="text-right">Cant.</th>
                        <th class="text-right">P. Unit.</th><th class="text-right">Subtotal</th>
                    </tr></thead>
                    <tbody id="oci-tabla-body">
                        <tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>
                    </tbody>
                </table>
            </div>
            <div style="font-size:.78rem;color:var(--text-muted);margin-top:8px"><i class="fas fa-circle-info"></i> Haz clic en un producto para ver el resumen histórico de sus compras.</div>
        </div>
    </div>
</div>

<!-- ===================== MODAL: Resumen de compras de un producto ===================== -->
<div class="modal-overlay" id="modal-prod-resumen">
    <div class="modal" style="max-width:720px">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-chart-line" style="color:var(--primary);margin-right:8px"></i>
                <span id="pr-titulo">Resumen de compras</span>
            </h3>
            <button class="modal-close" onclick="closeModal('modal-prod-resumen')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="pr-body">
            <div style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
</div>

<!-- ===================== MODAL: Ventas de un vendedor ===================== -->
<div class="modal-overlay" id="modal-vt-ventas">
    <div class="modal" style="max-width:860px">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-user-tag" style="color:var(--primary);margin-right:8px"></i>
                <span id="vtv-titulo">Resumen de ventas</span>
            </h3>
            <button class="modal-close" onclick="closeModal('modal-vt-ventas')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="vtv-body">
            <div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
</div>

<!-- ===================== MODAL: Detalle de una sesión de caja ===================== -->
<div class="modal-overlay" id="modal-se-sesion">
    <div class="modal" style="max-width:900px">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-door-open" style="color:var(--primary);margin-right:8px"></i>
                <span id="se-det-titulo">Sesión de caja</span>
            </h3>
            <button class="modal-close" onclick="closeModal('modal-se-sesion')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="se-det-body">
            <div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
</div>

<!-- ===================== MODAL: Comprobante de una venta ===================== -->
<div class="modal-overlay" id="modal-se-comprobante">
    <div class="modal" style="max-width:560px">
        <div class="modal-header">
            <h3 class="modal-title">
                <i class="fas fa-receipt" style="color:var(--primary);margin-right:8px"></i>
                <span id="se-cmp-titulo">Comprobante</span>
            </h3>
            <button class="modal-close" onclick="closeModal('modal-se-comprobante')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="se-cmp-body">
            <div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>
        </div>
    </div>
</div>

<div class="app-toast-container" id="toast-container"></div>

<script>
const BASE = '../../';
const API  = BASE + 'modules/reportes/api.php';
const _repTabLoaded = {};

function money(n) { return 'S/ ' + (parseFloat(n) || 0).toFixed(2); }
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

function repSwitchTab(tab) {
    document.querySelectorAll('.rep-tab').forEach(b => b.classList.remove('active'));
    document.getElementById('rep-tab-btn-' + tab).classList.add('active');
    document.querySelectorAll('.rep-pane').forEach(p => p.style.display = 'none');
    document.getElementById('rep-pane-' + tab).style.display = '';

    if (!_repTabLoaded[tab]) {
        _repTabLoaded[tab] = true;
        if (tab === 'costos')      { ccCargarProveedores(); ccBuscar(); }
        if (tab === 'ventas')      { vtBuscar(); }
        if (tab === 'sesiones')    { seBuscar(); }
        if (tab === 'inventario')  { invCargarCategorias(); invBuscar(); }
        if (tab === 'caja')        { cjBuscar(); }
        if (tab === 'productos')   { prCargarCategorias(); prBuscar(); }
        if (tab === 'anulaciones') { anBuscar(); }
        if (tab === 'paralizado')  { pzBuscar(); }
    }
}

function repSetPeriodo(prefix, p) {
    const hoy = new Date(), fmt = d => d.toISOString().slice(0,10);
    let desde, hasta;
    switch (p) {
        case 'hoy':  desde = hasta = fmt(hoy); break;
        case 'semana': { const l = new Date(hoy); l.setDate(hoy.getDate()-((hoy.getDay()+6)%7)); desde=fmt(l); hasta=fmt(hoy); break; }
        case 'mes':     desde = fmt(new Date(hoy.getFullYear(),hoy.getMonth(),1)); hasta = fmt(hoy); break;
        case 'mes_ant': { const f=new Date(hoy.getFullYear(),hoy.getMonth()-1,1),l=new Date(hoy.getFullYear(),hoy.getMonth(),0); desde=fmt(f); hasta=fmt(l); break; }
    }
    document.getElementById(prefix + '-desde').value = desde;
    document.getElementById(prefix + '-hasta').value = hasta;
    if (prefix === 'cc') ccBuscar();
    if (prefix === 'vt') vtBuscar();
    if (prefix === 'se') seBuscar();
    if (prefix === 'cj') cjBuscar();
    if (prefix === 'pr') prBuscar();
    if (prefix === 'an') anBuscar();
}

function repDownload(url) {
    const link = document.createElement('a');
    link.href = url;
    link.download = '';
    document.body.appendChild(link); link.click(); document.body.removeChild(link);
    showToast('Descargando archivo Excel...', 'success');
}

// Auditoría (temporal): descarga Ingresos/Salidas/Ventas con PILSEN en amarillo.
function apDescargar() {
    const desde = document.getElementById('ap-desde').value;
    const hasta = document.getElementById('ap-hasta').value;
    if (!desde || !hasta) { showToast('Elige el rango de fechas', 'error'); return; }
    repDownload(API + '?action=auditoria_pilsen_exportar&desde=' + encodeURIComponent(desde) + '&hasta=' + encodeURIComponent(hasta));
}

// ================================================================
// COSTOS DE COMPRAS
// ================================================================

function ccCargarProveedores() {
    fetch(API + '?action=proveedores_lista')
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('cc-proveedor');
            (data || []).forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id; opt.textContent = p.razon_social;
                sel.appendChild(opt);
            });
        })
        .catch(() => {});
}

function ccParams(extra = {}) {
    return new URLSearchParams({
        desde: document.getElementById('cc-desde').value,
        hasta: document.getElementById('cc-hasta').value,
        proveedor_id: document.getElementById('cc-proveedor').value,
        estado: document.getElementById('cc-estado').value,
        ...extra
    }).toString();
}

function ccBuscar() {
    document.getElementById('cc-tabla-body').innerHTML =
        '<tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=costos_compras_stats&' + ccParams())
        .then(r => r.json())
        .then(s => {
            document.getElementById('cc-st-ordenes').textContent  = s.total_ordenes ?? 0;
            document.getElementById('cc-st-subtotal').textContent = money(s.total_subtotal);
            document.getElementById('cc-st-envio').textContent    = money(s.total_envio);
            document.getElementById('cc-st-total').textContent    = money(s.total_general);
        })
        .catch(() => {});

    fetch(API + '?action=costos_compras&' + ccParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];
            document.getElementById('cc-result-count').textContent = rows.length + ' orden(es)';
            if (!rows.length) {
                document.getElementById('cc-tabla-body').innerHTML =
                    '<tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)">Sin resultados</td></tr>';
                return;
            }
            const badgeEstado = { borrador:'badge-gray', pendiente:'badge-warning', aprobada:'badge-primary', recibida:'badge-success', cancelada:'badge-danger' };
            document.getElementById('cc-tabla-body').innerHTML = rows.map(o => {
                const dt = new Date(o.created_at);
                return `<tr style="cursor:pointer" onclick="ccVerItems(${o.id})" title="Ver ítems de la orden">
                    <td><strong>${esc(o.numero_orden)}</strong></td>
                    <td style="font-size:.82rem;color:var(--text-muted)">${dt.toLocaleDateString('es-PE')}</td>
                    <td>${esc(o.proveedor)}</td>
                    <td><span class="badge ${badgeEstado[o.estado]||'badge-gray'}" style="text-transform:capitalize">${esc(o.estado)}</span></td>
                    <td class="text-right">${money(o.subtotal)}</td>
                    <td class="text-right">${money(o.igv)}</td>
                    <td class="text-right">${money(o.costo_envio)}</td>
                    <td class="text-right"><strong>${money(o.total)}</strong></td>
                </tr>`;
            }).join('');
        })
        .catch(() => showToast('Error al cargar el reporte de compras', 'error'));
}

function ccExportar() { repDownload(API + '?action=costos_compras_exportar&' + ccParams()); }

function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

// Drill: orden -> items. Clic en una orden del reporte de Costos de Compras.
function ccVerItems(ordenId) {
    document.getElementById('oci-titulo').textContent = 'Ítems de la orden';
    document.getElementById('oci-info').textContent = '—';
    document.getElementById('oci-tabla-body').innerHTML =
        '<tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    openModal('modal-oc-items');
    fetch(API + '?action=compra_orden_items&orden_id=' + ordenId)
        .then(r => r.json())
        .then(d => {
            if (d.error) { showToast(d.message, 'error'); closeModal('modal-oc-items'); return; }
            const o = d.orden, items = d.items || [];
            document.getElementById('oci-titulo').textContent = 'Orden ' + o.numero_orden;
            document.getElementById('oci-info').innerHTML =
                `${esc(o.proveedor)} · ${new Date(o.created_at).toLocaleDateString('es-PE')} · <span style="text-transform:capitalize">${esc(o.estado)}</span> · Total ${money(o.total)}`;
            if (!items.length) {
                document.getElementById('oci-tabla-body').innerHTML =
                    '<tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text-light)">Sin ítems</td></tr>';
                return;
            }
            document.getElementById('oci-tabla-body').innerHTML = items.map(it => {
                const clickable = parseInt(it.producto_id || 0, 10) > 0;
                const cant = parseFloat(it.cantidad || 0);
                return `<tr ${clickable ? `style="cursor:pointer" onclick="ccVerResumenProducto(${it.producto_id})" title="Ver resumen histórico de compras"` : ''}>
                    <td>${esc(it.nombre)}${clickable ? ' <i class="fas fa-chart-line" style="color:var(--primary);font-size:.72rem"></i>' : ''}${it.codigo ? `<div style="font-size:.74rem;color:var(--text-muted);font-family:monospace">${esc(it.codigo)}</div>` : ''}</td>
                    <td class="text-right">${cant}${it.unidad_medida ? ' <span style="font-size:.72rem;color:var(--text-muted)">' + esc(it.unidad_medida) + '</span>' : ''}</td>
                    <td class="text-right">${money(it.precio_unitario)}</td>
                    <td class="text-right"><strong>${money(it.subtotal)}</strong></td>
                </tr>`;
            }).join('');
        })
        .catch(() => { showToast('Error al cargar los ítems', 'error'); closeModal('modal-oc-items'); });
}

// Resumen histórico de compras de un producto (todo el periodo).
function ccVerResumenProducto(prodId) {
    document.getElementById('pr-titulo').textContent = 'Resumen de compras';
    document.getElementById('pr-body').innerHTML =
        '<div style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>';
    openModal('modal-prod-resumen');
    fetch(API + '?action=compra_producto_resumen&producto_id=' + prodId)
        .then(r => r.json())
        .then(d => {
            if (d.error) { showToast(d.message, 'error'); closeModal('modal-prod-resumen'); return; }
            const p = d.producto, r = d.resumen || {}, prov = d.por_proveedor || [], hist = d.historial || [];
            document.getElementById('pr-titulo').textContent = p.nombre + (p.codigo ? ' · ' + p.codigo : '');
            if (!hist.length) {
                document.getElementById('pr-body').innerHTML =
                    '<div style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-box-open"></i><br><br>Este producto no tiene compras registradas.</div>';
                return;
            }
            const stat = (label, val) => `<div style="flex:1;min-width:120px;background:var(--surface-2);border-radius:var(--radius);padding:10px 12px"><div style="font-size:.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em">${label}</div><div style="font-size:1.05rem;font-weight:700">${val}</div></div>`;
            const cards = `<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
                ${stat('Total comprado', parseFloat(r.total_cantidad || 0).toFixed(2) + ' u')}
                ${stat('Total gastado', money(r.total_gastado))}
                ${stat('N° compras', r.n_compras || 0)}
                ${stat('P. promedio', money(r.precio_prom))}
                ${stat('P. mín / máx', money(r.precio_min) + ' / ' + money(r.precio_max))}
                ${stat('Último precio', r.precio_ultimo != null ? money(r.precio_ultimo) : '—')}
            </div>`;
            const provHtml = `<div style="font-weight:700;font-size:.85rem;margin:6px 0">Por proveedor</div>
                <div class="table-wrap" style="margin-bottom:14px"><table><thead><tr><th>Proveedor</th><th class="text-right">Cant.</th><th class="text-right">Gastado</th><th class="text-right">Compras</th><th class="text-right">P. mín/máx</th></tr></thead><tbody>
                ${prov.map(pv => `<tr><td>${esc(pv.proveedor)}</td><td class="text-right">${parseFloat(pv.cantidad || 0).toFixed(2)}</td><td class="text-right">${money(pv.gastado)}</td><td class="text-right">${pv.compras}</td><td class="text-right">${money(pv.precio_min)} / ${money(pv.precio_max)}</td></tr>`).join('')}
                </tbody></table></div>`;
            const histHtml = `<div style="font-weight:700;font-size:.85rem;margin:6px 0">Historial (${hist.length})</div>
                <div class="table-wrap"><table><thead><tr><th>Fecha</th><th>Orden</th><th>Proveedor</th><th class="text-right">Cant.</th><th class="text-right">P. Unit.</th><th class="text-right">Subtotal</th></tr></thead><tbody>
                ${hist.map(h => `<tr><td style="font-size:.82rem">${new Date(h.created_at).toLocaleDateString('es-PE')}</td><td style="font-size:.82rem">${esc(h.numero_orden)}</td><td style="font-size:.82rem">${esc(h.proveedor)}</td><td class="text-right">${parseFloat(h.cantidad || 0).toFixed(2)}</td><td class="text-right">${money(h.precio_unitario)}</td><td class="text-right">${money(h.subtotal)}</td></tr>`).join('')}
                </tbody></table></div>`;
            document.getElementById('pr-body').innerHTML = cards + provHtml + histHtml;
        })
        .catch(() => { showToast('Error al cargar el resumen', 'error'); closeModal('modal-prod-resumen'); });
}

// ================================================================
// VENTAS
// ================================================================

function vtParams(extra = {}) {
    return new URLSearchParams({
        desde: document.getElementById('vt-desde').value,
        hasta: document.getElementById('vt-hasta').value,
        agrupar: document.getElementById('vt-agrupar').value,
        ...extra
    }).toString();
}

let vtRows = [];
function vtBuscar() {
    const agrupar = document.getElementById('vt-agrupar').value;
    const labels = { vendedor: 'Vendedor', dia: 'Día', comprobante: 'Tipo de comprobante' };
    document.getElementById('vt-th-etiqueta').textContent = labels[agrupar] || 'Vendedor';
    document.getElementById('vt-tabla-titulo').textContent = 'Ventas por ' + (labels[agrupar] || 'Vendedor').toLowerCase();

    document.getElementById('vt-tabla-body').innerHTML =
        '<tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=ventas_reporte&' + vtParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];

            const totVentas = rows.reduce((a,r) => a + parseInt(r.total_ventas||0), 0);
            const totIngresos = rows.reduce((a,r) => a + parseFloat(r.total_ingresos||0), 0);
            const totAnuladas = rows.reduce((a,r) => a + parseInt(r.total_anuladas||0), 0);
            document.getElementById('vt-st-ventas').textContent    = totVentas;
            document.getElementById('vt-st-ingresos').textContent  = money(totIngresos);
            document.getElementById('vt-st-ticket').textContent    = money(totVentas ? totIngresos/totVentas : 0);
            document.getElementById('vt-st-anuladas').textContent  = totAnuladas;

            if (!rows.length) {
                document.getElementById('vt-tabla-body').innerHTML =
                    '<tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)">Sin resultados</td></tr>';
                return;
            }
            vtRows = rows;
            document.getElementById('vt-tabla-body').innerHTML = rows.map((r, i) => {
                const vsProm = parseFloat(r.pct_vs_promedio);
                const vsPromCls = vsProm >= 100 ? 'color:var(--success);font-weight:600' : 'color:var(--danger);font-weight:600';
                const clickable = agrupar === 'vendedor';
                return `<tr ${clickable ? `style="cursor:pointer" onclick="vtVerVentas(${i})" title="Ver ventas de este vendedor"` : ''}>
                <td style="text-transform:capitalize">${esc(r.etiqueta)}${clickable ? ' <i class="fas fa-list" style="color:var(--primary);font-size:.72rem"></i>' : ''}</td>
                <td class="text-right">${r.total_ventas}</td>
                <td class="text-right"><strong>${money(r.total_ingresos)}</strong></td>
                <td class="text-right">${money(r.total_igv)}</td>
                <td class="text-right">${money(r.ticket_promedio)}</td>
                <td class="text-right">${parseFloat(r.pct_participacion).toFixed(1)}%</td>
                <td class="text-right" style="${vsPromCls}">${vsProm.toFixed(0)}%</td>
                <td class="text-right">${r.total_anuladas}</td>
            </tr>`;
            }).join('');
        })
        .catch(() => showToast('Error al cargar el reporte de ventas', 'error'));
}

function vtExportar() { repDownload(API + '?action=ventas_exportar&' + vtParams()); }

// Drill del reporte de Ventas por vendedor: ventas individuales del vendedor
// en el mismo rango de fechas del filtro.
const VTV_METODO_LABEL = { efectivo:'Efectivo', yape:'Yape', plin:'Plin', tarjeta:'Visa/Mastercard', transferencia:'Transferencia', credito:'Crédito' };
function vtvMetodoLabel(m) {
    const k = (m || '').toLowerCase();
    return VTV_METODO_LABEL[k] || (m ? m.charAt(0).toUpperCase() + m.slice(1) : 'Otro');
}
function vtvTipoLabel(t) {
    const k = (t || '').toLowerCase();
    if (k === 'boleta') return 'Boleta';
    if (k === 'factura') return 'Factura';
    if (k === 'nota_venta' || k === 'ticket' || k === '') return 'Nota de venta';
    return t.charAt(0).toUpperCase() + t.slice(1);
}

// "Por método de pago" a partir del desglose real de cada venta
// (payment_breakdown). Reparte cada monto a su método; si una venta no tiene
// desglose (crédito / ventas antiguas) cae por su tipo_pago con el total
// completo, de modo que la suma por método cuadra con los ingresos. Esto
// corrige los pagos divididos (ej. mitad Plin / mitad efectivo), que antes se
// cargaban enteros a un solo método. Solo cuenta ventas completadas.
function rptPorMetodo(ventas) {
    const porMet = {};
    const add = (label, n, monto) => {
        porMet[label] = porMet[label] || { n: 0, total: 0 };
        porMet[label].n += n;
        porMet[label].total += monto;
    };
    (ventas || []).forEach(v => {
        if (v.estado !== 'completada') return;
        let bd = v.payment_breakdown;
        if (typeof bd === 'string') { try { bd = JSON.parse(bd); } catch (e) { bd = null; } }
        if (Array.isArray(bd) && bd.length) {
            bd.forEach(p => add(vtvMetodoLabel(p.method), 1, parseFloat(p.amount || 0)));
        } else {
            add(vtvMetodoLabel(v.tipo_pago), 1, parseFloat(v.total || 0));
        }
    });
    return porMet;
}

function vtVerVentas(i) {
    const row = vtRows[i];
    if (!row) return;
    const vendedor = row.etiqueta;
    document.getElementById('vtv-titulo').textContent = 'Resumen de ventas — ' + vendedor;
    document.getElementById('vtv-body').innerHTML =
        '<div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>';
    openModal('modal-vt-ventas');
    fetch(API + '?action=ventas_por_vendedor&' + vtParams({ vendedor: vendedor }))
        .then(r => r.json())
        .then(data => {
            if (data.error) { showToast(data.message, 'error'); closeModal('modal-vt-ventas'); return; }
            const ventas = Array.isArray(data) ? data : [];
            if (!ventas.length) {
                document.getElementById('vtv-body').innerHTML =
                    '<div style="text-align:center;padding:40px;color:var(--text-light)">Sin ventas en el periodo</div>';
                return;
            }
            document.getElementById('vtv-body').innerHTML = vtvRender(ventas);
        })
        .catch(() => { showToast('Error al cargar las ventas', 'error'); closeModal('modal-vt-ventas'); });
}

function vtvRender(ventas) {
    const vigentes  = ventas.filter(v => v.estado === 'completada');
    const anuladas  = ventas.filter(v => v.estado !== 'completada');
    const ingresos  = vigentes.reduce((a, v) => a + parseFloat(v.total || 0), 0);
    const igvTot    = vigentes.reduce((a, v) => a + parseFloat(v.igv   || 0), 0);
    const ticket    = vigentes.length ? ingresos / vigentes.length : 0;
    const fechas    = ventas.map(v => new Date(v.created_at)).sort((a, b) => a - b);
    const primera   = fechas[0], ultima = fechas[fechas.length - 1];

    // Agrupaciones (solo ventas vigentes)
    const porComp = {};
    vigentes.forEach(v => {
        const t = vtvTipoLabel(v.comprobante_numero ? v.tipo_comprobante : 'nota_venta');
        porComp[t] = porComp[t] || { n: 0, total: 0 };
        porComp[t].n++; porComp[t].total += parseFloat(v.total || 0);
    });
    const compRows = Object.keys(porComp).sort((a, b) => porComp[b].total - porComp[a].total);

    // Por método de pago: desglose real (payment_breakdown), cuadra con splits.
    const porMet = rptPorMetodo(ventas);
    const metRows = Object.keys(porMet).sort((a, b) => porMet[b].total - porMet[a].total);

    const tile = (label, val, accent) => `
        <div style="flex:1;min-width:120px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:10px 12px">
            <div style="font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:var(--text-muted)">${label}</div>
            <div style="font-size:1.15rem;font-weight:700;margin-top:3px;color:${accent || 'var(--text)'}">${val}</div>
        </div>`;
    const dateTile = (label, val) => `
        <div style="flex:1;min-width:160px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:10px 12px">
            <div style="font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:var(--text-muted)">${label}</div>
            <div style="font-size:1rem;font-weight:600;margin-top:3px">${val}</div>
        </div>`;

    const miniTable = (titulo, rows, obj, col1) => `
        <div style="flex:1;min-width:260px">
            <div style="font-weight:600;margin:4px 0 6px">${titulo}</div>
            <div class="table-wrap"><table style="width:100%">
                <thead><tr>
                    <th>${col1}</th>
                    <th style="text-align:center">N°</th>
                    <th style="text-align:right">Total</th>
                </tr></thead>
                <tbody>${rows.map(k => `<tr>
                    <td style="font-size:.85rem">${esc(k)}</td>
                    <td style="text-align:center">${obj[k].n}</td>
                    <td style="text-align:right;white-space:nowrap">${money(obj[k].total)}</td>
                </tr>`).join('')}</tbody>
            </table></div>
        </div>`;

    const histBody = ventas.map(v => {
        const anulada = v.estado !== 'completada';
        const comp = v.comprobante_numero || v.numero_venta;
        const tipo = vtvTipoLabel(v.comprobante_numero ? v.tipo_comprobante : 'nota_venta');
        const dt = new Date(v.created_at);
        return `<tr${anulada ? ' style="opacity:.55"' : ''}>
            <td style="white-space:nowrap"><strong>${esc(v.numero_venta)}</strong></td>
            <td style="font-size:.82rem;white-space:nowrap">${dt.toLocaleDateString('es-PE')}</td>
            <td style="font-size:.85rem">${esc(v.cliente)}</td>
            <td style="font-size:.85rem;white-space:nowrap">${esc(comp)}<div style="font-size:.72rem;color:var(--text-muted)">${esc(tipo)}</div></td>
            <td style="font-size:.85rem;white-space:nowrap">${esc(vtvMetodoLabel(v.tipo_pago))}</td>
            <td style="text-align:left;white-space:nowrap"><strong>${money(v.total)}</strong></td>
            <td><span class="badge ${anulada ? 'badge-danger' : 'badge-success'}">${anulada ? 'Anulada' : 'Completada'}</span></td>
        </tr>`;
    }).join('');

    return `
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px">
            ${tile('N° ventas', vigentes.length)}
            ${tile('Ingresos', money(ingresos), 'var(--success)')}
            ${tile('Gasto promedio por persona', money(ticket))}
            ${tile('IGV', money(igvTot))}
            ${tile('Anuladas', anuladas.length, anuladas.length ? 'var(--danger)' : 'var(--text)')}
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px">
            ${dateTile('Primera venta', primera ? primera.toLocaleDateString('es-PE') : '—')}
            ${dateTile('Última venta', ultima ? ultima.toLocaleDateString('es-PE') : '—')}
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:20px;margin-bottom:16px">
            ${miniTable('Por comprobante', compRows, porComp, 'Tipo')}
            ${miniTable('Por método de pago', metRows, porMet, 'Método')}
        </div>
        <div style="font-weight:600;margin:4px 0 6px">Historial de ventas</div>
        <div class="table-wrap"><table style="width:100%">
            <thead><tr>
                <th>N° venta</th><th>Fecha</th><th>Cliente</th><th>Comprobante</th>
                <th>Método</th><th style="text-align:left">Total</th><th>Estado</th>
            </tr></thead>
            <tbody>${histBody}</tbody>
        </table></div>`;
}

// ================================================================
// SESIONES DE CAJA (apertura -> cierre)
// Recorrido: lista de sesiones -> ventas de la sesión -> comprobante.
// ================================================================

function seFechaHora(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d)) return '—';
    const p = n => String(n).padStart(2, '0');
    return `${p(d.getDate())}/${p(d.getMonth()+1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}`;
}

// Botones rápidos de día único (0=hoy, 1=ayer, 2=antes de ayer)
function seSetDia(n) {
    const d = new Date(); d.setDate(d.getDate() - n);
    const f = x => x.toISOString().slice(0, 10);
    document.getElementById('se-desde').value = f(d);
    document.getElementById('se-hasta').value = f(d);
    seBuscar();
}

// 'YYYY-MM-DD' -> 'DD/MM/YYYY'
function seFechaDMY(s) {
    const p = String(s).split('-');
    return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : s;
}
// Etiqueta legible del rango elegido (junto al título de la tarjeta).
function seRangoLabel(desde, hasta) {
    const f = d => d.toISOString().slice(0, 10);
    const hoy = new Date();
    const d1 = new Date(hoy); d1.setDate(hoy.getDate() - 1);
    const d2 = new Date(hoy); d2.setDate(hoy.getDate() - 2);
    const d6 = new Date(hoy); d6.setDate(hoy.getDate() - 6);
    if (desde === hasta) {
        if (desde === f(hoy)) return 'Hoy';
        if (desde === f(d1))  return 'Ayer';
        if (desde === f(d2))  return 'Antes de ayer';
        return seFechaDMY(desde);
    }
    if (desde === f(d6) && hasta === f(hoy)) return 'últimos 7 días';
    return seFechaDMY(desde) + ' a ' + seFechaDMY(hasta);
}

const SE_PAGE_SIZE = 15;
let seRows = [];
let sePage = 1;

function seBuscar() {
    const desde = document.getElementById('se-desde').value;
    const hasta = document.getElementById('se-hasta').value;
    document.getElementById('se-rango-label').textContent = '— ' + seRangoLabel(desde, hasta);
    const qs = new URLSearchParams({ desde, hasta }).toString();
    const body = document.getElementById('se-tabla-body');
    body.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    document.getElementById('se-pagination').innerHTML = '';
    fetch(API + '?action=sesiones_listar&' + qs)
        .then(r => r.json())
        .then(data => {
            seRows = Array.isArray(data) ? data : [];
            if (!seRows.length) {
                body.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light)">Sin sesiones de caja en el periodo</td></tr>';
                document.getElementById('se-pagination').innerHTML = '';
                return;
            }
            seRenderPage(1);
        })
        .catch(() => showToast('Error al cargar las sesiones de caja', 'error'));
}

function seRenderPage(page) {
    sePage = page;
    const start = (page - 1) * SE_PAGE_SIZE;
    const slice = seRows.slice(start, start + SE_PAGE_SIZE);
    document.getElementById('se-tabla-body').innerHTML = slice.map((s, idx) => {
        const i = start + idx; // índice real dentro de seRows (para seVerSesion)
        const abierta = s.estado === 'abierta';
        const estadoBadge = abierta
            ? '<span class="badge badge-success">Abierta</span>'
            : '<span class="badge badge-danger">Cerrada</span>';
        return `<tr class="${abierta ? 'se-abierta' : 'se-cerrada'}" onclick="seVerSesion(${i})" title="Ver ventas de esta sesión">
            <td style="white-space:nowrap"><strong>#${s.id}</strong></td>
            <td><strong>${esc(s.usuario_apertura || s.nombre || 'Caja')}</strong></td>
            <td style="white-space:nowrap;font-size:.85rem">${seFechaHora(s.apertura_at)}</td>
            <td style="white-space:nowrap;font-size:.85rem">${abierta ? '<span style="color:var(--success);font-weight:600">En curso</span>' : seFechaHora(s.cierre_at)}</td>
            <td class="text-center">${estadoBadge}</td>
            <td class="text-right">${s.total_ventas}</td>
            <td class="text-right"><strong>${money(s.ingresos)}</strong> <i class="fas fa-chevron-right se-chevron" style="color:var(--primary);font-size:.72rem;margin-left:4px"></i></td>
        </tr>`;
    }).join('');
    seRenderPagination(seRows.length, page);
}

function seRenderPagination(total, page) {
    const pages = Math.ceil(total / SE_PAGE_SIZE);
    const el = document.getElementById('se-pagination');
    if (pages <= 1) { el.innerHTML = ''; return; }

    const shown = new Set([1, pages]);
    for (let i = Math.max(1, page - 1); i <= Math.min(pages, page + 1); i++) shown.add(i);
    const sorted = [...shown].sort((a, b) => a - b);

    const items = [];
    let prev = 0;
    sorted.forEach(n => { if (n - prev > 1) items.push('...'); items.push(n); prev = n; });

    let html = `<button class="pg-btn" onclick="seRenderPage(${page - 1})" ${page === 1 ? 'disabled' : ''}>&#8249;</button>`;
    items.forEach(item => {
        if (item === '...') html += `<span class="pg-ellipsis">…</span>`;
        else html += `<button class="pg-btn${item === page ? ' active' : ''}" onclick="seRenderPage(${item})">${item}</button>`;
    });
    html += `<button class="pg-btn" onclick="seRenderPage(${page + 1})" ${page === pages ? 'disabled' : ''}>&#8250;</button>`;
    el.innerHTML = html;
}

function seVerSesion(i) {
    const s = seRows[i];
    if (!s) return;
    const abierta = s.estado === 'abierta';
    document.getElementById('se-det-titulo').textContent =
        (s.usuario_apertura || s.nombre || 'Caja') + ' · Caja #' + s.id + ' · ' + (abierta ? 'Abierta' : 'Cerrada');
    document.getElementById('se-det-body').innerHTML =
        '<div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>';
    openModal('modal-se-sesion');
    fetch(API + '?action=sesion_detalle&caja_id=' + s.id)
        .then(r => r.json())
        .then(data => {
            if (data.error) { showToast(data.message, 'error'); closeModal('modal-se-sesion'); return; }
            document.getElementById('se-det-body').innerHTML = seRenderSesion(data);
        })
        .catch(() => { showToast('Error al cargar la sesión', 'error'); closeModal('modal-se-sesion'); });
}

function seRenderSesion(data) {
    const ventas   = Array.isArray(data.ventas) ? data.ventas : [];
    const vigentes = ventas.filter(v => v.estado === 'completada');
    const anuladas = ventas.filter(v => v.estado !== 'completada');
    const ingresos = vigentes.reduce((a, v) => a + parseFloat(v.total || 0), 0);
    const igvTot   = vigentes.reduce((a, v) => a + parseFloat(v.igv   || 0), 0);
    const ticket   = vigentes.length ? ingresos / vigentes.length : 0;
    const fechas   = ventas.map(v => new Date(v.created_at)).sort((a, b) => a - b);
    const primera  = fechas[0], ultima = fechas[fechas.length - 1];
    const utilidad = parseFloat(data.utilidad || 0);
    const unidades = parseFloat(data.unidades || 0);
    const s        = data.sesion || {};

    const porComp = {};
    vigentes.forEach(v => {
        const t = vtvTipoLabel(v.comprobante_numero ? v.tipo_comprobante : 'nota_venta');
        porComp[t] = porComp[t] || { n: 0, total: 0 };
        porComp[t].n++; porComp[t].total += parseFloat(v.total || 0);
    });
    const compRows = Object.keys(porComp).sort((a, b) => porComp[b].total - porComp[a].total);

    // Por método de pago: desglose real (payment_breakdown), cuadra con splits.
    const porMet = rptPorMetodo(ventas);
    const metRows = Object.keys(porMet).sort((a, b) => porMet[b].total - porMet[a].total);

    const tile = (label, val, accent) => `
        <div style="flex:1;min-width:120px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:10px 12px">
            <div style="font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:var(--text-muted)">${label}</div>
            <div style="font-size:1.15rem;font-weight:700;margin-top:3px;color:${accent || 'var(--text)'}">${val}</div>
        </div>`;
    const dateTile = (label, val) => `
        <div style="flex:1;min-width:150px;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:10px 12px">
            <div style="font-size:.68rem;letter-spacing:.04em;text-transform:uppercase;color:var(--text-muted)">${label}</div>
            <div style="font-size:.95rem;font-weight:600;margin-top:3px">${val}</div>
        </div>`;
    const miniTable = (titulo, rows, obj, col1) => `
        <div style="flex:1;min-width:230px">
            <div style="font-weight:600;margin:4px 0 6px">${titulo}</div>
            <div class="table-wrap"><table style="width:100%">
                <thead><tr><th>${col1}</th><th style="text-align:center">N°</th><th style="text-align:right">Total</th></tr></thead>
                <tbody>${rows.length ? rows.map(k => `<tr>
                    <td style="font-size:.85rem">${esc(k)}</td>
                    <td style="text-align:center">${obj[k].n}</td>
                    <td style="text-align:right;white-space:nowrap">${money(obj[k].total)}</td>
                </tr>`).join('') : '<tr><td colspan="3" style="text-align:center;color:var(--text-light);padding:12px">—</td></tr>'}</tbody>
            </table></div>
        </div>`;

    const histBody = ventas.map(v => {
        const anulada = v.estado !== 'completada';
        const comp = v.comprobante_numero || v.numero_venta;
        const tipo = vtvTipoLabel(v.comprobante_numero ? v.tipo_comprobante : 'nota_venta');
        const dt = new Date(v.created_at);
        const hora = dt.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' });
        return `<tr style="cursor:pointer${anulada ? ';opacity:.55' : ''}" onclick="seVerComprobante(${v.id})" title="Ver comprobante">
            <td style="white-space:nowrap"><strong>${esc(v.numero_venta)}</strong></td>
            <td style="font-size:.82rem;white-space:nowrap">${dt.toLocaleDateString('es-PE')} ${hora}</td>
            <td style="font-size:.85rem">${esc(v.cliente)}</td>
            <td style="font-size:.85rem;white-space:nowrap">${esc(comp)}<div style="font-size:.72rem;color:var(--text-muted)">${esc(tipo)}</div></td>
            <td style="font-size:.85rem;white-space:nowrap">${esc(vtvMetodoLabel(v.tipo_pago))}</td>
            <td style="text-align:left;white-space:nowrap"><strong>${money(v.total)}</strong></td>
            <td style="white-space:nowrap"><span class="badge ${anulada ? 'badge-danger' : 'badge-success'}">${anulada ? 'Anulada' : 'Completada'}</span> <i class="fas fa-chevron-right" style="color:var(--primary);font-size:.7rem"></i></td>
        </tr>`;
    }).join('');

    return `
        <div style="display:flex;flex-wrap:wrap;gap:16px;margin-bottom:12px;font-size:.85rem;color:var(--text-muted)">
            <div><i class="fas fa-door-open" style="color:var(--success)"></i> Apertura: <strong style="color:var(--text)">${seFechaHora(s.apertura_at)}</strong></div>
            <div><i class="fas fa-door-closed"></i> Cierre: <strong style="color:var(--text)">${s.estado === 'abierta' ? 'En curso' : seFechaHora(s.cierre_at)}</strong></div>
            <div>Saldo inicial: <strong style="color:var(--text)">${money(s.saldo_inicial)}</strong></div>
            <div>Saldo al cerrar caja: <strong style="color:var(--text)">${money(s.saldo_actual)}</strong></div>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:8px">
            ${tile('N° ventas', vigentes.length)}
            ${tile('Ingresos', money(ingresos), 'var(--success)')}
            ${tile('Utilidad', money(utilidad), utilidad >= 0 ? 'var(--success)' : 'var(--danger)')}
            ${tile('Gasto promedio por persona', money(ticket))}
            ${tile('IGV', money(igvTot))}
            ${tile('Anuladas', anuladas.length, anuladas.length ? 'var(--danger)' : 'var(--text)')}
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px">
            ${dateTile('Unidades vendidas', unidades.toFixed(unidades % 1 ? 2 : 0))}
            ${dateTile('Primera venta', primera ? seFechaHora(primera) : '—')}
            ${dateTile('Última venta', ultima ? seFechaHora(ultima) : '—')}
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:20px;margin-bottom:16px">
            ${miniTable('Por comprobante', compRows, porComp, 'Tipo')}
            ${miniTable('Por método de pago', metRows, porMet, 'Método')}
        </div>
        <div style="font-weight:600;margin:4px 0 6px">Historial de ventas <span style="font-weight:400;font-size:.8rem;color:var(--text-muted)">(clic para ver el comprobante)</span></div>
        <div class="table-wrap"><table style="width:100%">
            <thead><tr>
                <th>N° venta</th><th>Fecha / hora</th><th>Cliente</th><th>Comprobante</th>
                <th>Método</th><th style="text-align:left">Total</th><th>Estado</th>
            </tr></thead>
            <tbody>${histBody}</tbody>
            <tfoot><tr style="border-top:2px solid var(--border);font-weight:700">
                <td colspan="5" style="text-align:right">Total (${vigentes.length} completadas)</td>
                <td style="text-align:left;white-space:nowrap;color:var(--success)">${money(ingresos)}</td>
                <td></td>
            </tr></tfoot>
        </table></div>`;
}

function seVerComprobante(id) {
    document.getElementById('se-cmp-titulo').textContent = 'Comprobante';
    document.getElementById('se-cmp-body').innerHTML =
        '<div style="text-align:center;padding:40px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></div>';
    openModal('modal-se-comprobante');
    fetch(API + '?action=venta_comprobante&id=' + id)
        .then(r => r.json())
        .then(v => {
            if (v.error) { showToast(v.message, 'error'); closeModal('modal-se-comprobante'); return; }
            document.getElementById('se-cmp-body').innerHTML = seRenderComprobante(v);
        })
        .catch(() => { showToast('Error al cargar el comprobante', 'error'); closeModal('modal-se-comprobante'); });
}

function seRenderComprobante(v) {
    const comp = v.comprobante_numero || v.numero_venta;
    const tipo = vtvTipoLabel(v.comprobante_numero ? v.tipo_comprobante : 'nota_venta');
    const dt = new Date(v.created_at);
    const anulada = v.estado !== 'completada';
    const items = Array.isArray(v.items) ? v.items : [];
    const itemsBody = items.map(it => {
        const c = parseFloat(it.cantidad) || 0;
        return `<tr>
            <td style="font-size:.85rem">${esc(it.producto_nombre)}${it.codigo ? `<div style="font-size:.72rem;color:var(--text-muted)">${esc(it.codigo)}</div>` : ''}</td>
            <td style="text-align:center">${c.toFixed(c % 1 ? 2 : 0)}</td>
            <td style="text-align:right;white-space:nowrap">${money(it.precio_unitario)}</td>
            <td style="text-align:right;white-space:nowrap">${money(it.precio_total)}</td>
        </tr>`;
    }).join('');
    const line = (l, val, strong) => `<div style="display:flex;justify-content:space-between;padding:3px 0;font-size:.88rem">
        <span style="color:var(--text-muted)">${l}</span><span${strong ? ' style="font-weight:700;font-size:1rem"' : ''}>${val}</span></div>`;

    return `
        <div style="margin-bottom:12px">
            <div style="font-size:1.1rem;font-weight:700">${esc(comp)}</div>
            <div style="font-size:.82rem;color:var(--text-muted)">${esc(tipo)} · ${esc(v.numero_venta)}</div>
            <div style="font-size:.82rem;color:var(--text-muted)">${dt.toLocaleString('es-PE')}</div>
            ${anulada ? '<span class="badge badge-danger" style="margin-top:4px;display:inline-block">Anulada</span>' : ''}
        </div>
        <div style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:10px 12px;margin-bottom:12px">
            <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted)">Cliente</div>
            <div style="font-weight:600">${esc(v.cliente)}</div>
            ${v.numero_documento ? `<div style="font-size:.82rem;color:var(--text-muted)">${esc(v.tipo_documento_codigo || 'Doc')}: ${esc(v.numero_documento)}</div>` : ''}
        </div>
        <div class="table-wrap"><table style="width:100%">
            <thead><tr><th>Producto</th><th style="text-align:center">Cant.</th><th style="text-align:right">P. Unit.</th><th style="text-align:right">Importe</th></tr></thead>
            <tbody>${itemsBody || '<tr><td colspan="4" style="text-align:center;color:var(--text-light);padding:14px">Sin items</td></tr>'}</tbody>
        </table></div>
        <div style="margin-top:12px;max-width:260px;margin-left:auto">
            ${line('Subtotal', money(v.subtotal))}
            ${parseFloat(v.descuento || 0) > 0 ? line('Descuento', '- ' + money(v.descuento)) : ''}
            ${line('IGV', money(v.igv))}
            ${line('Total', money(v.total), true)}
            ${line('Método de pago', vtvMetodoLabel(v.tipo_pago))}
        </div>`;
}

// ================================================================
// INVENTARIO (Valorización)
// ================================================================

function invCargarCategorias() {
    fetch(API + '?action=categorias_lista')
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('inv-categoria');
            (data || []).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id; opt.textContent = c.nombre;
                sel.appendChild(opt);
            });
        })
        .catch(() => {});
}

function invParams(extra = {}) {
    return new URLSearchParams({
        q: document.getElementById('inv-q').value,
        categoria_id: document.getElementById('inv-categoria').value,
        solo_activos: document.getElementById('inv-solo-activos').value,
        dias_venta: document.getElementById('inv-dias-venta').value || 30,
        orden: document.getElementById('inv-orden').value,
        ...extra
    }).toString();
}

function invBuscar() {
    document.getElementById('inv-tabla-body').innerHTML =
        '<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=inventario_valorizacion_stats&' + invParams())
        .then(r => r.json())
        .then(s => {
            document.getElementById('inv-st-productos').textContent   = s.total_productos ?? 0;
            document.getElementById('inv-st-valor-compra').textContent = money(s.valor_total_compra);
            document.getElementById('inv-st-valor-venta').textContent  = money(s.valor_total_venta);
            document.getElementById('inv-st-alertas').textContent      = `${s.agotados ?? 0} / ${s.stock_bajo ?? 0}`;
            document.getElementById('inv-st-riesgo').textContent       = s.en_riesgo_quiebre ?? 0;
        })
        .catch(() => {});

    fetch(API + '?action=inventario_valorizacion&' + invParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];
            document.getElementById('inv-result-count').textContent = rows.length + ' producto(s)';
            if (!rows.length) {
                document.getElementById('inv-tabla-body').innerHTML =
                    '<tr><td colspan="9" style="text-align:center;padding:30px;color:var(--text-light)">Sin resultados</td></tr>';
                return;
            }
            document.getElementById('inv-tabla-body').innerHTML = rows.map(p => {
                const dias = p.dias_cobertura;
                let coberturaTxt = '<span style="color:var(--text-light)">Sin ventas</span>';
                let coberturaCls = '';
                if (dias !== null && dias !== undefined) {
                    coberturaCls = parseFloat(dias) <= 7 ? 'color:var(--danger);font-weight:700' :
                                   (parseFloat(dias) <= 15 ? 'color:var(--warning,#f59e0b);font-weight:600' : '');
                    coberturaTxt = `<span style="${coberturaCls}">${parseFloat(dias).toFixed(0)} d</span>`;
                }
                return `<tr>
                <td style="font-size:.82rem;color:var(--text-muted)">${esc(p.codigo)}</td>
                <td>${esc(p.nombre)}</td>
                <td>${esc(p.categoria)}</td>
                <td class="text-right">${p.stock}</td>
                <td class="text-right">${money(p.precio_compra)}</td>
                <td class="text-right">${money(p.precio_venta)}</td>
                <td class="text-right"><strong>${money(p.valor_inventario)}</strong></td>
                <td class="text-right">${p.cantidad_vendida_periodo}</td>
                <td class="text-right">${coberturaTxt}</td>
            </tr>`;
            }).join('');
        })
        .catch(() => showToast('Error al cargar la valorización de inventario', 'error'));
}

function invExportar() { repDownload(API + '?action=inventario_valorizacion_exportar&' + invParams()); }
function invExportarNombreStock() { repDownload(API + '?action=inventario_nombre_stock_exportar&' + invParams()); }

// ================================================================
// CAJA (Movimientos)
// ================================================================

function cjParams(extra = {}) {
    return new URLSearchParams({
        desde: document.getElementById('cj-desde').value,
        hasta: document.getElementById('cj-hasta').value,
        tipo: document.getElementById('cj-tipo').value,
        ...extra
    }).toString();
}

function cjBuscar() {
    document.getElementById('cj-tabla-body').innerHTML =
        '<tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=caja_movimientos_stats&' + cjParams())
        .then(r => r.json())
        .then(s => {
            document.getElementById('cj-st-movimientos').textContent = s.total_movimientos ?? 0;
            document.getElementById('cj-st-ingresos').textContent    = money(s.total_ingresos);
            document.getElementById('cj-st-egresos').textContent     = money(s.total_egresos);
            document.getElementById('cj-st-neto').textContent        = money(s.neto);
        })
        .catch(() => {});

    fetch(API + '?action=caja_movimientos&' + cjParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];
            if (!rows.length) {
                document.getElementById('cj-tabla-body').innerHTML =
                    '<tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)">Sin resultados</td></tr>';
                return;
            }
            document.getElementById('cj-tabla-body').innerHTML = rows.map(m => {
                const dt = new Date(m.created_at);
                const fechaStr = dt.toLocaleDateString('es-PE') + ' ' + dt.toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit'});
                return `<tr>
                    <td style="font-size:.82rem;color:var(--text-muted)">${fechaStr}</td>
                    <td>${esc(m.caja_nombre)}</td>
                    <td><span class="badge ${m.tipo === 'ingreso' ? 'badge-success' : 'badge-danger'}" style="text-transform:capitalize">${esc(m.tipo)}</span></td>
                    <td>${esc(m.concepto)}</td>
                    <td style="font-size:.85rem">${esc(m.usuario)}</td>
                    <td class="text-right"><strong>${money(m.monto)}</strong></td>
                </tr>`;
            }).join('');
        })
        .catch(() => showToast('Error al cargar los movimientos de caja', 'error'));
}

function cjExportar() { repDownload(API + '?action=caja_movimientos_exportar&' + cjParams()); }

// ================================================================
// PRODUCTOS (Ranking ABC / Pareto)
// ================================================================

function prCargarCategorias() {
    fetch(API + '?action=categorias_lista')
        .then(r => r.json())
        .then(data => {
            const sel = document.getElementById('pr-categoria');
            (data || []).forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id; opt.textContent = c.nombre;
                sel.appendChild(opt);
            });
        })
        .catch(() => {});
}

function prParams(extra = {}) {
    return new URLSearchParams({
        desde: document.getElementById('pr-desde').value,
        hasta: document.getElementById('pr-hasta').value,
        categoria_id: document.getElementById('pr-categoria').value,
        orden: document.getElementById('pr-orden').value,
        ...extra
    }).toString();
}

const _prBadgeClase = { A: 'badge-success', B: 'badge-warning', C: 'badge-gray' };

function prBuscar() {
    document.getElementById('pr-tabla-body').innerHTML =
        '<tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=productos_ranking_stats&' + prParams())
        .then(r => r.json())
        .then(s => {
            document.getElementById('pr-st-productos').textContent = s.total_productos ?? 0;
            document.getElementById('pr-st-ingreso').textContent   = money(s.ingreso_total);
            document.getElementById('pr-st-clase-a').textContent   = s.productos_clase_a ?? 0;
            document.getElementById('pr-st-top').textContent       = s.top_nombre ? `${esc(s.top_nombre)} (${money(s.top_ingreso)})` : '—';
        })
        .catch(() => {});

    fetch(API + '?action=productos_ranking&' + prParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];
            document.getElementById('pr-result-count').textContent = rows.length + ' producto(s)';
            if (!rows.length) {
                document.getElementById('pr-tabla-body').innerHTML =
                    '<tr><td colspan="8"><div class="empty-state"><i class="fas fa-ranking-star"></i>Sin ventas en el periodo seleccionado</div></td></tr>';
                return;
            }
            document.getElementById('pr-tabla-body').innerHTML = rows.map(p => `<tr>
                <td style="font-size:.82rem;color:var(--text-muted)">${esc(p.codigo)}</td>
                <td>${esc(p.nombre)}</td>
                <td>${esc(p.categoria)}</td>
                <td class="text-right">${p.cantidad_vendida}</td>
                <td class="text-right"><strong>${money(p.ingreso)}</strong></td>
                <td class="text-right">${money(p.margen)}</td>
                <td class="text-right">${parseFloat(p.pct_acumulado).toFixed(1)}%</td>
                <td style="text-align:center"><span class="badge ${_prBadgeClase[p.clase_abc] || 'badge-gray'}">${esc(p.clase_abc)}</span></td>
            </tr>`).join('');
        })
        .catch(() => showToast('Error al cargar el ranking de productos', 'error'));
}

function prExportar() { repDownload(API + '?action=productos_ranking_exportar&' + prParams()); }

// ================================================================
// ANULACIONES
// ================================================================

function anParams(extra = {}) {
    return new URLSearchParams({
        desde: document.getElementById('an-desde').value,
        hasta: document.getElementById('an-hasta').value,
        ...extra
    }).toString();
}

function anBuscar() {
    document.getElementById('an-tabla-body').innerHTML =
        '<tr><td colspan="6" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';

    fetch(API + '?action=anulaciones_stats&' + anParams())
        .then(r => r.json())
        .then(s => {
            document.getElementById('an-st-total').textContent    = s.total_anuladas ?? 0;
            document.getElementById('an-st-monto').textContent    = money(s.monto_anulado);
            document.getElementById('an-st-vendedor').textContent = s.vendedor_top ? `${esc(s.vendedor_top)} (${s.vendedor_top_count})` : '—';
            document.getElementById('an-st-producto').textContent = s.producto_top ? `${esc(s.producto_top)} (${s.producto_top_count})` : '—';
        })
        .catch(() => {});

    fetch(API + '?action=anulaciones_listar&' + anParams())
        .then(r => r.json())
        .then(data => {
            const rows = Array.isArray(data) ? data : [];
            document.getElementById('an-result-count').textContent = rows.length + ' anulación(es)';
            if (!rows.length) {
                document.getElementById('an-tabla-body').innerHTML =
                    '<tr><td colspan="6"><div class="empty-state"><i class="fas fa-ban"></i>No hay ventas anuladas en el periodo seleccionado</div></td></tr>';
                return;
            }
            document.getElementById('an-tabla-body').innerHTML = rows.map(v => {
                const dt = new Date(v.created_at);
                const fechaStr = dt.toLocaleDateString('es-PE') + ' ' + dt.toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit'});
                return `<tr>
                <td><strong>${esc(v.numero_venta)}</strong></td>
                <td style="font-size:.82rem;color:var(--text-muted)">${fechaStr}</td>
                <td>${esc(v.vendedor)}</td>
                <td class="text-right">${money(v.total)}</td>
                <td style="font-size:.85rem">${esc(v.motivo_anulacion)}</td>
                <td style="font-size:.85rem;color:var(--text-muted)">${esc(v.productos)}</td>
            </tr>`;
            }).join('');
        })
        .catch(() => showToast('Error al cargar las anulaciones', 'error'));
}

function anExportar() { repDownload(API + '?action=anulaciones_exportar&' + anParams()); }

// ================================================================
// STOCK PARALIZADO
// ================================================================

let pzSeleccionados = new Set();
let pzUltimaLista = [];     // lo que devuelve el servidor, sin filtrar
let pzListaFiltrada = [];   // lo que se muestra/pagina, tras aplicar el buscador

// dias_sin_venta queda fijo en 60 por ahora -- el filtro de dias/categoria se
// quito de la UI a pedido del usuario (se reemplaza mas adelante por tarjetas
// nuevas); el buscador de abajo filtra en el cliente sobre lo ya traido.
function pzParams(extra = {}) {
    return new URLSearchParams({
        dias_sin_venta: 60,
        ...extra
    }).toString();
}

function pzFiltrar() {
    const q = document.getElementById('pz-q').value.toLowerCase().trim();
    pzListaFiltrada = !q ? pzUltimaLista : pzUltimaLista.filter(p =>
        (p.nombre || '').toLowerCase().includes(q) || (p.codigo || '').toLowerCase().includes(q)
    );
    document.getElementById('pz-result-count').textContent = pzListaFiltrada.length + ' producto(s)';
    if (!pzListaFiltrada.length) {
        document.getElementById('pz-tabla-body').innerHTML =
            '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-circle-check"></i>No se encontraron productos</div></td></tr>';
        document.getElementById('pz-pagination').innerHTML = '';
        return;
    }
    pzRenderPage(1);
}

function pzActualizarBotonPromo() {
    document.getElementById('pz-btn-crear-promo').disabled = pzSeleccionados.size === 0;
}

// La seleccion (pzSeleccionados) persiste entre paginas -- "check all" solo
// marca/desmarca las filas de la pagina actual, igual que el resto de la
// seleccion visible; el contador y el boton de crear promocion reflejan el
// total acumulado, no solo lo que se ve en pantalla.
function pzToggleAll(checkboxTodos) {
    document.querySelectorAll('.pz-check-item').forEach(cb => {
        cb.checked = checkboxTodos.checked;
        const id = parseInt(cb.dataset.id);
        if (checkboxTodos.checked) pzSeleccionados.add(id); else pzSeleccionados.delete(id);
    });
    pzActualizarBotonPromo();
}

function pzToggleUno(cb) {
    const id = parseInt(cb.dataset.id);
    if (cb.checked) pzSeleccionados.add(id); else pzSeleccionados.delete(id);
    document.getElementById('pz-check-all').checked =
        document.querySelectorAll('.pz-check-item').length > 0 &&
        document.querySelectorAll('.pz-check-item:not(:checked)').length === 0;
    pzActualizarBotonPromo();
}

const PZ_PAGE_SIZE = 50;
let pzPage = 1;

function pzBuscar() {
    pzSeleccionados = new Set();
    pzActualizarBotonPromo();
    pzPage = 1;
    document.getElementById('pz-q').value = '';
    document.getElementById('pz-tabla-body').innerHTML =
        '<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-light)"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    document.getElementById('pz-pagination').innerHTML = '';

    fetch(API + '?action=stock_paralizado&' + pzParams())
        .then(r => r.json())
        .then(data => {
            pzUltimaLista = Array.isArray(data) ? data : [];
            if (!pzUltimaLista.length) {
                document.getElementById('pz-result-count').textContent = '0 producto(s)';
                document.getElementById('pz-tabla-body').innerHTML =
                    '<tr><td colspan="7"><div class="empty-state"><i class="fas fa-circle-check"></i>No hay productos paralizados en este periodo</div></td></tr>';
                return;
            }
            pzFiltrar();
        })
        .catch(() => showToast('Error al cargar el stock paralizado', 'error'));
}

function pzRenderPage(page) {
    pzPage = page;
    const start = (page - 1) * PZ_PAGE_SIZE;
    const slice = pzListaFiltrada.slice(start, start + PZ_PAGE_SIZE);

    document.getElementById('pz-tabla-body').innerHTML = slice.map(p => `<tr>
        <td><input type="checkbox" class="pz-check-item" data-id="${p.id}" ${pzSeleccionados.has(p.id) ? 'checked' : ''} onchange="pzToggleUno(this)"></td>
        <td style="font-size:.82rem;color:var(--text-muted)">${esc(p.codigo)}</td>
        <td>${esc(p.nombre)}</td>
        <td>${esc(p.categoria)}</td>
        <td class="text-right">${p.stock}</td>
        <td class="text-right"><strong>${money(p.valor_inventario)}</strong></td>
        <td style="font-size:.85rem;color:var(--text-muted)">${p.ultima_venta ? new Date(p.ultima_venta).toLocaleDateString('es-PE') : 'Nunca'}</td>
    </tr>`).join('');

    document.getElementById('pz-check-all').checked =
        slice.length > 0 && slice.every(p => pzSeleccionados.has(p.id));

    pzRenderPagination(pzListaFiltrada.length, page);
}

function pzRenderPagination(total, page) {
    const pages = Math.ceil(total / PZ_PAGE_SIZE);
    const el = document.getElementById('pz-pagination');
    if (pages <= 1) { el.innerHTML = ''; return; }

    const shown = new Set([1, pages]);
    for (let i = Math.max(1, page - 1); i <= Math.min(pages, page + 1); i++) shown.add(i);
    const sorted = [...shown].sort((a, b) => a - b);

    const items = [];
    let prev = 0;
    sorted.forEach(n => {
        if (n - prev > 1) items.push('...');
        items.push(n);
        prev = n;
    });

    let html = `<button class="pg-btn" onclick="pzRenderPage(${page - 1})" ${page === 1 ? 'disabled' : ''}>&#8249;</button>`;
    items.forEach(item => {
        if (item === '...') {
            html += `<span class="pg-ellipsis">…</span>`;
        } else {
            html += `<button class="pg-btn${item === page ? ' active' : ''}" onclick="pzRenderPage(${item})">${item}</button>`;
        }
    });
    html += `<button class="pg-btn" onclick="pzRenderPage(${page + 1})" ${page === pages ? 'disabled' : ''}>&#8250;</button>`;

    el.innerHTML = html;
}

function pzExportar() { repDownload(API + '?action=stock_paralizado_exportar&' + pzParams()); }

// La gestion de Promociones vive ahora en el modulo Inventario. Este boton
// guarda los productos seleccionados en sessionStorage y redirige a
// Inventario -> tab Promociones, que abre el modal de "Nueva Promoción" ya
// precargado con ellos (ver inventario/index.php: pmConsumirPreseleccion()).
function pzAbrirPromoConSeleccionados() {
    if (!pzSeleccionados.size) return;
    const productos = (pzUltimaLista || [])
        .filter(p => pzSeleccionados.has(p.id))
        .map(p => ({ id: p.id, nombre: p.nombre, codigo: p.codigo }));
    try {
        sessionStorage.setItem('promo_preseleccion', JSON.stringify(productos));
    } catch (e) { /* modo privado: seguimos igual, abrira el modal vacio */ }
    window.location.href = BASE + 'modules/inventario/index.php?tab=promociones&promo=nueva';
}

// NOTA: la gestión de Promociones (listado, alta y activar/desactivar) se
// movió al módulo Inventario (modules/inventario/index.php, tab Promociones).
// Aquí solo queda el atajo pzAbrirPromoConSeleccionados(), que redirige allá.

let _pzBuscarTimer;
document.getElementById('pz-q').addEventListener('input', () => {
    clearTimeout(_pzBuscarTimer);
    _pzBuscarTimer = setTimeout(pzFiltrar, 200);
});

// ================================================================
// TOASTS
// ================================================================
function showToast(msg, type = 'info') {
    const icons = { success: 'check-circle', error: 'exclamation-circle', info: 'info-circle' };
    const toast = document.createElement('div');
    toast.className = `app-toast ${type}`;
    toast.innerHTML = `<i class="fas fa-${icons[type] || 'info-circle'}"></i> ${msg}`;
    document.getElementById('toast-container').appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

// ================================================================
// INIT
// ================================================================
ccCargarProveedores();
ccBuscar();
_repTabLoaded.costos = true;
</script>

<?php include '../../includes/footer.php'; ?>

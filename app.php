<?php
session_start();
if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DIMEXA - Reportes y Seguimiento</title>
    <script src="offline_resources/tailwind.js"></script>
    <link rel="stylesheet" href="offline_resources/all.min.css">
    <script src="offline_resources/chart.js"></script>
    <script src="offline_resources/chartjs-plugin-datalabels.js"></script>
    <script src="offline_resources/xlsx.full.min.js"></script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .fila-resumen-fecha { cursor: pointer; transition: background 0.15s; }
        .fila-resumen-fecha:hover { background-color: #f0fdf4; }
        .estado-badge { padding: 2px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .estado-despachado { background: #dbeafe; color: #1e40af; }
        .estado-reparto { background: #fef3c7; color: #92400e; }
        .estado-entregado { background: #d1fae5; color: #065f46; }
        .estado-pendiente { background: #f3f4f6; color: #4b5563; }
        .estado-anulado { background: #fee2e2; color: #991b1b; }
        .metric-card { transition: all 0.2s; cursor: pointer; }
        .metric-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .foto-entrega { max-width: 80px; max-height: 80px; border-radius: 8px; cursor: pointer; object-fit: cover; }
        .foto-entrega:hover { opacity: 0.8; }
        .tab-btn { transition: all 0.2s; }
        .tab-btn.active { background: #1e40af; color: white; }
        .tab-btn:not(.active):hover { background: #e5e7eb; }
        .kpi-card { transition: all 0.2s; }
        .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .pestana { display: block; }
        .pestana.hidden { display: none; }
        .cumplimiento-tiempo { color: #10b981; font-weight: 600; }
        .cumplimiento-retrasado { color: #ef4444; font-weight: 600; }
        .tabla-seguimiento-wrapper { overflow-x: auto; position: relative; max-width: 100%; scroll-behavior: smooth; }
        .fila-seleccionada { background-color: #dbeafe !important; }
        .mapa-simple { width: 100%; height: 100%; background: #f0f4f8; border-radius: 8px; position: relative; overflow: hidden; min-height: 256px; }
        .mapa-simple canvas { width: 100%; height: 100%; display: block; }
        .bg-blue-50 { background: #eff6ff; }
        .bg-indigo-50 { background: #eef2ff; }
        .bg-amber-50 { background: #fffbeb; }
        .bg-emerald-50 { background: #ecfdf5; }
        .fila-48horas { background-color: #fef9c3 !important; }
        .fila-48horas:hover { background-color: #fde68a !important; }
        .fila-72horas { background-color: #fecaca !important; }
        .fila-72horas:hover { background-color: #fca5a5 !important; }
        .filtro-checkbox-group { display: flex; flex-wrap: wrap; gap: 6px 16px; align-items: center; }
        .filtro-checkbox-group label { display: flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; color: #475569; cursor: pointer; }
        .filtro-checkbox-group label:hover { color: #1e293b; }
        .filtro-checkbox-group input[type="checkbox"] { width: 14px; height: 14px; accent-color: #dc2626; cursor: pointer; }
        .badge-filtro-activo { background: #dc2626; color: white; border-radius: 12px; padding: 0px 8px; font-size: 9px; font-weight: 700; }
        .fila-hora-clickeable { cursor: pointer; transition: background 0.15s; }
        .fila-hora-clickeable:hover { background-color: #dbeafe !important; }
        .th-mayuscula { text-transform: uppercase; font-size: 10px; letter-spacing: 0.5px; }
        .btn-pendientes-ordenado { transition: all 0.2s; }
        .btn-pendientes-ordenado:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3); }
        .modal-pendientes-table { font-size: 11px; }
        .modal-pendientes-table th { background: #f1f5f9; position: sticky; top: 0; z-index: 10; padding: 6px 8px; border-bottom: 2px solid #e2e8f0; text-transform: uppercase; font-size: 9px; letter-spacing: 0.3px; color: #475569; }
        .modal-pendientes-table td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; }
        .modal-pendientes-table tr:hover { background: #f8fafc; }
        .modal-pendientes-table .col-cliente { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .modal-pendientes-table .col-provincia { max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .fila-transportista { cursor: pointer; transition: background 0.15s; }
        .fila-transportista:hover { background-color: #fef3c7 !important; }
        .menu-desplegable { animation: fadeInDown 0.15s ease-out; }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* ============ SISTEMA DE TOASTS ============ */
#toastContainer { position: fixed; bottom: 20px; right: 20px; z-index: 99999; display: flex; flex-direction: column; gap: 10px; pointer-events: none; }
.toast-item { pointer-events: auto; min-width: 300px; max-width: 450px; padding: 12px 16px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); display: flex; align-items: flex-start; gap: 12px; transform: translateX(120%); transition: transform 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55), opacity 0.2s; opacity: 0; color: white; font-size: 13px; }
.toast-item.show { transform: translateX(0); opacity: 1; }
.toast-success { background: linear-gradient(135deg, #10b981, #059669); }
.toast-error { background: linear-gradient(135deg, #ef4444, #dc2626); }
.toast-warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
.toast-info { background: linear-gradient(135deg, #3b82f6, #2563eb); }
.toast-critical { background: linear-gradient(135deg, #dc2626, #991b1b); animation: pulseCritical 1.5s infinite; }
@keyframes pulseCritical { 0%, 100% { box-shadow: 0 10px 30px rgba(220,38,38,0.5); } 50% { box-shadow: 0 10px 40px rgba(220,38,38,0.9); } }
.toast-icon { font-size: 20px; flex-shrink: 0; }
.toast-body { flex: 1; min-width: 0; }
.toast-title { font-weight: 700; font-size: 13px; margin-bottom: 2px; }
.toast-msg { font-size: 11px; opacity: 0.95; line-height: 1.3; }
.toast-close { background: rgba(255,255,255,0.2); border: none; color: white; width: 20px; height: 20px; border-radius: 50%; cursor: pointer; font-size: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.toast-close:hover { background: rgba(255,255,255,0.35); }

/* ============ BANNER CRÍTICO ============ */
#bannerAlertasCriticas { position: sticky; top: 0; z-index: 49; background: linear-gradient(90deg, #dc2626, #ea580c, #dc2626); background-size: 200% 100%; animation: gradientMove 3s linear infinite; color: white; padding: 10px 16px; display: none; box-shadow: 0 4px 15px rgba(220,38,38,0.4); }
#bannerAlertasCriticas.visible { display: block; }
@keyframes gradientMove { 0% { background-position: 0% 50%; } 100% { background-position: 200% 50%; } }
.banner-content { max-width: 1400px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.banner-icon { font-size: 22px; animation: pulseIcon 1.5s infinite; }
@keyframes pulseIcon { 0%,100% { transform: scale(1); } 50% { transform: scale(1.15); } }
.banner-text { flex: 1; min-width: 200px; }
.banner-title { font-weight: 800; font-size: 13px; margin-bottom: 2px; }
.banner-detail { font-size: 11px; opacity: 0.95; }
.banner-btn { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer; transition: all 0.15s; }
.banner-btn:hover { background: rgba(255,255,255,0.35); }

/* ============ CAMPANA ============ */
#btnCampanaAlertas { position: relative; background: #1e293b; border: 1px solid #334155; color: white; padding: 6px 10px; border-radius: 8px; cursor: pointer; font-size: 14px; transition: all 0.15s; }
#btnCampanaAlertas:hover { background: #334155; }
#btnCampanaAlertas.has-alerts { background: #dc2626; border-color: #ef4444; animation: pulseIcon 1.5s infinite; }
#badgeCampana { position: absolute; top: -6px; right: -6px; background: #fbbf24; color: #78350f; font-size: 9px; font-weight: 900; min-width: 18px; height: 18px; border-radius: 9px; display: none; align-items: center; justify-content: center; padding: 0 4px; border: 2px solid #0f172a; }

/* PANEL DE ALERTAS  */
#panelAlertas { position: fixed; top: 60px; right: 20px; width: 420px; max-height: 80vh; background: white; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); z-index: 9998; display: none; flex-direction: column; overflow: hidden; border: 1px solid #e2e8f0; }
#panelAlertas.visible { display: flex; }
.panel-header { background: linear-gradient(135deg, #1e293b, #334155); color: white; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; }
.panel-header h3 { font-size: 13px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
.panel-tabs { display: flex; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; padding: 4px; gap: 2px; }
.panel-tab { flex: 1; padding: 6px 8px; border: none; background: transparent; border-radius: 6px; font-size: 10px; font-weight: 700; cursor: pointer; color: #64748b; transition: all 0.15s; }
.panel-tab.active { background: white; color: #0f172a; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
.panel-tab .count { background: #dc2626; color: white; padding: 1px 5px; border-radius: 8px; font-size: 9px; margin-left: 4px; }
.panel-body { flex: 1; overflow-y: auto; padding: 8px; background: #f8fafc; }
.alert-item { background: white; border-radius: 8px; padding: 10px; margin-bottom: 6px; border-left: 3px solid; cursor: pointer; transition: all 0.15s; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
.alert-item:hover { transform: translateX(2px); box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
.alert-item.nivel-alto { border-color: #dc2626 !important; background: #fef2f2 !important; }
.alert-item.nivel-medio { border-color: #f59e0b !important; background: #fffbeb !important; }
.alert-item.nivel-bajo { border-color: #3b82f6 !important; background: #eff6ff !important; }
.alert-item.nivel-alto { border-color: #dc2626 !important; background: #fef2f2 !important; }
.alert-item.nivel-medio { border-color: #f59e0b !important; background: #fffbeb !important; }

.alert-item-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; }
.alert-item-title { font-size: 12px; font-weight: 800; color: #0f172a; }
.alert-item-msg { font-size: 11px; color: #475569; line-height: 1.4; }
.alert-item-badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; text-transform: uppercase; margin-top: 4px; }

.badge-alto { background: #fee2e2; color: #991b1b; }
.badge-medio { background: #fef3c7; color: #92400e; }
.badge-bajo { background: #dbeafe; color: #1e40af; }
.panel-footer { padding: 10px 12px; background: white; border-top: 1px solid #e2e8f0; display: flex; gap: 6px; }
.panel-footer button { flex: 1; padding: 7px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer; border: none; transition: all 0.15s; }
.btn-reanalizar { background: #3b82f6; color: white; }
.btn-reanalizar:hover { background: #2563eb; }
.btn-config { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
.btn-config:hover { background: #e2e8f0; }
.panel-empty { text-align: center; padding: 40px 20px; color: #94a3b8; }
.panel-empty-icon { font-size: 40px; margin-bottom: 8px; opacity: 0.5; }
.panel-empty-text { font-size: 12px; font-weight: 600; }

/*  TABLA DE ALERTA PERSONAL /
.tabla-alerta-personal { width: 100%; font-size: 11px; border-collapse: collapse; }
.tabla-alerta-personal th { background: #f1f5f9; padding: 6px 8px; text-align: left; font-weight: 800; font-size: 9px; text-transform: uppercase; color: #475569; border-bottom: 2px solid #e2e8f0; }
.tabla-alerta-personal td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; color: #334155; }
.tabla-alerta-personal tr:hover { background: #fef3c7; }
.nombre-colab { font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 6px; }
.foto-mini { width: 24px; height: 24px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; }
        
/* CORRECCIÓN PARA EL SCROLL DE PENDIENTES */
#contenedorTablaPendientes thead th {
    position: sticky !important;
    top: 0 !important;
    z-index: 9999 !important;
    background-color: #f1f5f9 !important;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1) !important;
}
    </style>
    
</head>
<body class="bg-slate-100 text-slate-800 font-sans min-h-screen pb-10">

    <!-- HEADER -->
    <header class="bg-slate-900 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-2.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-3">
                    <img src="logo.png" alt="DIMEXA" class="w-9 h-9 object-contain">
                        <h1 class="text-base font-bold tracking-wide">DIMEXA - Reportes y Seguimiento</h1>
                     </div>
                <nav class="flex bg-slate-800 p-1 rounded-lg text-xs font-semibold">
                    <button id="btn-tab-dash" onclick="cambiarPestana('dashboard')" class="tab-btn active px-3 py-1.5 rounded-md bg-blue-600 text-white flex items-center gap-1.5">
                        <span>📊</span> Dashboard
                    </button>
                    <button id="btn-tab-seguimiento" onclick="cambiarPestana('seguimiento')" class="tab-btn px-3 py-1.5 rounded-md text-slate-300 hover:text-white flex items-center gap-1.5">
                        <span>🚚</span> Seguimiento
                    </button>
                    <button id="btn-tab-entregas" onclick="cambiarPestana('entregas')" class="tab-btn px-3 py-1.5 rounded-md text-slate-300 hover:text-white flex items-center gap-1.5">
                        <span>📈</span> Dashboard Entregas
                    </button>
                    <button id="btn-tab-table" onclick="cambiarPestana('tabla')" class="tab-btn px-3 py-1.5 rounded-md text-slate-300 hover:text-white flex items-center gap-1.5">
                        <span>📋</span> Editar Datos
                    </button>
                </nav>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">

                <label class="bg-blue-600 hover:bg-blue-700 text-white px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer transition flex items-center gap-1.5">
                    <span>📄</span>
                    <span>CARGAR PEDIDOS (.xlsx)</span>
                    <input type="file" id="inputExcel" accept=".xlsx, .xls" class="hidden" onchange="cargarExcelPedidos(event)">
                </label>

                <label class="bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer transition flex items-center gap-1.5">
                    <span>👥</span>
                    <span>Usuarios (.xlsx)</span>
                    <input type="file" id="inputUsuariosExcel" accept=".xlsx, .xls" class="hidden" onchange="cargarExcelUsuarios(event)">
                </label>

                <label class="bg-amber-600 hover:bg-amber-700 text-white px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer transition flex items-center gap-1.5">
                    <span>📁</span>
                    <span>Fotos</span>
                    <input type="file" id="inputFotos" webkitdirectory directory multiple class="hidden" onchange="cargarFotos(event)">
                </label>
                <span id="lblFotos" class="text-slate-400 italic text-[11px]">(0 fotos)</span>

                <label class="bg-purple-600 hover:bg-purple-700 text-white px-2.5 py-1.5 rounded-lg font-semibold cursor-pointer transition flex items-center gap-1.5">
                    <span>📄</span>
                    <span>Cargar Seguimiento</span>
                    <input type="file" id="inputSeguimiento" accept=".xlsx, .xls" class="hidden" onchange="cargarSeguimientoLocal(event)">
                </label>
                <button id="btnCampanaAlertas" onclick="togglePanelAlertas()" title="Centro de alertas">
    <span>🔔</span>
    <span id="badgeCampana">0</span>
</button>

                <button onclick="sincronizarDespachos()" class="bg-fuchsia-600 hover:bg-fuchsia-700 text-white px-2.5 py-1.5 rounded-lg font-semibold transition flex items-center gap-1.5">
                    <span>🔄</span> Sincronizar Despachos
                </button>

                <div class="relative">
                    <button onclick="toggleMenu('menuAcciones'); event.stopPropagation();" class="bg-slate-700 hover:bg-slate-800 text-white px-3 py-1.5 rounded-lg font-semibold transition flex items-center gap-1.5">
                        <span>⚙️</span>
                        <span>ACCIONES</span>
                        <span class="text-[9px] opacity-80">▼</span>
                    </button>
                    <div id="menuAcciones" class="hidden menu-desplegable absolute right-0 top-full mt-1 bg-white rounded-lg shadow-2xl border border-slate-200 min-w-[280px] z-[100] py-1">
                        <button onclick="abrirModalFeriados(); toggleMenu('menuAcciones');" class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-orange-50 transition text-left">
                            <span class="text-lg">📅</span>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-slate-800">Habilitar feriado trabajado</p>
                                <p class="text-[10px] text-slate-500">Marcar feriados como laborables</p>
                            </div>
                            <span id="badge-feriados-trab" class="bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full text-[9px] font-black">0</span>
                        </button>
                        <label class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-teal-50 transition cursor-pointer text-left">
                            <span class="text-lg">🕐</span>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-slate-800">Cargar Lead Times</p>
                                <p class="text-[10px] text-slate-500">Tiempos estimados por provincia</p>
                            </div>
                            <input type="file" id="inputLeadTimes" accept=".xlsx, .xls" class="hidden" onchange="cargarLeadTimes(event); toggleMenu('menuAcciones');">
                        </label>
                        <hr class="my-1 border-slate-100">
                        <button onclick="exportarSeguimientoExcel(); toggleMenu('menuAcciones');" class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-emerald-50 transition text-left">
                            <span class="text-lg">⬇️</span>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-slate-800">Exportar Seguimiento</p>
                                <p class="text-[10px] text-slate-500">Descargar Excel de seguimiento</p>
                            </div>
                        </button>
                        <button onclick="exportarExcelModificado(); toggleMenu('menuAcciones');" class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-rose-50 transition text-left">
                            <span class="text-lg">📄</span>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-slate-800">Exportar Pedidos</p>
                                <p class="text-[10px] text-slate-500">Descargar Excel de pedidos</p>
                            </div>
                        </button>
                        <hr class="my-1 border-slate-100">
                        <button onclick="if(confirm('¿Recargar la página y perder los datos?')){location.reload();}" class="w-full flex items-center gap-3 px-4 py-2.5 hover:bg-red-50 transition text-left">
                            <span class="text-lg">🔄</span>
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-red-700">Recargar página</p>
                                <p class="text-[10px] text-slate-500">Se perderán los datos cargados</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- BANNER DE ALERTAS CRÍTICAS -->
<div id="bannerAlertasCriticas">
    <div class="banner-content">
        <div class="banner-icon">🚨</div>
        <div class="banner-text">
            <div class="banner-title" id="bannerTitulo">Alertas críticas detectadas</div>
            <div class="banner-detail" id="bannerDetail">—</div>
        </div>
        <div class="banner-actions">
            <button class="banner-btn" onclick="togglePanelAlertas()">Ver detalle</button>
            <button class="banner-btn" onclick="silenciarBannerHasta()">Silenciar 15m</button>
        </div>
    </div>
</div>

    <!-- PESTAÑA DASHBOARD -->
    <div id="pestana-dashboard" class="pestana">
        <section class="max-w-7xl mx-auto px-4 mt-4">
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <label>Desde:</label>
                        <input type="date" id="fInicio" class="border rounded px-2 py-1 text-slate-700" onchange="procesarDashboard()">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Hasta:</label>
                        <input type="date" id="fFin" class="border rounded px-2 py-1 text-slate-700" onchange="procesarDashboard()">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Departamento:</label>
                        <select id="fDepartamento" class="border rounded px-2 py-1 text-slate-700" onchange="procesarDashboard(); renderProductividadPicking(); renderDigVsImp();">
                            <option value="TODOS">TODOS LOS DEPARTAMENTOS</option>
                        </select>
                    </div>
                </div>
                <button onclick="abrirModalIndicadoresAvanzados()" class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white px-3 py-1.5 rounded-lg font-bold text-xs transition flex items-center gap-1.5 shadow-md border border-indigo-400">
                    <span>📊</span> VER MÁS
                </button>
                <div class="flex items-center gap-2">
                    <button onclick="limpiarFiltros()" class="text-xs text-slate-500 hover:underline">BORRAR FILTROS</button>
                    <button onclick="abrirModalPendientesOrdenado()" class="btn-pendientes-ordenado bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg font-bold text-xs transition flex items-center gap-1.5 shadow-md border border-red-500">
                        <span>⏳</span> PENDIENTES DE ORDENADO
                        <span id="badge-pendientes" class="bg-white text-red-600 px-1.5 py-0.5 rounded-full text-[9px] font-black ml-0.5">0</span>
                    </button>
                </div>
            </div>
        </section>

        <main class="max-w-7xl mx-auto px-4 mt-4 space-y-6">
            <div>
                <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-2">
                    <span>📚</span> INDICADORES GLOBALES <span class="text-[10px] text-blue-600 normal-case">(Doble clic para ver detalle)</span>
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <div ondblclick="abrirModalDetalleFiltroSituacion('DIGITADO')" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">Digitado Total</p>
                        <p id="sit-digitado" class="text-xl font-black text-slate-700">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('IMPRESO')" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">IMPRESO</p>
                        <p id="sit-impreso" class="text-xl font-black text-blue-600">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('RECEPCIONADO')" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">RECEPCIONADO</p>
                        <p id="sit-recepcionado" class="text-xl font-black text-indigo-600">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('PREPARADO')" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">PREPARADO</p>
                        <p id="sit-preparado" class="text-xl font-black text-violet-600">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('EMBALADO')" class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[10px] font-semibold text-slate-400 uppercase">EMBALADO</p>
                        <p id="sit-embalado" class="text-xl font-black text-amber-600">0</p>
                    </div>
                </div>
            </div>

            <div>
                <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-2">
                    <span>📈</span> INDICADORES DE OPERATIVIDAD POR DIA <span class="text-[10px] text-blue-600 normal-case">(Doble clic para ver detalle)</span>
                </h2>
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-10 gap-2.5">
                    <div ondblclick="abrirModalDetalleMetrica('digitado')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Digitados</p>
                        <p id="card-f-digitado" class="text-lg font-black text-slate-800">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleMetrica('impreso')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Impresos</p>
                        <p id="card-f-impreso" class="text-lg font-black text-blue-600">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleMetrica('recepcion')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Recepcionados</p>
                        <p id="card-f-recepcion" class="text-lg font-black text-slate-800">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleMetrica('preparado')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Preparados</p>
                        <p id="card-f-preparado" class="text-lg font-black text-slate-800">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleMetrica('embalado')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Embalados</p>
                        <p id="card-f-embalado" class="text-lg font-black text-slate-800">0</p>
                    </div>
                    <div ondblclick="abrirModalDetalleMetrica('despacho')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-blue-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Despachados</p>
                        <p id="card-f-despacho" class="text-lg font-black text-slate-800">0</p>
                    </div>
                    <div class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">Lead Time Promedio Picking</p>
                        <p id="card-leadtime-picking" class="text-sm font-black text-indigo-600">0h 0m</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('REDESPACHO')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-orange-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">🔁 Redesp. / Reprog.</p>
                        <p id="sit-redespacho" class="text-lg font-black text-orange-600">0</p>
                        <p id="tasa-redespacho" class="text-[9px] font-bold text-orange-500 mt-0.5">0% del despacho</p>
                    </div>
                    <div ondblclick="abrirModalDetalleFiltroSituacion('DEVOLUCION')" class="bg-white p-2.5 rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:border-rose-400 transition metric-card">
                        <p class="text-[9px] font-semibold text-slate-400 uppercase">↩️ Devoluciones</p>
                        <p id="sit-devoluciones" class="text-lg font-black text-rose-600">0</p>
                        <p id="tasa-devolucion" class="text-[9px] font-bold text-rose-500 mt-0.5">0% del despacho</p>
                    </div>
                    <div class="bg-white p-2.5 rounded-xl border border-red-200 shadow-sm metric-card cursor-pointer hover:border-red-400 transition" ondblclick="abrirModalDetalleAnulados()" title="Pedidos anulados sobre el total cargado">
                        <p class="text-[9px] font-semibold text-red-400 uppercase">🚫 % Anulados</p>
                        <p id="tasa-anulados" class="text-lg font-black text-red-600">0%</p>
                        <p id="tasa-anulados-detalle" class="text-[8px] text-slate-400 mt-0.5">0 de 0</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <h3 class="text-xs font-bold text-slate-600 uppercase mb-2 text-center">% Cumplimiento (Embalaje vs F. Impresión)</h3>
                    <div class="flex items-center justify-between gap-2">
                        <div class="w-36 h-28 relative flex items-center justify-center">
                            <canvas id="gaugeChart"></canvas>
                            <div class="absolute bottom-0 w-12 h-12 bg-white rounded-full shadow border border-slate-200 flex flex-col items-center justify-center z-10">
                                <span id="gaugeEmbaladosNum" class="text-xs font-black text-slate-800">0</span>
                                <span class="text-[7px] font-bold text-slate-400 uppercase">Emb.</span>
                            </div>
                        </div>
                        <div class="flex-1 space-y-2 text-xs border-l pl-3">
                            <div><p class="text-[10px] text-slate-400 font-semibold uppercase">Embalados (Avance)</p><p id="gaugeEmbaladosVal" class="font-black text-emerald-600 text-sm">0</p></div>
                            <div><p class="text-[10px] text-slate-400 font-semibold uppercase">F. Impresión (Meta)</p><p id="gaugeMetaVal" class="font-bold text-slate-700 text-xs">0</p></div>
                            <div><p class="text-[10px] text-slate-400 font-semibold uppercase">Cumplimiento</p><p id="gaugePercentage" class="font-black text-indigo-600 text-sm">0%</p></div>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm md:col-span-2 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-bold text-slate-600 uppercase">Histórico Diario</h3>
                        <div class="flex items-center gap-1.5 text-[11px]">
                            <label class="text-slate-500 font-semibold">Tipo:</label>
                            <select id="selTipoGraficaHistorico" onchange="renderHistoricoChart(lastHistoricoMap)" class="border rounded px-1.5 py-0.5 bg-slate-50 font-semibold text-slate-700">
                                <option value="line" selected>Líneas</option>
                                <option value="bar">Barras</option>
                            </select>
                        </div>
                    </div>
                    <div class="h-44"><canvas id="historicoChart"></canvas></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                        <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📈</span> Picking --> Avance diario</h3>
                        <div class="flex items-center gap-1 text-[11px]">
                            <label class="text-slate-500 font-semibold">Métrica:</label>
                            <select id="selFiltroMetricaPicking" onchange="renderRankingPicking(lastPickingDataMap)" class="border rounded px-1.5 py-0.5 text-[11px] bg-slate-50">
                                <option value="pedidos" selected>N° de Pedidos</option>
                                <option value="sku">N° de SKUs</option>
                                <option value="cantidad">N° de Cantidades</option>
                                <option value="leadTime">Lead Time (h)</option>
                            </select>
                        </div>
                    </div>
                    <div class="h-80"><canvas id="chartPicking"></canvas></div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
                        <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📈</span> Packing --> Avance Diario</h3>
                        <div class="flex items-center gap-1 text-[11px]">
                            <label class="text-slate-500 font-semibold">Métrica:</label>
                            <select id="selFiltroMetricaPacking" onchange="renderRankingPacking(lastPackingDataMap)" class="border rounded px-1.5 py-0.5 text-[11px] bg-slate-50">
                                <option value="pedidos" selected>N° de Pedidos</option>
                                <option value="sku">N° de SKUs</option>
                                <option value="cantidad">N° de Cantidades</option>
                            </select>
                        </div>
                    </div>
                    <div class="h-80"><canvas id="chartPacking"></canvas></div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-2">
                    <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📊</span> Aporte de Productividad por Colaborador</h3>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <label>Tipo:</label>
                        <select id="prodTipoSelect" onchange="renderProductividadPicking()" class="border rounded px-2 py-1 text-slate-700">
                            <option value="picking">Picking</option>
                            <option value="packing">Packing</option>
                        </select>
                        <label>Desde:</label>
                        <input type="date" id="prodFechaInicio" class="border rounded px-2 py-1 text-slate-700" onchange="renderProductividadPicking()">
                        <label>Hasta:</label>
                        <input type="date" id="prodFechaFin" class="border rounded px-2 py-1 text-slate-700" onchange="renderProductividadPicking()">
                        <label>Métrica:</label>
                        <select id="prodMetricaSelect" onchange="renderProductividadPicking()" class="border rounded px-2 py-1 text-slate-700">
                            <option value="pedidos">% Por N° Pedidos</option>
                            <option value="sku">% Por N° SKUs</option>
                            <option value="cantidad">% Por N° Cantidades</option>
                        </select>
                        <button onclick="abrirModalFelicitar()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1.5 shadow-sm">
                            <span>🏆</span> FELICITAR
                        </button>
                        <button onclick="abrirModalAmpliarProductividad()" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1.5 shadow-sm">
                            <span>⬜</span> Ampliar
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
                    <div class="h-72 md:col-span-2"><canvas id="chartProductividad"></canvas></div>
                    <div class="max-h-72 overflow-y-auto custom-scrollbar border rounded-lg p-2 bg-slate-50">
                        <table class="w-full text-xs text-left">
                            <thead class="text-slate-500 font-bold border-b"><tr><th class="p-1">Usuario</th><th class="p-1 text-right">Valor</th><th class="p-1 text-right">Aporte %</th></tr></thead>
                            <tbody id="tb-productividad" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
                    <div class="flex items-center justify-between border-b pb-2">
                        <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📦</span> Tabla Ranking Picking <span class="text-[10px] text-blue-600 font-normal">(Todos los ítems)</span></h3>
                        <div class="flex items-center gap-2">
                            <button onclick="abrirModalAmpliarTabla('picking')" class="bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 px-2 py-1 rounded text-[10px] font-bold transition flex items-center gap-1 border border-slate-200 shadow-sm"><span>⬜</span> Ampliar</button>
                            <select id="sortPicking" onchange="procesarDashboard()" class="text-[11px] border rounded px-1.5 py-0.5">
                                <option value="pedidos">Ordenar por Pedidos</option>
                                <option value="sku">Ordenar por SKUs</option>
                                <option value="cantidad">Ordenar por Unidades</option>
                                <option value="leadTime" selected>Ordenar por Lead Time Prom.</option>
                            </select>
                        </div>
                    </div>
                    <div class="max-h-80 overflow-y-auto custom-scrollbar">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-semibold sticky top-0">
                                <tr><th class="p-1.5">N°</th><th class="p-1.5">Colaborador</th><th class="p-1.5 text-center">Pedidos</th><th class="p-1.5 text-center">SKUs</th><th class="p-1.5 text-right">Cant.</th><th class="p-1.5 text-right">L.Time Prom.</th></tr>
                            </thead>
                            <tbody id="tb-picking" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-3">
                    <div class="flex items-center justify-between border-b pb-2">
                        <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📦</span> Tabla Ranking Packing <span class="text-[10px] text-blue-600 font-normal">(Todos los ítems)</span></h3>
                        <div class="flex items-center gap-2">
                            <button onclick="abrirModalAmpliarTabla('packing')" class="bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 px-2 py-1 rounded text-[10px] font-bold transition flex items-center gap-1 border border-slate-200 shadow-sm"><span>⬜</span> Ampliar</button>
                            <select id="sortPacking" onchange="procesarDashboard()" class="text-[11px] border rounded px-1.5 py-0.5">
                                <option value="pedidos">Ordenar por Pedidos</option>
                                <option value="sku">Ordenar por SKUs</option>
                                <option value="cantidad">Ordenar por Unidades</option>
                            </select>
                        </div>
                    </div>
                    <div class="max-h-80 overflow-y-auto custom-scrollbar">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-semibold sticky top-0">
                                <tr><th class="p-1.5">#</th><th class="p-1.5">Colaborador</th><th class="p-1.5 text-center">Pedidos</th><th class="p-1.5 text-center">SKUs</th><th class="p-1.5 text-right">Cant.</th></tr>
                            </thead>
                            <tbody id="tb-packing" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between border-b pb-2 mb-2">
                        <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📍</span> Despacho por Departamento <span class="text-[9px] text-blue-600 font-normal">(Doble clic → transportistas)</span></h3>
                        <button onclick="abrirModalAmpliarTabla('departamentos')" class="bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 px-2 py-1 rounded text-[10px] font-bold transition flex items-center gap-1 border border-slate-200 shadow-sm"><span>⬜</span> Ver Todos</button>
                    </div>
                    <div class="max-h-64 overflow-y-auto custom-scrollbar">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 font-semibold sticky top-0"><tr><th class="p-1.5">Departamento</th><th class="p-1.5 text-center">Pedidos</th><th class="p-1.5 text-right">Bultos</th></tr></thead>
                            <tbody id="tb-departamentos" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col">
                    <h3 class="font-bold text-xs text-slate-700 border-b pb-2 mb-2">Cobertura Nacional (Dashboard)</h3>
                    <div id="mapaDashboard" class="mapa-simple" style="width:100%;height:320px;min-height:320px;"></div>
                    <span class="text-[9px] text-slate-400 mt-1 italic">MAPA DE DISTRIBUCION.</span>
                </div>
            </div>

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm mt-6">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <h3 class="font-bold text-sm text-slate-700 flex items-center gap-1.5 whitespace-nowrap">
                        <span>🕐</span> Avance por Horas por Proceso
                        <span class="text-[10px] text-blue-600 font-normal">(Doble clic en hora para ver detalle)</span>
                    </h3>
                    <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-1.5 rounded-lg border border-slate-200 flex-1">
                        <label>Proceso:</label>
                        <select id="selProcesoHoras" onchange="renderAvancePorHorasIndependiente()" class="border rounded px-2 py-1 text-slate-700 text-[11px]">
                            <option value="recepcionado">Recepcionado</option>
                            <option value="preparado">Preparado</option>
                            <option value="embalado" selected>Embalado</option>
                            <option value="despacho">Despachado</option>
                        </select>
                        <label class="ml-1">Modo:</label>
                        <select id="selModoAvanceHoras" onchange="toggleFechasAvanceHoras(); renderAvancePorHorasIndependiente()" class="border rounded px-2 py-1 text-slate-700 text-[11px]">
                            <option value="rango" selected>📊 Rango de fechas</option>
                            <option value="comparar">🔀 Comparar fechas</option>
                        </select>
                        <div id="grupoTipoGraficoComparar" style="display:none;">
                            <label class="ml-1">Gráfico:</label>
                            <select id="selTipoGraficaCompararHoras" onchange="renderAvancePorHorasIndependiente()" class="border rounded px-2 py-1 text-slate-700 font-semibold text-[11px]">
                                <option value="line" selected>📈 Líneas</option>
                                <option value="bar">📊 Barras</option>
                                <option value="boxplot">📦 Boxplot</option>
                            </select>
                        </div>
                        <div id="grupoFechasRangoAvance" class="flex items-center gap-1">
                            <label>Desde:</label>
                            <input type="date" id="fHorasInicio" class="border rounded px-2 py-1 text-slate-700" onchange="renderAvancePorHorasIndependiente()" style="width:120px">
                            <label>Hasta:</label>
                            <input type="date" id="fHorasFin" class="border rounded px-2 py-1 text-slate-700" onchange="renderAvancePorHorasIndependiente()" style="width:120px">
                        </div>
                        <div id="grupoFechasCompararAvance" class="flex items-center gap-1" style="display:none;">
                            <label>Fecha 1:</label>
                            <input type="date" id="fHorasComparar1" class="border rounded px-2 py-1 text-slate-700" onchange="renderAvancePorHorasIndependiente()" style="width:120px">
                            <label>Fecha 2:</label>
                            <input type="date" id="fHorasComparar2" class="border rounded px-2 py-1 text-slate-700" onchange="renderAvancePorHorasIndependiente()" style="width:120px">
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
                    <div class="h-64 md:col-span-2"><canvas id="chartAvanceHoras"></canvas></div>
                    <div class="max-h-64 overflow-y-auto custom-scrollbar border rounded-lg p-2 bg-slate-50">
                        <table class="w-full text-xs text-left">
                            <thead class="text-slate-500 font-bold border-b sticky top-0 bg-slate-50">
                                <tr><th class="p-1">Hora</th><th class="p-1">Fecha(s)</th><th class="p-1 text-right">Cantidad</th></tr>
                            </thead>
                            <tbody id="tb-avance-horas" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm mt-6">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <h3 class="font-bold text-sm text-slate-700 flex items-center gap-1.5 whitespace-nowrap">
                        <span>📊</span> Digitado vs Impreso
                        <span class="text-[10px] text-blue-600 font-normal">(Análisis de cuellos de botella)</span>
                    </h3>
                    <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-1.5 rounded-lg border border-slate-200 flex-1">
                        <label>Desde:</label>
                        <input type="date" id="fDigImpInicio" class="border rounded px-2 py-1 text-slate-700" onchange="renderDigVsImp()" style="width:120px">
                        <label>Hasta:</label>
                        <input type="date" id="fDigImpFin" class="border rounded px-2 py-1 text-slate-700" onchange="renderDigVsImp()" style="width:120px">
                        <label class="ml-1">Ver por:</label>
                        <select id="selModoDigImp" onchange="renderDigVsImp()" class="border rounded px-2 py-1 text-slate-700 font-semibold text-[11px]">
                            <option value="dia" selected>📅 Día (resumen)</option>
                            <option value="hora">🕐 Comparativo por Hora</option>
                        </select>
                        <label class="ml-1">Gráfico:</label>
                        <select id="selTipoGraficaDigImp" onchange="renderDigVsImp()" class="border rounded px-2 py-1 text-slate-700 font-semibold text-[11px]">
                            <option value="line" selected>Líneas</option>
                            <option value="bar">Barras</option>
                        </select>
                        <label class="ml-1">Tendencia:</label>
                        <select id="selTendenciaDigImp" onchange="renderDigVsImp()" class="border rounded px-2 py-1 text-slate-700 font-semibold text-[11px]">
                            <option value="no" selected>Sin tendencia</option>
                            <option value="si">Con tendencia</option>
                        </select>
                        <button onclick="limpiarFiltrosDigImp()" class="text-xs text-slate-500 hover:underline">Limpiar</button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 mt-3 bg-gradient-to-r from-slate-50 to-blue-50 p-2.5 rounded-lg border border-blue-200">
                    <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wide">🔎 Ver detalle rápido:</span>
                    <button onclick="abrirDetalleDigImp('DIGITADO')" class="bg-blue-100 hover:bg-blue-600 hover:text-white text-blue-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1 shadow-sm border border-blue-200">
                        <span>📝</span> Solo Digitados
                    </button>
                    <button onclick="abrirDetalleDigImp('IMPRESO')" class="bg-indigo-100 hover:bg-indigo-600 hover:text-white text-indigo-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1 shadow-sm border border-indigo-200">
                        <span>🖨️</span> Solo Impresos
                    </button>
                    <button onclick="abrirDetalleDigImp('AMBOS')" class="bg-purple-100 hover:bg-purple-600 hover:text-white text-purple-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1 shadow-sm border border-purple-200">
                        <span>🔀</span> Ambos (con indicador)
                    </button>
                    <button onclick="abrirDetalleDigImp('SOLO_DIG_NO_IMP')" class="bg-amber-100 hover:bg-amber-600 hover:text-white text-amber-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1 shadow-sm border border-amber-200">
                        <span>⚠️</span> Digitados SIN imprimir
                    </button>
                    <button onclick="abrirDetalleDigImp('SOLO_IMP_NO_DIG')" class="bg-emerald-100 hover:bg-emerald-600 hover:text-white text-emerald-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center gap-1 shadow-sm border border-emerald-200">
                        <span>📉</span> Impresos adelantados
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-3">
                    <div class="h-64 md:col-span-2"><canvas id="chartDigVsImp"></canvas></div>
                    <div class="max-h-64 overflow-y-auto custom-scrollbar border rounded-lg p-2 bg-slate-50">
                        <table class="w-full text-xs text-left">
                            <thead class="text-slate-500 font-bold border-b sticky top-0 bg-slate-50">
                                <tr>
                                    <th class="p-1 th-mayuscula">Fecha</th>
                                    <th class="p-1 text-right th-mayuscula">Hora</th>
                                    <th class="p-1 text-right th-mayuscula">Digitado</th>
                                    <th class="p-1 text-right th-mayuscula">Impreso</th>
                                    <th class="p-1 text-right th-mayuscula">Diferencia</th>
                                    <th class="p-1 text-right th-mayuscula">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tb-dig-imp" class="divide-y divide-slate-200"></tbody>
                        </table>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 pt-2 border-t mt-2">
                    <div class="bg-blue-50 p-2 rounded-lg text-center"><p class="text-[8px] font-bold text-slate-400 uppercase">Total Digitados</p><p id="res-dig-total" class="text-lg font-black text-blue-600">0</p></div>
                    <div class="bg-indigo-50 p-2 rounded-lg text-center"><p class="text-[8px] font-bold text-slate-400 uppercase">Total Impresos</p><p id="res-imp-total" class="text-lg font-black text-indigo-600">0</p></div>
                    <div class="bg-amber-50 p-2 rounded-lg text-center"><p class="text-[8px] font-bold text-slate-400 uppercase">Diferencia (DIGITADO - IMPRESO)</p><p id="res-diferencia" class="text-lg font-black text-amber-600">0</p></div>
                    <div class="bg-emerald-50 p-2 rounded-lg text-center"><p class="text-[8px] font-bold text-slate-400 uppercase">Pico más alto</p><p id="res-hora-pico" class="text-sm font-black text-emerald-600">--:--</p></div>
                </div>
            </div>
        </main>
    </div>

    <!-- PESTAÑA SEGUIMIENTO -->
    <div id="pestana-seguimiento" class="pestana hidden">
        <main class="max-w-7xl mx-auto px-4 mt-4 space-y-4">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm metric-card" onclick="filtrarPorEstado('TODOS')">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Total Registros</p>
                    <p id="total-registros" class="text-xl font-black text-slate-700">0</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm metric-card" onclick="filtrarPorEstado('Despachado')">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Despachados</p>
                    <p id="total-despachados" class="text-xl font-black text-blue-600">0</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm metric-card" onclick="filtrarPorEstado('En Reparto')">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">En Reparto</p>
                    <p id="total-reparto" class="text-xl font-black text-amber-600">0</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm metric-card" onclick="filtrarPorEstado('Entregado')">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Entregados</p>
                    <p id="total-entregados" class="text-xl font-black text-emerald-600">0</p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                    <p class="text-[10px] font-semibold text-slate-400 uppercase">Lead Time Prom.</p>
                    <p id="lead-time-prom" class="text-xl font-black text-indigo-600">0h</p>
                </div>
            </div>

            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <label>Desde:</label>
                        <input type="date" id="fSeguimientoInicio" class="border rounded px-2 py-1 text-slate-700" onchange="aplicarFiltrosSeguimiento()">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Hasta:</label>
                        <input type="date" id="fSeguimientoFin" class="border rounded px-2 py-1 text-slate-700" onchange="aplicarFiltrosSeguimiento()">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Estado:</label>
                        <select id="fSeguimientoEstado" class="border rounded px-2 py-1 text-slate-700" onchange="aplicarFiltrosSeguimiento()">
                            <option value="TODOS">TODOS</option>
                            <option value="Despachado">Despachado</option>
                            <option value="En Reparto">En Reparto</option>
                            <option value="Entregado">Entregado</option>
                            <option value="Anulado">Anulado</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Buscar:</label>
                        <input type="text" id="fSeguimientoBuscar" placeholder="N° Factura, Cliente..." class="border rounded px-2 py-1 text-slate-700 w-48" onkeyup="aplicarFiltrosSeguimiento()">
                    </div>
                    <label class="flex items-center gap-1.5">
                        <input type="checkbox" id="chkVerTodos" onchange="aplicarFiltrosSeguimiento()">
                        <span>Ver todos (incluye entregados)</span>
                    </label>
                </div>
                <button onclick="limpiarFiltrosSeguimiento()" class="text-xs text-slate-500 hover:underline">Limpiar Filtros</button>
            </div>

            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="tabla-seguimiento-wrapper" id="tablaSeguimientoWrapper">
                    <table class="w-full text-left text-xs border-collapse min-w-[1400px]">
                        <thead class="bg-slate-100 text-slate-600 font-semibold">
                            <tr>
                                <th class="p-2 border">REGSALIDA</th>
                                <th class="p-2 border">N° FACT.</th>
                                <th class="p-2 border">CLIENTE</th>
                                <th class="p-2 border">ZONA</th>
                                <th class="p-2 border">PROVINCIA</th>
                                <th class="p-2 border">FECHA DESPACHO</th>
                                <th class="p-2 border">BULTOS</th>
                                <th class="p-2 border">ESTADO</th>
                                <th class="p-2 border">FECHA CAMBIO</th>
                                <th class="p-2 border">FOTO</th>
                                <th class="p-2 border">LEAD TIME EST.</th>
                                <th class="p-2 border">CUMPLIMIENTO</th>
                                <th class="p-2 border">DIFERENCIA</th>
                                <th class="p-2 border">ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody id="tb-seguimiento" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
                <div class="mt-3 text-xs text-slate-500 flex justify-between">
                    <span id="contador-registros">0 registros</span>
                    <span id="info-filtros"></span>
                </div>
            </div>

            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                <h3 class="font-bold text-xs text-slate-700 border-b pb-2 mb-2">Mapa de Entregas por Departamento</h3>
                <div id="mapaSeguimiento" class="mapa-simple" style="width:100%;height:320px;min-height:320px;"></div>
            </div>
        </main>
    </div>

    <!-- PESTAÑA DASHBOARD ENTREGAS -->
    <div id="pestana-entregas" class="pestana hidden">
        <main class="max-w-7xl mx-auto px-4 mt-4 space-y-4">
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold text-slate-600">
                    <div class="flex items-center gap-1.5">
                        <label>Desde:</label>
                        <input type="date" id="fEntregasInicio" class="border rounded px-2 py-1 text-slate-700" onchange="actualizarDashboardEntregas()">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label>Hasta:</label>
                        <input type="date" id="fEntregasFin" class="border rounded px-2 py-1 text-slate-700" onchange="actualizarDashboardEntregas()">
                    </div>
                    <div class="flex gap-1">
                        <button onclick="setFiltroEntregas('hoy')" class="bg-slate-100 hover:bg-blue-600 hover:text-white px-2 py-1 rounded text-[10px] font-semibold transition border border-slate-200">Hoy</button>
                        <button onclick="setFiltroEntregas('semana')" class="bg-slate-100 hover:bg-blue-600 hover:text-white px-2 py-1 rounded text-[10px] font-semibold transition border border-slate-200">7 días</button>
                        <button onclick="setFiltroEntregas('mes')" class="bg-slate-100 hover:bg-blue-600 hover:text-white px-2 py-1 rounded text-[10px] font-semibold transition border border-slate-200">Este mes</button>
                        <button onclick="limpiarFiltrosEntregas()" class="text-xs text-slate-500 hover:underline ml-2">Limpiar</button>
                    </div>
                </div>
                <span class="text-[10px] text-slate-400">Datos en memoria local</span>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">Despachados</p><p id="kpi-despachados" class="text-xl font-black text-blue-600">0</p></div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">En Reparto</p><p id="kpi-reparto" class="text-xl font-black text-amber-600">0</p></div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">Entregados</p><p id="kpi-entregados" class="text-xl font-black text-emerald-600">0</p></div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">Pendientes</p><p id="kpi-pendientes" class="text-xl font-black text-rose-600">0</p></div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">% Cumplimiento</p><p id="kpi-cumplimiento" class="text-xl font-black text-indigo-600">0%</p></div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm kpi-card"><p class="text-[9px] font-semibold text-slate-400 uppercase">Lead Time Prom (h)</p><p id="kpi-leadtime" class="text-xl font-black text-purple-600">0h</p></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm lg:col-span-2">
                    <h3 class="font-bold text-xs text-slate-700 border-b pb-2 mb-2">Histórico Despachos vs Entregas</h3>
                    <div class="h-64"><canvas id="chartEntregas"></canvas></div>
                </div>
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <h3 class="font-bold text-xs text-slate-700 border-b pb-2 mb-2">Distribución de Estados</h3>
                    <div class="h-64"><canvas id="chartEstados"></canvas></div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                <div class="flex items-center justify-between border-b pb-2 mb-2">
                    <h3 class="font-bold text-xs text-slate-700 flex items-center gap-1.5"><span>📍</span> Entregas por Departamento</h3>
                    <button onclick="exportarDepartamentosExcel()" class="bg-emerald-100 hover:bg-emerald-600 hover:text-white text-emerald-700 px-2 py-1 rounded text-[10px] font-semibold transition flex items-center gap-1"><span>📄</span> Exportar</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-100 text-slate-600 font-semibold">
                            <tr>
                                <th class="p-2 border">Departamento</th>
                                <th class="p-2 border text-center">Despachados</th>
                                <th class="p-2 border text-center">Entregados</th>
                                <th class="p-2 border text-center">Pendientes</th>
                                <th class="p-2 border text-center">% Cumplimiento</th>
                                <th class="p-2 border text-center">Lead Time Prom (h)</th>
                            </tr>
                        </thead>
                        <tbody id="tb-entregas-departamentos" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                <h3 class="font-bold text-xs text-slate-700 border-b pb-2 mb-2">Mapa de Entregas por Departamento</h3>
                <div id="mapaEntregas" class="mapa-simple" style="width:100%;height:320px;min-height:320px;"></div>
            </div>
        </main>
    </div>

    <!-- PESTAÑA TABLA EDITABLE -->
    <div id="pestana-tabla" class="pestana hidden">
        <main class="max-w-[98%] mx-auto mt-4 space-y-3">
            <div class="bg-white p-3 rounded-xl shadow-sm border border-slate-200 flex items-center justify-between gap-3">
                <input type="text" id="inputBuscarGrid" onkeyup="filtrarTablaGridDebounced()" placeholder="Buscar en todas las columnas..." class="border rounded px-3 py-1 text-xs w-72">
                <span class="text-xs text-amber-600 font-semibold"><span>✏️</span> Doble clic en cualquier celda para modificar</span>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="max-h-[75vh] overflow-x-auto overflow-y-auto custom-scrollbar">
                    <table class="w-full text-left border-collapse text-[11px] whitespace-nowrap">
                        <thead id="thead-grid" class="bg-slate-100 sticky top-0 z-10 border-b"></thead>
                        <tbody id="tbody-grid" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL DETALLE GENÉRICO -->
    <div id="modalDetalle" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div id="modalDetalleContainer" class="bg-white w-full max-w-[95vw] rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                <div><h3 id="modalTitulo" class="text-sm font-bold">Detalle de Registros</h3><p id="modalSubtitulo" class="text-[11px] text-slate-400">Registros filtrados</p></div>
                <button onclick="cerrarModalDetalle()" class="text-slate-400 hover:text-white text-lg font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="bg-slate-50 border-b px-4 py-2 flex flex-wrap items-center justify-between gap-3">
                <input type="text" id="inputBuscarModal" onkeyup="filtrarTablaModal()" placeholder="Buscar en el detalle..." class="border rounded px-3 py-1 text-xs w-72 bg-white">
                <div class="flex items-center gap-2">
                    <select id="modalResumenSelect" onchange="cambiarModoResumenModal()" class="border rounded px-2 py-1 text-xs bg-white font-semibold text-slate-700">
                        <option value="detalle">Detalle de Registros</option>
                        <option value="fecha" selected>Resumen por Fecha</option>
                        <option value="hora">Resumen por Hora</option>
                    </select>
                </div>
            </div>
            <div id="modalInfoBadge" class="hidden bg-gradient-to-r from-blue-50 to-indigo-50 border-b px-4 py-2 text-xs font-semibold text-slate-700 items-center gap-3">
                <span id="modalInfoTexto"></span>
                <span id="modalInfoContador" class="bg-white px-2 py-0.5 rounded-full text-[10px] font-black text-blue-700 border border-blue-200"></span>
            </div>
            <div class="p-4 overflow-x-auto overflow-y-auto custom-scrollbar flex-1">
                <table class="w-full text-left border-collapse text-[11px] whitespace-nowrap">
                    <thead id="modal-thead" class="bg-slate-100 sticky top-0 z-10 border-b"></thead>
                    <tbody id="modal-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500">
                <span id="modalContadorRegistros">0 registros encontrados</span>
                <button onclick="cerrarModalDetalle()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL TRANSPORTISTAS -->
    <div id="modalTransportistas" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[55] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="bg-gradient-to-r from-orange-600 to-amber-600 text-white px-5 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">🚚</span>
                    <div>
                        <h3 id="modalTranspTitle" class="text-sm font-bold">Distribución por Transportista</h3>
                        <p id="modalTranspSubtitle" class="text-[11px] text-orange-100">—</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="exportarTransportistasExcel()" class="bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"><span>📄</span> Exportar Excel</button>
                    <button onclick="cerrarModalTransportistas()" class="text-white/70 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
                </div>
            </div>
            <div class="bg-amber-50 border-b px-5 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <span id="modalTranspResumen" class="text-xs font-bold text-amber-900">—</span>
                <span class="text-[10px] text-amber-700 italic">💡 Doble clic en un transportista para ver sus pedidos</span>
            </div>
            <div class="p-4 overflow-x-auto overflow-y-auto custom-scrollbar flex-1">
                <table class="w-full text-left border-collapse text-xs">
                    <thead id="modal-transp-thead" class="bg-slate-100 sticky top-0 z-10 border-b">
                        <tr>
                            <th class="p-2 border-r bg-slate-200 text-center w-10">#</th>
                            <th class="p-2 border-r text-slate-700 font-bold">Transportista</th>
                            <th class="p-2 border-r text-slate-700 font-bold text-center w-24">Pedidos</th>
                            <th class="p-2 border-r text-slate-700 font-bold text-center w-24">Bultos</th>
                            <th class="p-2 border-r text-slate-700 font-bold text-center w-24">% del Depto</th>
                        </tr>
                    </thead>
                    <tbody id="modal-transp-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500">
                <span id="modalTranspContador">0 transportistas</span>
                <button onclick="cerrarModalTransportistas()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL DETALLE POR TRANSPORTISTA -->
    <div id="modalDetalleTransportista" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-[95vw] rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-gradient-to-r from-blue-700 to-indigo-700 text-white px-5 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">📋</span>
                    <div>
                        <h3 id="modalDetalleTranspTitle" class="text-sm font-bold">Detalle de Pedidos</h3>
                        <p id="modalDetalleTranspSubtitle" class="text-[11px] text-blue-100">—</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="exportarDetalleTransportistaExcel()" class="bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"><span>📄</span> Exportar</button>
                    <button onclick="volverAlResumenTransportistas()" class="bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"><span>←</span> Volver</button>
                    <button onclick="cerrarDetalleTransportista()" class="text-white/70 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
                </div>
            </div>
            <div class="bg-blue-50 border-b px-5 py-2 flex flex-wrap items-center gap-3">
                <input type="text" id="inputBuscarDetalleTransp" onkeyup="filtrarDetalleTransportista()" placeholder="Buscar cliente, factura..." class="border rounded px-2 py-1 text-xs w-64 bg-white">
                <span id="modalDetalleTranspResumen" class="text-xs font-bold text-blue-900">—</span>
            </div>
            <div class="p-4 overflow-x-auto overflow-y-auto custom-scrollbar flex-1">
                <table class="w-full text-left border-collapse text-[11px] whitespace-nowrap">
                    <thead id="modal-detalle-transp-thead" class="bg-slate-100 sticky top-0 z-10 border-b">
                        <tr>
                            <th class="p-2 border-r bg-slate-200 text-center w-10">#</th>
                            <th class="p-2 border-r text-slate-700 font-bold">REGSALIDA</th>
                            <th class="p-2 border-r text-slate-700 font-bold">N° FACTURA</th>
                            <th class="p-2 border-r text-slate-700 font-bold">CLIENTE</th>
                            <th class="p-2 border-r text-slate-700 font-bold text-center">BULTOS</th>
                            <th class="p-2 border-r text-slate-700 font-bold">FECHA DESPACHO</th>
                            <th class="p-2 border-r text-slate-700 font-bold text-center">ESTADO</th>
                        </tr>
                    </thead>
                    <tbody id="modal-detalle-transp-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500">
                <span id="modalDetalleTranspContador">0 pedidos</span>
                <button onclick="cerrarDetalleTransportista()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL RESUMEN HORA/FECHA -->
    <div id="modalResumenHoraFecha" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-3xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[80vh]">
            <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                <div><h3 id="modalHoraFechaTitulo" class="text-sm font-bold">Resumen por Hora</h3><p id="modalHoraFechaSubtitulo" class="text-[11px] text-slate-400">Fecha seleccionada</p></div>
                <button onclick="cerrarModalHoraFecha()" class="text-slate-400 hover:text-white text-lg font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="p-4 overflow-x-auto overflow-y-auto custom-scrollbar flex-1">
                <table class="w-full text-left border-collapse text-xs">
                    <thead id="modal-hora-fecha-thead" class="bg-slate-100 sticky top-0 z-10 border-b"><tr><th class="p-2 border-r bg-slate-200 text-center">#</th><th class="p-2 border-r text-slate-700 font-bold min-w-[120px]">Hora</th><th class="p-2 border-r text-slate-700 font-bold text-center min-w-[120px]">Total Registros</th></tr></thead>
                    <tbody id="modal-hora-fecha-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500">
                <span id="modalHoraFechaContador">0 registros</span>
                <button onclick="cerrarModalHoraFecha()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL AMPLIAR TABLA -->
    <div id="modalAmpliarTabla" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-3xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[80vh]">
            <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                <div><h3 id="modalAmpliarTitulo" class="text-sm font-bold">Vista Completa</h3><p class="text-[11px] text-slate-400">Todos los ítems</p></div>
                <button onclick="cerrarModalAmpliarTabla()" class="text-slate-400 hover:text-white text-lg font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="p-4 overflow-x-auto overflow-y-auto custom-scrollbar flex-1">
                <table class="w-full text-left border-collapse text-xs">
                    <thead id="modal-ampliar-thead" class="bg-slate-100 sticky top-0 z-10 border-b"></thead>
                    <tbody id="modal-ampliar-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500">
                <span id="modalAmpliarContador">0 registros</span>
                <button onclick="cerrarModalAmpliarTabla()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL FELICITAR -->
    <div id="modalFelicitar" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-6xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-gradient-to-r from-yellow-500 to-amber-600 text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3"><span class="text-2xl">🏆</span><h3 class="text-lg font-bold">¡Buen trabajo!</h3><span class="text-sm opacity-90">Top 3 colaboradores</span></div>
                <button onclick="cerrarModalFelicitar()" class="text-white hover:text-slate-200 text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="bg-slate-50 px-4 py-2 flex flex-wrap items-center justify-between gap-2 border-b">
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <label>Tipo:</label>
                    <select id="felicitarTipo" onchange="actualizarModalFelicitar()" class="border rounded px-2 py-1 bg-white text-slate-700"><option value="picking">Picking</option><option value="packing">Packing</option></select>
                    <label>Métrica:</label>
                    <select id="felicitarMetrica" onchange="actualizarModalFelicitar()" class="border rounded px-2 py-1 bg-white text-slate-700"><option value="pedidos">N° Pedidos</option><option value="sku">N° SKUs</option><option value="cantidad">N° Cantidades</option></select>
                </div>
                <button onclick="verTodosFelicitar()" class="bg-indigo-100 hover:bg-indigo-600 hover:text-white text-indigo-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"><span>📋</span> Ver todos</button>
            </div>
            <div class="p-4 overflow-y-auto custom-scrollbar flex-1">
                <div id="podioContainer" class="flex justify-center items-end gap-6 mb-6 min-h-[180px]"></div>
                <div class="h-72 w-full"><canvas id="chartFelicitar"></canvas></div>
                <div id="tablaTodosFelicitar" class="hidden mt-4">
                    <h4 class="text-xs font-bold text-slate-600 mb-2">Todos los colaboradores</h4>
                    <div class="max-h-60 overflow-y-auto border rounded-lg">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-100 sticky top-0 font-semibold"><tr><th class="p-1.5">#</th><th class="p-1.5">Colaborador</th><th class="p-1.5 text-right">Valor</th><th class="p-1.5 text-right">%</th></tr></thead>
                            <tbody id="tablaTodosFelicitarBody" class="divide-y"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-end">
                <button onclick="cerrarModalFelicitar()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL AMPLIAR PRODUCTIVIDAD -->
    <div id="modalAmpliarProductividad" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-6xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-lg font-bold">📊 Productividad - Vista Ampliada</h3>
                <button onclick="cerrarModalAmpliarProductividad()" class="text-slate-400 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="p-4 flex-1 overflow-hidden"><div class="h-[70vh] w-full"><canvas id="chartProductividadAmpliada"></canvas></div></div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-end">
                <button onclick="cerrarModalAmpliarProductividad()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL PENDIENTES DE ORDENADO -->
<div id="modalPendientesOrdenado" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-7xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        
        <!-- CABECERA -->
        <div class="bg-gradient-to-r from-red-600 to-red-700 text-white px-6 py-4 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3"><span class="text-2xl">⏳</span><h3 class="text-lg font-bold">PENDIENTES DE ORDENADO</h3><span id="modalPendientesTotal" class="bg-white text-red-600 px-3 py-0.5 rounded-full text-sm font-black">0</span></div>
            <div class="flex items-center gap-3">
                <button onclick="exportarPendientesOrdenadoExcel()" class="bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5"><span>📄</span> Exportar Excel</button>
                <button onclick="cerrarModalPendientesOrdenado()" class="text-white/70 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
        </div>

        <!-- FILTROS -->
        <div class="bg-slate-50 px-4 py-2 flex flex-wrap items-center justify-between gap-3 border-b shrink-0">
            <div class="flex items-center gap-4 text-xs font-semibold">
                <span class="text-slate-600">📋 Filtrar por situación:</span>
                <div class="filtro-checkbox-group" id="filtroSituacionContainer">
                    <label><input type="checkbox" class="filtro-situacion" value="DIGITADO" checked onchange="aplicarFiltrosPendientes()"> DIGITADO</label>
                    <label><input type="checkbox" class="filtro-situacion" value="IMPRESO" checked onchange="aplicarFiltrosPendientes()"> IMPRESO</label>
                    <label><input type="checkbox" class="filtro-situacion" value="RECEPCIONADO" checked onchange="aplicarFiltrosPendientes()"> RECEPCIONADO</label>
                    <label><input type="checkbox" class="filtro-situacion" value="PREPARADO" checked onchange="aplicarFiltrosPendientes()"> PREPARADO</label>
                    <label><input type="checkbox" class="filtro-situacion" value="EMBALADO" checked onchange="aplicarFiltrosPendientes()"> EMBALADO</label>
                    <span id="filtroBadge" class="badge-filtro-activo">5</span>
                </div>
            </div>
            <div class="flex items-center gap-2 ml-4 border-l pl-4 border-slate-300">
                <label class="text-slate-600">Zona:</label>
                <select id="filtroZonaPendientes" onchange="aplicarFiltrosPendientes()" class="border rounded px-2 py-1 text-xs bg-white text-slate-700 font-semibold shadow-sm cursor-pointer hover:border-blue-400 transition">
                    <option value="TODOS"> Todas las zonas</option>
                    <option value="LOCAL">Local (TRUJILLO)</option>
                    <option value="PROVINCIA"> Provincia</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="inputBuscarPendientes" onkeyup="aplicarFiltrosPendientesDebounced()" placeholder="Buscar..." class="border rounded px-2 py-1 text-xs w-40">
                <button onclick="cerrarModalPendientesOrdenado()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-3 py-1 rounded-lg text-xs font-semibold transition">Cerrar</button>
            </div>
        </div>
        <div class="custom-scrollbar" id="contenedorTablaPendientes" style="height: 90vh; overflow-y: auto; position: relative;">
    <table class="modal-pendientes-table w-full text-left min-w-[1900px]">
                <thead>
                    <tr>
                        <th class="bg-slate-100">N°</th>
                        <th class="bg-slate-100">ALMACEN</th>
                        <th class="bg-slate-100">Serie Guía</th>
                        <th class="bg-slate-100">N° Guía</th>
                        <th class="bg-slate-100">Serie Fact.</th>
                        <th class="bg-slate-100">N° Fact.</th>
                        <th class="bg-slate-100 col-cliente">Cliente</th>
                        <th class="bg-slate-100 col-provincia">Provincia</th>
                        <th class="bg-slate-100">Situación</th>
                        <th class="bg-slate-100">Fec. Digitación</th>
                        <th class="bg-slate-100">Hor. Digitación</th>
                        <th class="bg-slate-100">Fec. Impresión</th>
                        <th class="bg-slate-100">Hor. Impresión</th>
                        <th class="bg-slate-100">Fec. Recepción</th>
                        <th class="bg-slate-100">Hor. Recepción</th>
                        <th class="bg-slate-100">Fec. Preparado</th>
                        <th class="bg-slate-100">Hor. Preparado</th>
                        <th class="bg-slate-100">Usuario Preparado</th>
                        <th class="bg-slate-100">Fec. Embalado</th>
                        <th class="bg-slate-100">Hor. Embalado</th>
                        <th class="bg-slate-100">Usuario Embalado</th>
                        <th class="bg-slate-100">Antigüedad</th>
                    </tr>
                </thead>
                <tbody id="tbody-pendientes-ordenado" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center text-xs text-slate-500 shrink-0">
            <span id="modalPendientesContador">0 registros encontrados</span>
            <div class="flex items-center gap-3">
                <span id="modalPendientesResumen" class="text-slate-600"></span>
                <span id="modalPendientesColores" class="text-slate-600 text-[10px]"></span>
                <button onclick="cerrarModalPendientesOrdenado()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
        
    </div>
</div>

    <!-- MODAL FOTO -->
    <div id="modalFoto" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                <h3 class="text-sm font-bold">Subir / Asignar Foto de Entrega</h3>
                <button onclick="cerrarModalFoto()" class="text-slate-400 hover:text-white text-lg font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="p-4 space-y-3">
                <p class="text-xs text-slate-600">Puedes pegar un enlace externo (OneDrive, Imgur, etc.) o subir un archivo local.</p>
                <div>
                    <label class="text-xs font-semibold text-slate-700">Pegar URL de imagen (opcional):</label>
                    <input type="text" id="inputURLFoto" placeholder="https://..." class="w-full border rounded p-2 text-xs">
                </div>
                <div class="text-center text-xs text-slate-400">- o -</div>
                <div>
                    <label class="text-xs font-semibold text-slate-700">Seleccionar archivo:</label>
                    <input type="file" id="inputFotoEntrega" accept="image/*" class="w-full border rounded p-2 text-xs">
                </div>
                <input type="hidden" id="regsalidaFoto">
                <button onclick="guardarFotoEntrega()" class="mt-3 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-xs font-semibold transition w-full">
                    <span>💾</span> Guardar Foto
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL FERIADOS TRABAJADOS -->
    <div id="modalFeriados" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[70] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
            <div class="bg-gradient-to-r from-orange-600 to-amber-600 text-white px-5 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">📅</span>
                    <div>
                        <h3 class="text-sm font-bold">Habilitar Feriado Trabajado</h3>
                        <p class="text-[11px] text-orange-100">Marca los que SÍ se trabajaron</p>
                    </div>
                </div>
                <button onclick="cerrarModalFeriados()" class="text-white/70 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition">✕</button>
            </div>
            <div class="bg-amber-50 border-b px-5 py-2 text-[11px] text-amber-800">
                💡 Los feriados <strong>marcados</strong> contarán como días laborables. Los <strong>desmarcados</strong> siguen siendo no laborables.
            </div>
            <div id="listaFeriados" class="p-4 overflow-y-auto custom-scrollbar flex-1 space-y-1"></div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-between items-center">
                <span id="contadorFeriados" class="text-xs text-slate-500">0 feriados trabajados</span>
                <div class="flex gap-2">
                    <button onclick="cerrarModalFeriados()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold">Cancelar</button>
                    <button onclick="guardarFeriados()" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5">
                        <span>💾</span> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL INDICADORES AVANZADOS -->
    <div id="modalIndicadoresAvanzados" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[65] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-7xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[95vh]">
            <div class="bg-gradient-to-r from-indigo-700 to-purple-700 text-white px-5 py-3.5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">📊</span>
                    <div>
                        <h3 class="text-base font-bold">Indicadores Avanzados</h3>
                        <p id="indAvTitleSub" class="text-[11px] text-indigo-100">Análisis operativo en tiempo real</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="exportarIndicadoresAvanzados()" class="bg-white/20 hover:bg-white/30 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1.5">
                        <span>📄</span> Exportar
                    </button>
                    <button onclick="cerrarModalIndicadoresAvanzados()" class="text-white/70 hover:text-white text-xl font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
                </div>
            </div>
            <div class="bg-indigo-50 border-b px-5 py-2.5 flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-1.5 text-xs font-semibold">
                    <label class="text-indigo-900">📅 Desde:</label>
                    <input type="date" id="indAvFechaInicio" onchange="renderIndicadoresAvanzados()" class="border rounded px-2 py-1 bg-white text-slate-700 text-xs" style="width:140px">
                </div>
                <div class="flex items-center gap-1.5 text-xs font-semibold">
                    <label class="text-indigo-900">Hasta:</label>
                    <input type="date" id="indAvFechaFin" onchange="renderIndicadoresAvanzados()" class="border rounded px-2 py-1 bg-white text-slate-700 text-xs" style="width:140px">
                </div>
                <button onclick="resetRangoIndAv()" class="bg-indigo-200 hover:bg-indigo-300 text-indigo-900 px-2.5 py-1 rounded text-[11px] font-semibold transition flex items-center gap-1">
                    <span>🔄</span> Todo
                </button>
                <div class="flex items-center gap-1.5 text-xs font-semibold ml-2">
                    <label class="text-indigo-900">Tipo:</label>
                    <select id="indAvTipoRank" onchange="renderIndicadoresAvanzados()" class="border rounded px-2 py-1 bg-white text-slate-700 text-xs">
                        <option value="picking" selected>Picking</option>
                        <option value="packing">Packing</option>
                    </select>
                    <select id="indAvMetricaRank" onchange="renderIndicadoresAvanzados()" class="border rounded px-2 py-1 bg-white text-slate-700 text-xs">
                        <option value="pedidos" selected>Pedidos</option>
                        <option value="sku">SKUs</option>
                        <option value="cantidad">Cantidad</option>
                        <option value="leadTime">⏱️ Lead Time Promedio</option>
                        <option value="horasTrabajadas">⏰ Horas Trabajadas</option>
                    </select>
                </div>
                <span id="indAvInfo" class="text-[11px] text-indigo-700 font-semibold ml-auto">—</span>
            </div>
            <div class="p-4 overflow-y-auto custom-scrollbar flex-1 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="bg-gradient-to-br from-amber-50 to-amber-100 p-4 rounded-xl border border-amber-200 shadow-sm">
                        <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wide">⏱️ Etapa más lenta (cuello)</p>
                        <p id="indAvCuelloEtapa" class="text-sm font-black text-amber-900 mt-1.5 truncate">—</p>
                        <p id="indAvCuelloValor" class="text-[11px] text-amber-700 mt-0.5 font-bold">— min promedio</p>
                        <div class="mt-2 pt-2 border-t border-amber-200">
                            <p class="text-[9px] text-amber-500 uppercase font-bold">2da más lenta</p>
                            <p id="indAvCuello2" class="text-[10px] font-semibold text-amber-800 truncate">—</p>
                        </div>
                    </div>
                    <div class="bg-gradient-to-br from-orange-50 to-red-50 p-4 rounded-xl border border-orange-200 shadow-sm">
                        <p class="text-[10px] font-bold text-orange-600 uppercase tracking-wide">⚠️ Pedidos en riesgo</p>
                        <p id="indAvRiesgo" class="text-3xl font-black text-orange-700 mt-1">0</p>
                        <p class="text-[10px] text-orange-600 font-semibold">+24h sin avanzar</p>
                        <div class="mt-2 pt-2 border-t border-orange-200 flex justify-between items-center">
                            <div>
                                <p class="text-[9px] text-red-500 uppercase font-bold">Críticos +48h</p>
                                <p id="indAvCriticos" class="text-lg font-black text-red-700">0</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[9px] text-orange-500 uppercase font-bold">En proceso</p>
                                <p id="indAvProceso" class="text-lg font-black text-orange-700">0</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gradient-to-br from-slate-50 to-slate-100 p-4 rounded-xl border border-slate-200 shadow-sm">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">📊 Resumen global</p>
                        <div class="mt-2 space-y-2 text-[11px]">
                            <div class="flex justify-between items-center pb-2 border-b border-slate-300">
                                <span class="text-slate-800 font-bold text-xs">📦 Total de pedidos</span>
                                <span id="indAvTotal" class="font-black text-slate-900 text-base">0</span>
                            </div>
                            <div class="flex justify-between items-center bg-emerald-50 rounded-lg px-2 py-1.5">
                                <span class="text-emerald-800 font-bold">✅ Atendidos</span>
                                <span id="indAvAtendidos" class="font-black text-emerald-700 text-sm">0</span>
                            </div>
                            <div class="flex justify-between items-center bg-blue-50 rounded-lg px-2 py-1.5">
                                <span class="text-blue-800 font-bold">📦 Por despachar</span>
                                <span id="indAvPorDespachar" class="font-black text-blue-700 text-sm">0</span>
                            </div>
                            <div class="flex justify-between items-center bg-amber-50 rounded-lg px-2 py-1.5">
                                <span class="text-amber-800 font-bold">📋 En proceso</span>
                                <span id="indAvEnProceso" class="font-black text-amber-700 text-sm">0</span>
                            </div>
                            <div class="flex justify-between items-center bg-red-50 rounded-lg px-2 py-1.5">
                                <span class="text-red-800 font-bold">🚫 Anulados</span>
                                <span id="indAvAnulados" class="font-black text-red-700 text-sm">0</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                <span>⏱️</span> Tiempo Promedio entre Etapas
                            </h4>
                            <span class="text-[9px] text-slate-400 italic">🔴 Rojo = cuello</span>
                        </div>
                        <div class="h-72"><canvas id="chartIndAvTiempos"></canvas></div>
                    </div>
                    <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm">
                        <h4 class="text-xs font-bold text-slate-700 flex items-center gap-1.5 mb-2">
                            <span>🏆</span> Ranking de Personal
                        </h4>
                        <div class="grid grid-cols-2 gap-2 h-72">
                            <div class="bg-emerald-50 rounded-lg border border-emerald-200 p-2 overflow-y-auto custom-scrollbar">
                                <p class="text-[10px] font-black text-emerald-800 uppercase mb-1.5">🏆 MÁS OPERATIVOS</p>
                                <div id="indAvTop5" class="space-y-1"></div>
                            </div>
                            <div class="bg-red-50 rounded-lg border border-red-200 p-2 overflow-y-auto custom-scrollbar">
                                <p class="text-[10px] font-black text-red-800 uppercase mb-1.5">🐢 MENOS OPERATIVOS</p>
                                <div id="indAvBottom5" class="space-y-1"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div id="indAvPanelAlertas" class="hidden">
                    <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded-r-lg">
                        <p class="text-xs font-bold text-red-700 flex items-center gap-1.5 mb-1.5">
                            <span>🚨</span> Alertas operativas
                        </p>
                        <ul id="indAvListaAlertas" class="text-[11px] text-red-700 space-y-1 list-disc list-inside"></ul>
                    </div>
                </div>
                <div class="bg-slate-50 rounded-lg border border-slate-200 p-2.5 text-center">
                    <p class="text-[11px] text-slate-500">
                        💡 Los indicadores usan el filtro de <strong>departamento</strong> actual del Dashboard
                    </p>
                </div>
            </div>
            <div class="bg-slate-50 border-t px-5 py-3 flex justify-end">
                <button onclick="cerrarModalIndicadoresAvanzados()" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-1.5 rounded-lg font-semibold transition">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- MODAL PASSWORD -->
    <div id="modalPassword" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
                <h3 class="text-sm font-bold">Confirmar Acción</h3>
                <button onclick="cerrarModalPassword()" class="text-slate-400 hover:text-white text-lg font-bold px-2 py-1 rounded-lg transition"><span>✕</span></button>
            </div>
            <div class="p-4">
                <p class="text-xs text-slate-600 mb-2">Ingresa la contraseña para deshacer la entrega:</p>
                <input type="password" id="inputPassword" placeholder="Contraseña" class="w-full border rounded p-2 text-xs">
                <input type="hidden" id="regsalidaPassword">
                <button onclick="verificarPassword()" class="mt-3 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-xs font-semibold transition w-full">
                    <span>🔓</span> Verificar
                </button>
            </div>
        </div>
    </div>

    <script>
        Chart.register(ChartDataLabels);

        // ============ HORARIO LABORAL ============
        const HORARIO_LABORAL = {
            horaCorteSabado: { horas: 14, minutos: 30 },
            feriados: [
                '2026-01-01','2026-04-02','2026-04-03','2026-05-01','2026-06-29',
                '2026-07-28','2026-07-29','2026-08-30','2026-10-08','2026-11-01',
                '2026-12-08','2026-12-25'
            ],
            feriadosTrabajados: []
        };

        const NOMBRES_FERIADOS = {
            '2026-01-01': 'Año Nuevo',
            '2026-04-02': 'Jueves Santo',
            '2026-04-03': 'Viernes Santo',
            '2026-05-01': 'Día del Trabajo',
            '2026-06-29': 'San Pedro y San Pablo',
            '2026-07-28': 'Fiestas Patrias',
            '2026-07-29': 'Fiestas Patrias',
            '2026-08-30': 'Santa Rosa de Lima',
            '2026-10-08': 'Combate de Angamos',
            '2026-11-01': 'Todos los Santos',
            '2026-12-08': 'Inmaculada Concepción',
            '2026-12-25': 'Navidad'
        };

        function minutosLaborales(desde, hasta) {
            if (!desde || !hasta || hasta <= desde) return 0;

            const FER = new Set(HORARIO_LABORAL.feriados);
            const CORTE_SAB = HORARIO_LABORAL.horaCorteSabado;

            function esFeriado(d) {
                const k = d.getFullYear() + '-' +
                          String(d.getMonth() + 1).padStart(2, '0') + '-' +
                          String(d.getDate()).padStart(2, '0');
                if (HORARIO_LABORAL.feriadosTrabajados.includes(k)) return false;
                return FER.has(k);
            }

            function finLaboralDelDia(d) {
                if (esFeriado(d)) return null;
                const dow = d.getDay();
                if (dow === 0) return null;
                if (dow === 6) {
                    const f = new Date(d);
                    f.setHours(CORTE_SAB.horas, CORTE_SAB.minutos, 0, 0);
                    return f;
                }
                const f = new Date(d);
                f.setDate(f.getDate() + 1);
                f.setHours(0, 0, 0, 0);
                return f;
            }

            function inicioLaboralDelDia(d) {
                return new Date(d.getFullYear(), d.getMonth(), d.getDate(), 0, 0, 0, 0);
            }

            let totalMin = 0;
            let cursor = new Date(desde);
            const fin = new Date(hasta);

            while (cursor < fin) {
                const dia = new Date(cursor.getFullYear(), cursor.getMonth(), cursor.getDate());
                const finLab = finLaboralDelDia(dia);

                if (finLab !== null) {
                    const iniLab = inicioLaboralDelDia(dia);
                    const tramoIni = cursor > iniLab ? cursor : iniLab;
                    const tramoFin = fin < finLab ? fin : finLab;
                    if (tramoIni < tramoFin) {
                        totalMin += (tramoFin - tramoIni) / 60000;
                    }
                }

                cursor = new Date(dia);
                cursor.setDate(cursor.getDate() + 1);
            }

            return totalMin;
        }

        // ============ MENÚ DESPLEGABLE ============
        function toggleMenu(id) {
            const menu = document.getElementById(id);
            if (!menu) return;
            const estaAbierto = !menu.classList.contains('hidden');
            document.querySelectorAll('[id^="menu"]').forEach(m => m.classList.add('hidden'));
            if (!estaAbierto) menu.classList.remove('hidden');
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.relative')) {
                document.querySelectorAll('[id^="menu"]').forEach(m => m.classList.add('hidden'));
            }
        });

        // ============ FORMATEADORES ============
        function fmtNum(n) {
            if (n === null || n === undefined || isNaN(n)) return '0';
            const num = Math.round(Number(n));
            const neg = num < 0;
            const s = String(Math.abs(num));
            let out = '';
            let c = 0;
            for (let i = s.length - 1; i >= 0; i--) {
                out = s[i] + out;
                c++;
                if (c === 3 && i > 0) { out = ',' + out; c = 0; }
            }
            return (neg ? '-' : '') + out;
        }
        function fmtDec(n, dec = 1) {
            if (n === null || n === undefined || isNaN(n)) return '0';
            const num = Number(n);
            const factor = Math.pow(10, dec);
            const red = Math.round(num * factor) / factor;
            const entero = Math.trunc(red);
            const frac = Math.abs(red - entero);
            const fracStr = dec > 0 ? '.' + String(Math.round(frac * factor)).padStart(dec, '0') : '';
            return fmtNum(entero) + fracStr;
        }
        function fmtPct(n, dec = 1) {
            if (n === null || n === undefined || isNaN(n)) return '0%';
            return fmtDec(n, dec) + '%';
        }
        function debounce(fn, ms) {
            let t;
            return function(...args) {
                clearTimeout(t);
                t = setTimeout(() => fn.apply(this, args), ms);
            };
        }

        // ============ VARIABLES GLOBALES ============
        let rawPedidosData = [];
        let anuladosData = [];
        let totalPedidosCargados = 0;
        let usuariosMap = {};
        let fotosUsuariosMap = {};
        let columnasExcel = [];
        let chartGaugeInst, chartHistoricoInst, chartPickingInst, chartPackingInst, chartProductividadInst, chartAvanceHorasInst;
        let chartEntregasInst, chartEstadosInst;
        let chartFelicitarInst = null, chartProductividadAmpliadaInst = null, chartDigVsImpInst = null;
        let chartIndAvTiemposInst = null;
        let dailyPickingUsersMap = {}, dailyPackingUsersMap = {};
        let lastPickingDataMap, lastPackingDataMap, lastHistoricoMap, lastDepMapFiltrado, lastDepMapGlobal;
        let modalDatosOriginales = [], modalModoResumen = 'fecha', modalColumnaExtra = null;
        let modalColHoraContexto = null, modalColFechaContexto = null;
        let seguimientoData = [], leadTimeData = [], filteredSeguimiento = [];
        const CONTRASENA_ADMIN = 'MDXADMIN';
        let pendientesCache = [], pendientesFiltradosCache = [];
        let modalTranspDeptoActual = '', modalTranspDatosCache = [], modalDetalleTranspCache = [];
        let modalDetalleTranspDeptoActual = '', modalDetalleTranspTranspActual = '';
        window._digImpRegistrosConTipo = null; window._digImpTipoFiltro = null;

        // ============ UTILIDADES ============
        function normalizarTexto(s) { return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase().trim(); }

        function esPedidoValido(row) {
            for (const k of Object.keys(row)) {
                const uk = normalizarTexto(k);
                if (uk.includes('ANUL') && !uk.includes('MOTIVO') && !uk.includes('FECHA') && !uk.includes('USUARIO')) {
                    const v = normalizarTexto(row[k]);
                    if (['SI','S','X','1','TRUE','VERDADERO','YES','Y','ANULADO','ANULADA','CANCELADO'].includes(v)) return false;
                }
            }
            for (const k of Object.keys(row)) {
                if (normalizarTexto(k).includes('SITUAC')) {
                    const v = normalizarTexto(row[k]);
                    if (v.includes('ANULAD') || v.includes('CANCELAD')) return false;
                }
            }
            return true;
        }

        function filtrarPedidosValidos(data) { return data.filter(row => esPedidoValido(row)); }
        function getString(row, keys) { for (let k of keys) if (row[k] !== undefined && row[k] !== '') return String(row[k]).trim(); return ''; }
        function getNumber(row, keys) { for (let k of keys) { if (row[k] !== undefined && row[k] !== '') { const n = parseFloat(row[k]); return isNaN(n) ? 0 : n; } } return 0; }

        function normalizarFecha(valor) {
            if (!valor) return null;
            if (valor instanceof Date) return valor;
            if (typeof valor === 'number') { const d = new Date((valor - 25569) * 86400 * 1000); if (!isNaN(d.getTime())) return d; }
            if (typeof valor === 'string') {
                const d = new Date(valor); if (!isNaN(d.getTime())) return d;
                const p = valor.split(/[\/\-]/);
                if (p.length === 3) { const dd = parseInt(p[0]), mm = parseInt(p[1]) - 1, yy = parseInt(p[2]); if (!isNaN(dd) && !isNaN(mm) && !isNaN(yy)) { const d2 = new Date(yy, mm, dd); if (!isNaN(d2.getTime())) return d2; } }
            }
            return null;
        }

        function parsearHora(valor) {
            if (valor === undefined || valor === null || valor === '') return null;
            if (valor instanceof Date && !isNaN(valor)) return { horas: valor.getHours(), minutos: valor.getMinutes() };
            if (typeof valor === 'number' && !isNaN(valor)) {
                let f = valor - Math.floor(valor);
                let s = Math.round(f * 24 * 3600);
                if (s >= 86400) s -= 86400; if (s < 0) s = 0;
                return { horas: Math.floor(s / 3600), minutos: Math.floor((s % 3600) / 60) };
            }
            if (typeof valor === 'string') {
                const c = valor.trim();
                const m1 = c.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
                if (m1) { let h = parseInt(m1[1]); if (h === 24) h = 0; return { horas: h, minutos: parseInt(m1[2]) }; }
                const m2 = c.match(/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})\s+(\d{1,2}):(\d{2})/);
                if (m2) { let h = parseInt(m2[4]); if (h === 24) h = 0; return { horas: h, minutos: parseInt(m2[5]) }; }
                const m3 = c.match(/(\d{1,2}):(\d{2})/);
                if (m3) { let h = parseInt(m3[1]); if (h === 24) h = 0; return { horas: h, minutos: parseInt(m3[2]) }; }
                const n = parseFloat(c);
                if (!isNaN(n)) {
                    let f = n - Math.floor(n);
                    let s = Math.round(f * 24 * 3600);
                    if (s >= 86400) s -= 86400; if (s < 0) s = 0;
                    return { horas: Math.floor(s / 3600), minutos: Math.floor((s % 3600) / 60) };
                }
            }
            return null;
        }

        function compararFechas(a, b) { const da = new Date(a), db = new Date(b); if (!isNaN(da.getTime()) && !isNaN(db.getTime())) return da - db; return String(a).localeCompare(String(b)); }
        function compararHoras(a, b) { const pa = String(a).split(':').map(Number), pb = String(b).split(':').map(Number); return ((pa[0]||0)*3600+(pa[1]||0)*60) - ((pb[0]||0)*3600+(pb[1]||0)*60); }

        function combinarFechaHora(fs, hs) {
            if (!fs) return null;
            let f = normalizarFecha(fs); if (!f) return null;
            if (hs) { const p = parsearHora(hs); if (p) { f = new Date(f); f.setHours(p.horas, p.minutos, 0, 0); return f; } }
            f = new Date(f); f.setHours(0, 0, 0, 0); return f;
        }

        function parseFechaHora(row, fK, hK) { return combinarFechaHora(row[fK], row[hK]); }

        function dentroDeRangoFecha(f, ini, fin) {
            if (!f) return false;
            if (ini && f < new Date(ini + 'T00:00:00')) return false;
            if (fin && f > new Date(fin + 'T23:59:59.999')) return false;
            return true;
        }

        function formatearHorasMinutos(m) { if (isNaN(m) || m <= 0) return '0h 0m'; return `${Math.floor(m/60)}h ${Math.round(m%60)}m`; }
        function formatearFechaHora(d) { if (!d) return ''; const x = new Date(d); if (isNaN(x.getTime())) return ''; return `${String(x.getDate()).padStart(2,'0')}/${String(x.getMonth()+1).padStart(2,'0')}/${x.getFullYear()} ${String(x.getHours()).padStart(2,'0')}:${String(x.getMinutes()).padStart(2,'0')}`; }
        function formatearSoloFecha(d) { if (!d) return ''; const x = new Date(d); if (isNaN(x.getTime())) return ''; return `${String(x.getDate()).padStart(2,'0')}/${String(x.getMonth()+1).padStart(2,'0')}/${x.getFullYear()}`; }
        function formatearHoraCorta(d) { if (!d) return ''; const x = new Date(d); if (isNaN(x.getTime())) return ''; return `${x.getHours()}:${String(x.getMinutes()).padStart(2,'0')}`; }
        function formatearHoraCortaDesdeString(h) { if (!h) return ''; const p = parsearHora(h); return p ? `${p.horas}:${String(p.minutos).padStart(2,'0')}` : h; }

        function obtenerNombreUsuario(id) { if (!id) return 'DESCONOCIDO'; const c = String(id).trim().toLowerCase().replace('.0',''); return usuariosMap[c] || String(id).trim(); }
        function formatearNombreVisual(n) { return n ? String(n).trim() : ''; }

        function obtenerFotoUsuario(id, nom) {
            const ci = String(id||'').trim().toLowerCase().replace('.0',''), cn = String(nom||'').trim().toLowerCase();
            return fotosUsuariosMap[ci] || fotosUsuariosMap[cn] || generarAvatarSF();
        }

        function generarAvatarSF() {
            const c = document.createElement('canvas'); c.width = c.height = 64;
            const ctx = c.getContext('2d');
            ctx.fillStyle = `rgb(${Math.floor(Math.random()*200)+55},${Math.floor(Math.random()*200)+55},${Math.floor(Math.random()*200)+55})`;
            ctx.fillRect(0,0,64,64);
            ctx.fillStyle = '#FFFFFF'; ctx.font = 'bold 24px Arial'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText('SF', 32, 32);
            return c.toDataURL('image/png');
        }

        function calcularLeadTimeHoras(fd, fe) { if (!fd || !fe) return null; const d1 = new Date(fd), d2 = new Date(fe); if (isNaN(d1.getTime()) || isNaN(d2.getTime())) return null; const diff = (d2 - d1) / 3600000; return diff >= 0 ? diff : null; }
        function calcularLeadTime(fd, fe) { const h = calcularLeadTimeHoras(fd, fe); if (h === null) return null; return `${Math.floor(h)}h ${Math.round((h % 1) * 60)}m`; }

        function obtenerEstadoClase(e) {
            return ({'Despachado':'estado-despachado','En Reparto':'estado-reparto','Entregado':'estado-entregado','Anulado':'estado-anulado','Pendiente':'estado-pendiente'})[e] || 'estado-pendiente';
        }

        function obtenerFechaLocal(d) { if (!d) return null; const x = new Date(d); if (isNaN(x.getTime())) return null; return `${x.getFullYear()}-${String(x.getMonth()+1).padStart(2,'0')}-${String(x.getDate()).padStart(2,'0')}`; }
        function formatearFechaInput(d) { return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; }

        function buscarPrimeraColumna(incluir, excluir = []) {
            if (!columnasExcel || columnasExcel.length === 0) return null;
            const ord = [...columnasExcel].sort((a,b) => (/_\d+$/.test(a) ? 1 : 0) - (/_\d+$/.test(b) ? 1 : 0));
            for (const col of ord) {
                const u = normalizarTexto(col);
                if (incluir.every(p => u.includes(normalizarTexto(p))) && !excluir.some(e => u.includes(normalizarTexto(e)))) return col;
            }
            return null;
        }

        function inicializarFechasAvanceHoras() {
            const hoy = new Date(), hs = formatearFechaInput(hoy);
            const fi = document.getElementById('fHorasInicio'), ff = document.getElementById('fHorasFin');
            if (fi && !fi.value) fi.value = hs;
            if (ff && !ff.value) ff.value = hs;
            const c1 = document.getElementById('fHorasComparar1'), c2 = document.getElementById('fHorasComparar2');
            if (c1 && !c1.value) { const a = new Date(); a.setDate(hoy.getDate()-1); c1.value = formatearFechaInput(a); }
            if (c2 && !c2.value) c2.value = hs;
        }

        // ============ CARGA DE ARCHIVOS ============
        function cargarExcelPedidos(event) {
            const file = event.target.files[0]; if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const wb = XLSX.read(data, { type: 'array', cellDates: false, raw: true });
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', raw: true });
                    if (rows.length < 2) { alert('El archivo no tiene datos.'); return; }
                    const hR = rows[0]; const hd = []; const ct = {};
                    hR.forEach(h => {
                        let n = String(h || '').trim(); if (!n) n = 'COL';
                        if (ct[n] !== undefined) { ct[n]++; n = n + '_' + ct[n]; } else ct[n] = 0;
                        hd.push(n);
                    });
                    const todos = [];
                    for (let i = 1; i < rows.length; i++) {
                        const fila = rows[i]; if (!fila || fila.length === 0) continue;
                        const o = {};
                                                hd.forEach((h, idx) => {
                            let v = fila[idx];
                            const colMayus = h.toUpperCase();
                            
                            if (typeof v === 'number' && v > 1) {
                                if (colMayus.includes('FECHA')) {
                                    // Si es columna fecha, convertir a Fecha (sin hora)
                                    const ep = new Date(1899, 11, 30);
                                    v = new Date(ep.getTime() + Math.floor(v) * 86400000);
                                } 
                                else if (colMayus.includes('HORA')) {
                                    // Si es columna hora, pero Excel le puso fecha+hora, extraemos solo la hora
                                    const fraccionDia = v % 1;
                                    const totalSegundos = Math.round(fraccionDia * 24 * 3600);
                                    const hh = Math.floor(totalSegundos / 3600);
                                    const mm = Math.floor((totalSegundos % 3600) / 60);
                                    v = `${String(hh).padStart(2, '0')}:${String(mm).padStart(2, '0')}`;
                                }
                            }
                            o[h] = v;
                        });
                        todos.push(o);
                    }
                    totalPedidosCargados = todos.length;
                    anuladosData = todos.filter(row => !esPedidoValido(row));
                    rawPedidosData = filtrarPedidosValidos(todos);
                    console.log(`📊 Total: ${totalPedidosCargados} | Válidos: ${rawPedidosData.length} | Anulados: ${totalPedidosCargados - rawPedidosData.length}`);
                    if (rawPedidosData.length > 0) columnasExcel = Object.keys(rawPedidosData[0]);
                    inicializarFechasAvanceHoras();
                    poblarFiltroDepartamentos();
                    procesarDashboard();
                    if (seguimientoData.length > 0) { renderSeguimiento(); renderMetricasSeguimiento(); renderMapaSeguimiento(); actualizarDashboardEntregas(); }
                } catch (err) { alert('Error: ' + err.message); console.error(err); }
            };
            reader.readAsArrayBuffer(file);
        }

        function cargarExcelUsuarios(event) {
            const file = event.target.files[0]; if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const wb = XLSX.read(data, { type: 'array' });
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const rows = XLSX.utils.sheet_to_json(ws, { header: 1 });
                    usuariosMap = {};
                    rows.forEach(r => {
                        if (r && r.length >= 2) {
                            const n = String(r[0] || '').trim();
                            const id = String(r[1] || '').trim().toLowerCase().replace('.0','');
                            if (id && n) usuariosMap[id] = n;
                        }
                    });
                    alert(`Usuarios cargados: ${Object.keys(usuariosMap).length}`);
                    procesarDashboard();
                } catch (err) { alert('Error: ' + err.message); }
            };
            reader.readAsArrayBuffer(file);
        }

        function cargarFotos(event) {
            const files = event.target.files; if (!files || files.length === 0) return;
            Object.values(fotosUsuariosMap).forEach(url => {
                if (typeof url === 'string' && url.startsWith('blob:')) URL.revokeObjectURL(url);
            });
            fotosUsuariosMap = {}; let c = 0;
            Array.from(files).forEach(f => {
                if (f.type.startsWith('image/') || /\.(jpg|jpeg|png|webp)$/i.test(f.name)) {
                    const k = f.name.substring(0, f.name.lastIndexOf('.')).trim().toLowerCase();
                    fotosUsuariosMap[k] = URL.createObjectURL(f); c++;
                }
            });
            document.getElementById('lblFotos').innerText = `(${c} fotos)`;
            if (rawPedidosData.length > 0) procesarDashboard();
        }

        function poblarFiltroDepartamentos() {
            const sel = document.getElementById('fDepartamento');
            sel.innerHTML = '<option value="TODOS">TODOS LOS DEPARTAMENTOS</option>';
            const sd = new Set();
            rawPedidosData.forEach(r => { const d = getString(r, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']); if (d) sd.add(d); });
            Array.from(sd).sort().forEach(d => { const o = document.createElement('option'); o.value = d; o.textContent = d; sel.appendChild(o); });
        }

        function limpiarFiltros() {
            document.getElementById('fInicio').value = '';
            document.getElementById('fFin').value = '';
            document.getElementById('fDepartamento').value = 'TODOS';
            procesarDashboard();
        }

        function cargarSeguimientoLocal(event) {
            const file = event.target.files[0]; if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    let wb; try { wb = XLSX.read(data, { type: 'array' }); } catch (err) { const p = prompt('Contraseña:'); if (!p) return; wb = XLSX.read(data, { type: 'array', password: p }); }
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const json = XLSX.utils.sheet_to_json(ws);
                    seguimientoData = json.map(row => {
                        const nr = { ...row };
                        ['FECHA DESPACHO','FECHA ENTREGA','FECHA CAMBIO'].forEach(k => { if (nr[k]) { const d = normalizarFecha(nr[k]); if (d) nr[k] = d; } });
                        return nr;
                    });
                    alert(`Seguimiento cargado: ${seguimientoData.length}`);
                    renderSeguimiento(); renderMetricasSeguimiento(); renderMapaSeguimiento(); actualizarDashboardEntregas();
                } catch (err) { alert('Error: ' + err.message); }
            };
            reader.readAsArrayBuffer(file);
        }

        function cargarLeadTimes(event) {
            const file = event.target.files[0]; if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const wb = XLSX.read(data, { type: 'array' });
                    const ws = wb.Sheets[wb.SheetNames[0]];
                    const json = XLSX.utils.sheet_to_json(ws);
                    leadTimeData = json.map(row => {
                        const dep = String(row['DEPARTAMENTO'] || '').trim().toUpperCase();
                        const prov = String(row['PROVINCIA'] || '').trim().toUpperCase();
                        const lt = parseFloat(row['LEAD TIME'] || row['LEAD_TIME'] || 0);
                        return { departamento: dep, provincia: prov, lead_time: lt };
                    }).filter(i => i.provincia && i.lead_time > 0);
                    alert(`Lead Times cargados: ${leadTimeData.length}`);
                    renderSeguimiento();
                } catch (err) { alert('Error: ' + err.message); }
            };
            reader.readAsArrayBuffer(file);
        }

        function sincronizarDespachos() {
            if (!rawPedidosData || rawPedidosData.length === 0) { alert('Carga pedidos primero'); return; }
            const ex = new Set(seguimientoData.map(r => String(r['REGSALIDA'] || '').trim()));
            let ag = 0;
            rawPedidosData.forEach(row => {
                const rs = String(row['REGSALIDA'] || '').trim();
                if (!rs || ex.has(rs)) return;
                const dE = parseFechaHora(row, 'FECHA EMBALADO ALMACEN', 'HORA EMBALADO ALMACEN');
                const dD = parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO');
                if (!dE || !dD) return;
                seguimientoData.push({
                    'REGSALIDA': rs, 'TIPO DOC': row['TIPO DOC'] || '', 'SERIE GUIA': row['SERIE GUIA'] || '',
                    'NUMERO GUIA': row['NUMERO GUIA'] || '', 'SERIE FACT.': row['SERIE FACT.'] || '',
                    'NUMERO FACT.': row['NUMERO FACT.'] || '', 'FECHA': row['FECHA'] || '',
                    'CLIENTE': row['CLIENTE'] || '', 'ZONA': row['ZONA'] || '',
                    'UBIG DEPARTAMENTO': row['UBIG DEPARTAMENTO'] || '', 'UBIG PROVINCIA': row['UBIG PROVINCIA'] || '',
                    'UBIG DISTRITO': row['UBIG DISTRITO'] || '', 'P.LLEGADA': row['P.LLEGADA'] || '',
                    'TRANSPORTISTA': row['TRANSPORTISTA'] || '', 'FECHA DESPACHO': dD,
                    'SITUACION': 'Despachado', 'FECHA CAMBIO': new Date().toISOString(),
                    'BULTOS': row['BULTOS'] || 0, 'FECHA ENTREGA': '', 'USUARIO ENTREGA': '', 'URL_ENTREGA': ''
                });
                ex.add(rs); ag++;
            });
            if (ag > 0) { alert(`+${ag} despachos`); renderSeguimiento(); renderMetricasSeguimiento(); renderMapaSeguimiento(); actualizarDashboardEntregas(); }
            else alert('Sin nuevos');
        }

        // ============ PROCESAR DASHBOARD ============
        function procesarDashboard() {
            if (!rawPedidosData || rawPedidosData.length === 0) return;
            const fIni = document.getElementById('fInicio').value;
            const fFin = document.getElementById('fFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);

            let sitD = 0, sitI = 0, sitR = 0, sitP = 0, sitE = 0;
            datos.forEach(row => {
                const s = getString(row, ['SITUACION']).toUpperCase();
                if (s.includes('DIGITADO')) sitD++;
                else if (s.includes('IMPRESO')) sitI++;
                else if (s.includes('RECEPCIONADO')) sitR++;
                else if (s.includes('PREPARADO')) sitP++;
                else if (s.includes('EMBALADO')) sitE++;
            });
            document.getElementById('sit-digitado').innerText = fmtNum(sitD);
            document.getElementById('sit-impreso').innerText = fmtNum(sitI);
            document.getElementById('sit-recepcionado').innerText = fmtNum(sitR);
            document.getElementById('sit-preparado').innerText = fmtNum(sitP);
            document.getElementById('sit-embalado').innerText = fmtNum(sitE);

            let cD = 0, cI = 0, cR = 0, cP = 0, cE = 0, cDs = 0;
            let totLTP = 0, cntLTP = 0, totMI = 0, totEG = 0;
            let sitRd = 0, sitDv = 0;
            const pickM = {}, packM = {}, histM = {}, depMF = {}, depMG = {};
            dailyPickingUsersMap = {}; dailyPackingUsersMap = {};

            const cRecF = buscarPrimeraColumna(['FECHA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH','ANUL']);
            const cRecH = buscarPrimeraColumna(['HORA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH']);
            const cPreF = buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']);
            const cPreH = buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']);
            const cEmbF = buscarPrimeraColumna(['FECHA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL']);
            const cEmbH = buscarPrimeraColumna(['HORA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH']);
            const cDesF = buscarPrimeraColumna(['FECHA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL','ANUL']);
            const cDesH = buscarPrimeraColumna(['HORA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL']);

            datos.forEach(row => {
                const depV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO']) || 'DESCONOCIDO';
                const co = depF === 'TODOS' || depV === depF;
                const dF = normalizarFecha(row['FECHA DIGITACION']);
                const dI = combinarFechaHora(row['FECHA IMPRESION'], row['HORA IMPRESION']);
                const dR = cRecF ? combinarFechaHora(row[cRecF], cRecH ? row[cRecH] : null) : null;
                const dP = cPreF ? combinarFechaHora(row[cPreF], cPreH ? row[cPreH] : null) : null;
                const dE = cEmbF ? combinarFechaHora(row[cEmbF], cEmbH ? row[cEmbH] : null) : null;
                const dDs = cDesF ? combinarFechaHora(row[cDesF], cDesH ? row[cDesH] : null) : null;
                const sv = getString(row, ['SITUACION']).toUpperCase();
                const bV = getNumber(row, ['BULTOS']);
                const skV = getNumber(row, ['SKUs','SKU']);
                const cV = getNumber(row, ['CANTIDAD','UNIDADES']);

                if (co) {
                    if (dF && dentroDeRangoFecha(dF, fIni, fFin)) cD++;
                    if (dI && dentroDeRangoFecha(dI, fIni, fFin)) { cI++; totMI++; }
                    if (dR && dentroDeRangoFecha(dR, fIni, fFin)) cR++;
                    if (dP && dentroDeRangoFecha(dP, fIni, fFin)) {
                        cP++;
                        let dm = 0;
                        if (dR && dP >= dR) { dm = minutosLaborales(dR, dP) || 0; if (dm >= 1 && dm <= 20160) { totLTP += dm; cntLTP++; } }
                        let uP = String(row['USUARIO PREPARADO'] || '').trim().replace('.0','');
                        if (uP && uP !== 'null') {
                            let nR = obtenerNombreUsuario(uP);
                            if (!pickM[uP]) pickM[uP] = { id: uP, nombre: nR, pedidos: 0, sku: 0, cantidad: 0, sumLeadTime: 0, countLeadTime: 0 };
                            pickM[uP].pedidos++; pickM[uP].sku += skV; pickM[uP].cantidad += cV;
                            if (dm >= 1 && dm <= 720) { pickM[uP].sumLeadTime += dm; pickM[uP].countLeadTime++; }
                            const kD = obtenerFechaLocal(dP);
                            if (kD) {
                                if (!dailyPickingUsersMap[kD]) dailyPickingUsersMap[kD] = {};
                                if (!dailyPickingUsersMap[kD][uP]) {
                                    dailyPickingUsersMap[kD][uP] = { id: uP, nombre: nR, pedidos: 0, sku: 0, cantidad: 0, sumLeadTime: 0, countLeadTime: 0 };
                                }
                                dailyPickingUsersMap[kD][uP].pedidos++;
                                dailyPickingUsersMap[kD][uP].sku += skV;
                                dailyPickingUsersMap[kD][uP].cantidad += cV;
                                if (dm >= 1 && dm <= 20160) {
                                    dailyPickingUsersMap[kD][uP].sumLeadTime += dm;
                                    dailyPickingUsersMap[kD][uP].countLeadTime++;
                                }
                            }
                        }
                    }
                    if (dE && dentroDeRangoFecha(dE, fIni, fFin)) {
                        cE++; totEG++;
                        let uE = String(row['USUARIO EMBALADO'] || '').trim().replace('.0','');
                        if (uE && uE !== 'null') {
                            let nR = obtenerNombreUsuario(uE);
                            if (!packM[uE]) packM[uE] = { id: uE, nombre: nR, pedidos: 0, sku: 0, cantidad: 0 };
                            packM[uE].pedidos++; packM[uE].sku += skV; packM[uE].cantidad += cV;
                            const kD = obtenerFechaLocal(dE);
                            if (kD) { if (!dailyPackingUsersMap[kD]) dailyPackingUsersMap[kD] = {}; if (!dailyPackingUsersMap[kD][uE]) dailyPackingUsersMap[kD][uE] = { id: uE, nombre: nR, pedidos: 0, sku: 0, cantidad: 0 }; dailyPackingUsersMap[kD][uE].pedidos++; dailyPackingUsersMap[kD][uE].sku += skV; dailyPackingUsersMap[kD][uE].cantidad += cV; }
                        }
                    }
                    if (dDs && dentroDeRangoFecha(dDs, fIni, fFin)) {
                        cDs++;
                        if (!depMF[depV]) depMF[depV] = { pedidos: 0, bultos: 0 };
                        depMF[depV].pedidos++; depMF[depV].bultos += bV;
                    }
                    if (dDs && dentroDeRangoFecha(dDs, fIni, fFin)) { const k = obtenerFechaLocal(dDs); if (k) { if (!histM[k]) histM[k] = { desp: 0, prep: 0, emb: 0 }; histM[k].desp++; } }
                    if (dP && dentroDeRangoFecha(dP, fIni, fFin)) { const k = obtenerFechaLocal(dP); if (k) { if (!histM[k]) histM[k] = { desp: 0, prep: 0, emb: 0 }; histM[k].prep++; } }
                    if (dE && dentroDeRangoFecha(dE, fIni, fFin)) { const k = obtenerFechaLocal(dE); if (k) { if (!histM[k]) histM[k] = { desp: 0, prep: 0, emb: 0 }; histM[k].emb++; } }
                    if (dDs && dentroDeRangoFecha(dDs, fIni, fFin)) {
                        if (sv.includes('REDESPACHO') || sv.includes('REPROGRAMADO')) sitRd++;
                        else if (sv.includes('DEV')) sitDv++;
                    }
                }
                if (dDs && dentroDeRangoFecha(dDs, fIni, fFin)) {
                    if (!depMG[depV]) depMG[depV] = { pedidos: 0, bultos: 0 };
                    depMG[depV].pedidos++; depMG[depV].bultos += bV;
                }
            });

            document.getElementById('card-f-digitado').innerText = fmtNum(cD);
            document.getElementById('card-f-impreso').innerText = fmtNum(cI);
            document.getElementById('card-f-recepcion').innerText = fmtNum(cR);
            document.getElementById('card-f-preparado').innerText = fmtNum(cP);
            document.getElementById('card-f-embalado').innerText = fmtNum(cE);
            document.getElementById('card-f-despacho').innerText = fmtNum(cDs);
            const ltPM = cntLTP > 0 ? totLTP / cntLTP : 0;
            document.getElementById('card-leadtime-picking').innerText = formatearHorasMinutos(ltPM);
            document.getElementById('sit-redespacho').innerText = fmtNum(sitRd);
            document.getElementById('sit-devoluciones').innerText = fmtNum(sitDv);
            document.getElementById('tasa-redespacho').innerText = fmtPct(cDs > 0 ? (sitRd / cDs) * 100 : 0, 1) + ' del despacho';
            document.getElementById('tasa-devolucion').innerText = fmtPct(cDs > 0 ? (sitDv / cDs) * 100 : 0, 1) + ' del despacho';

            let anuladosEnRango = 0;
            anuladosData.forEach(row => {
                const dF = normalizarFecha(row['FECHA DIGITACION']) || normalizarFecha(row['FECHA']);
                if (!dF) return;
                if (!dentroDeRangoFecha(dF, fIni, fFin)) return;
                anuladosEnRango++;
            });

            const validosEnRango = cD;
            const totalEnRango = validosEnRango + anuladosEnRango;
            const tasaAnulacion = totalEnRango > 0 ? ((anuladosEnRango / totalEnRango) * 100) : 0;

            document.getElementById('tasa-anulados').innerText = fmtPct(tasaAnulacion, 1);
            document.getElementById('tasa-anulados-detalle').innerText = `${fmtNum(anuladosEnRango)} de ${fmtNum(totalEnRango)}`;

            const pI = document.getElementById('prodFechaInicio'), pF = document.getElementById('prodFechaFin');
            if (!pI.value || !pF.value) { const hoy = new Date(), h7 = new Date(); h7.setDate(hoy.getDate()-7); pI.value = formatearFechaInput(h7); pF.value = formatearFechaInput(hoy); }

            lastPickingDataMap = pickM; lastPackingDataMap = packM; lastHistoricoMap = histM;
            lastDepMapFiltrado = depMF; lastDepMapGlobal = depMG;

            renderGaugeChart(totEG, totMI, cE);
            renderHistoricoChart(histM);
            renderAvancePorHorasIndependiente();
            renderRankingPicking(pickM);
            renderRankingPacking(packM);
            renderTablaDepartamentos(depMF);
            renderMapaDashboard(depMG);
            renderProductividadPicking();
            renderDigVsImp();
            actualizarBadgePendientesOrdenado();
        }

        // ============ GRÁFICOS ============
        function renderGaugeChart(emb, metaI, nEmb) {
            const pct = metaI > 0 ? Math.min(Math.round((emb / metaI) * 100), 100) : 0;
            document.getElementById('gaugePercentage').innerText = fmtPct(pct, 0);
            document.getElementById('gaugeEmbaladosNum').innerText = fmtNum(nEmb);
            document.getElementById('gaugeEmbaladosVal').innerText = fmtNum(emb);
            document.getElementById('gaugeMetaVal').innerText = fmtNum(metaI);
            const ctx = document.getElementById('gaugeChart').getContext('2d');
            if (chartGaugeInst) chartGaugeInst.destroy();
            const needle = { id:'needle', afterDraw(chart) {
                const { ctx, chartArea: { width, height } } = chart;
                ctx.save();
                const cx = width/2, cy = height - 5;
                const r = Math.min(width, height) / 1.7;
                const a = Math.PI + (pct / 100) * Math.PI;
                ctx.translate(cx, cy); ctx.rotate(a);
                ctx.beginPath(); ctx.moveTo(0,-2); ctx.lineTo(r-12,0); ctx.lineTo(0,2);
                ctx.fillStyle = '#0f172a'; ctx.fill();
                ctx.beginPath(); ctx.arc(0,0,4,0,Math.PI*2); ctx.fillStyle = '#0f172a'; ctx.fill();
                ctx.restore();
            }};
            chartGaugeInst = new Chart(ctx, {
                type: 'doughnut',
                data: { datasets: [{ data: [40,30,30], backgroundColor: ['#ef4444','#f59e0b','#10b981'], borderWidth: 0 }] },
                options: { rotation: -90, circumference: 180, cutout: '72%', plugins: { datalabels: { display: false }, tooltip: { enabled: false } } },
                plugins: [needle]
            });
        }

        function renderHistoricoChart(histM) {
            const tipo = document.getElementById('selTipoGraficaHistorico').value;
            const labels = Object.keys(histM).sort(compararFechas);
            const dD = labels.map(k => histM[k].desp);
            const dP = labels.map(k => histM[k].prep);
            const dE = labels.map(k => histM[k].emb);
            const ctx = document.getElementById('historicoChart').getContext('2d');
            if (chartHistoricoInst) { chartHistoricoInst.destroy(); chartHistoricoInst = null; }
            const isBar = tipo === 'bar';
            const dL = { display: true, color: c => c.dataset.borderColor, font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'end', align: 'top', offset: 6, clip: false, backgroundColor: 'rgba(255,255,255,0.9)', borderRadius: 4, padding: { top: 2, bottom: 2, left: 4, right: 4 }, borderColor: 'rgba(200,200,200,0.3)', borderWidth: 1 };
            const dB = { display: true, color: '#fff', font: { size: 10, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'center', align: 'center', offset: 0, clip: false };
            const dC = isBar ? dB : dL;
            const colors = { desp: '#10b981', prep: '#6366f1', emb: '#f59e0b' };
            const dts = [
                { label: 'Despachados', data: dD, borderColor: colors.desp, backgroundColor: colors.desp, fill: false, tension: 0.3, pointRadius: isBar ? 0 : 5, pointHoverRadius: isBar ? 0 : 7, pointBackgroundColor: colors.desp, pointBorderColor: '#fff', pointBorderWidth: 2, borderWidth: isBar ? 1 : 2.5, borderRadius: isBar ? 4 : 0 },
                { label: 'Preparados', data: dP, borderColor: colors.prep, backgroundColor: colors.prep, fill: false, tension: 0.3, pointRadius: isBar ? 0 : 5, pointHoverRadius: isBar ? 0 : 7, pointBackgroundColor: colors.prep, pointBorderColor: '#fff', pointBorderWidth: 2, borderWidth: isBar ? 1 : 2.5, borderRadius: isBar ? 4 : 0 },
                { label: 'Embalados', data: dE, borderColor: colors.emb, backgroundColor: colors.emb, fill: false, tension: 0.3, pointRadius: isBar ? 0 : 5, pointHoverRadius: isBar ? 0 : 7, pointBackgroundColor: colors.emb, pointBorderColor: '#fff', pointBorderWidth: 2, borderWidth: isBar ? 1 : 2.5, borderRadius: isBar ? 4 : 0 }
            ];
            chartHistoricoInst = new Chart(ctx, {
                type: tipo,
                data: { labels, datasets: dts },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { position: 'top', labels: { boxWidth: 10, font: { size: 10 }, usePointStyle: true, pointStyle: isBar ? 'rectRounded' : 'circle', padding: 12 } }, datalabels: dC },
                    scales: { x: { grid: { display: false, drawBorder: false }, ticks: { font: { size: 9 }, maxRotation: 35, minRotation: 20, color: '#64748b' } }, y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)', drawBorder: false }, ticks: { font: { size: 9 }, color: '#64748b' } } }
                }
            });
            chartHistoricoInst.canvas.addEventListener('dblclick', function(e) {
                const p = chartHistoricoInst.getElementsAtEventForMode(e, 'nearest', { intersect: true }, true);
                if (p.length) { const ds = p[0].datasetIndex, idx = p[0].index; abrirModalDetalleFechaTipo(labels[idx], ds === 0 ? 'desp' : (ds === 1 ? 'prep' : 'emb')); }
            });
        }

        function renderRankingPicking(map) {
            const sort = document.getElementById('sortPicking').value;
            let list = Object.values(map).map(i => ({ ...i, leadTimeMin: i.countLeadTime > 0 ? i.sumLeadTime / i.countLeadTime : 0 }));
            if (sort === 'leadTime') list.sort((a,b) => a.leadTimeMin - b.leadTimeMin); else list.sort((a,b) => b[sort] - a[sort]);
            const tb = document.getElementById('tb-picking'); tb.innerHTML = '';
            list.forEach((it, idx) => {
                const fU = obtenerFotoUsuario(it.id, it.nombre);
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100 cursor-pointer";
                tr.ondblclick = () => abrirModalDetalleUsuario(it.id, 'PREPARADO', it.nombre);
                tr.innerHTML = `<td class="p-1.5 font-bold text-slate-400">${idx+1}</td><td class="p-1.5 font-medium text-slate-800 flex items-center gap-2"><img src="${fU}" class="w-8 h-8 rounded-full object-cover border-2 border-slate-200 shadow-sm"><span class="truncate max-w-[130px]">${it.nombre}</span></td><td class="p-1.5 text-center font-semibold">${fmtNum(it.pedidos)}</td><td class="p-1.5 text-center text-slate-600">${fmtNum(it.sku)}</td><td class="p-1.5 text-right font-bold">${fmtNum(it.cantidad)}</td><td class="p-1.5 text-right font-semibold text-indigo-600">${formatearHorasMinutos(it.leadTimeMin)}</td>`;
                tb.appendChild(tr);
            });
            const ctx = document.getElementById('chartPicking').getContext('2d');
            if (chartPickingInst) { chartPickingInst.destroy(); chartPickingInst = null; }
            const met = document.getElementById('selFiltroMetricaPicking').value;
            const lbl = list.map(i => formatearNombreVisual(i.nombre));
            let ds;
            if (met === 'pedidos') ds = { label: 'Pedidos', data: list.map(i => i.pedidos), borderColor: '#6366f1', backgroundColor: 'rgba(99,102,241,0.2)' };
            else if (met === 'sku') ds = { label: 'SKUs', data: list.map(i => i.sku), borderColor: '#06b6d4', backgroundColor: 'rgba(6,182,212,0.2)' };
            else if (met === 'cantidad') ds = { label: 'Cantidades', data: list.map(i => i.cantidad), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.2)' };
            else ds = { label: 'Lead Time', data: list.map(i => i.leadTimeMin), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.2)' };
            chartPickingInst = new Chart(ctx, {
                type: 'line',
                data: { labels: lbl, datasets: [ds] },
                options: { responsive: true, maintainAspectRatio: false, layout: { padding: { top: 25, bottom: 10 } }, plugins: { legend: { position: 'top', labels: { boxWidth: 8, font: { size: 9 } } }, datalabels: { display: c => c.dataset.data[c.dataIndex] > 0, color: ds.borderColor, font: { size: 9, weight: 'bold' }, formatter: v => met === 'leadTime' ? formatearHorasMinutos(v) : fmtNum(v), anchor: 'end', align: 'top', offset: 4, clip: false } }, scales: { x: { ticks: { autoSkip: false, rotation: 35, font: { size: 9 } }, grid: { display: false } }, y: { beginAtZero: true } } }
            });
        }

        function renderRankingPacking(map) {
            const sort = document.getElementById('sortPacking').value;
            const list = Object.values(map).sort((a,b) => b[sort] - a[sort]);
            const tb = document.getElementById('tb-packing'); tb.innerHTML = '';
            list.forEach((it, idx) => {
                const fU = obtenerFotoUsuario(it.id, it.nombre);
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100 cursor-pointer";
                tr.ondblclick = () => abrirModalDetalleUsuario(it.id, 'EMBALADO', it.nombre);
                tr.innerHTML = `<td class="p-1.5 font-bold text-slate-400">${idx+1}</td><td class="p-1.5 font-medium text-slate-800 flex items-center gap-2"><img src="${fU}" class="w-8 h-8 rounded-full object-cover border-2 border-slate-200 shadow-sm"><span class="truncate max-w-[130px]">${it.nombre}</span></td><td class="p-1.5 text-center font-semibold">${fmtNum(it.pedidos)}</td><td class="p-1.5 text-center text-slate-600">${fmtNum(it.sku)}</td><td class="p-1.5 text-right font-bold">${fmtNum(it.cantidad)}</td>`;
                tb.appendChild(tr);
            });
            const ctx = document.getElementById('chartPacking').getContext('2d');
            if (chartPackingInst) { chartPackingInst.destroy(); chartPackingInst = null; }
            const met = document.getElementById('selFiltroMetricaPacking').value;
            const lbl = list.map(i => formatearNombreVisual(i.nombre));
            let ds;
            if (met === 'pedidos') ds = { label: 'Pedidos', data: list.map(i => i.pedidos), borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.2)' };
            else if (met === 'sku') ds = { label: 'SKUs', data: list.map(i => i.sku), borderColor: '#8b5cf6', backgroundColor: 'rgba(139,92,246,0.2)' };
            else ds = { label: 'Cantidades', data: list.map(i => i.cantidad), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.2)' };
            chartPackingInst = new Chart(ctx, {
                type: 'line',
                data: { labels: lbl, datasets: [ds] },
                options: { responsive: true, maintainAspectRatio: false, layout: { padding: { top: 25, bottom: 10 } }, plugins: { legend: { position: 'top', labels: { boxWidth: 8, font: { size: 9 } } }, datalabels: { display: c => c.dataset.data[c.dataIndex] > 0, color: ds.borderColor, font: { size: 9, weight: 'bold' }, formatter: v => fmtNum(v), anchor: 'end', align: 'top', offset: 4, clip: false } }, scales: { x: { ticks: { autoSkip: false, rotation: 35, font: { size: 9 } }, grid: { display: false } }, y: { beginAtZero: true } } }
            });
        }

        function renderTablaDepartamentos(map) {
            const list = Object.keys(map).map(k => ({ dep: k, ...map[k] })).sort((a,b) => b.pedidos - a.pedidos);
            const tb = document.getElementById('tb-departamentos'); tb.innerHTML = '';
            list.forEach(it => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100 cursor-pointer";
                tr.ondblclick = () => abrirModalTransportistas(it.dep);
                tr.title = 'Doble clic para ver transportistas';
                tr.innerHTML = `<td class="p-1.5 font-medium text-slate-700">${it.dep} <span class="text-[9px] text-blue-500">(Ver 🚚)</span></td><td class="p-1.5 text-center font-bold text-slate-800">${fmtNum(it.pedidos)}</td><td class="p-1.5 text-right text-amber-700 font-bold">${fmtNum(it.bultos || 0)}</td>`;
                tb.appendChild(tr);
            });
        }

        function obtenerDatosProductividadRango(tipo, fechaInicio, fechaFin, departamento) {
            const map = tipo === 'picking' ? dailyPickingUsersMap : dailyPackingUsersMap;
            const fechasDisponibles = Object.keys(map).sort();
            let fechasUsar = fechasDisponibles;
            if (fechaInicio && fechaFin) {
                fechasUsar = fechasDisponibles.filter(f => f >= fechaInicio && f <= fechaFin);
                if (fechasUsar.length === 0) { fechasUsar = fechasDisponibles; }
            }
            const acum = {};
            fechasUsar.forEach(f => {
                const users = map[f];
                if (!users) return;
                for (let uid in users) {
                    const u = users[uid];
                    if (!acum[uid]) acum[uid] = { id: uid, nombre: u.nombre, pedidos: 0, sku: 0, cantidad: 0, sumLeadTime: 0, countLeadTime: 0 };
                    acum[uid].pedidos += u.pedidos;
                    acum[uid].sku += u.sku;
                    acum[uid].cantidad += u.cantidad;
                    if (u.sumLeadTime) acum[uid].sumLeadTime += u.sumLeadTime;
                    if (u.countLeadTime) acum[uid].countLeadTime += u.countLeadTime;
                }
            });
            return Object.values(acum).map(u => ({
                ...u,
                leadTime: u.countLeadTime > 0 ? u.sumLeadTime / u.countLeadTime : 0,
                horasTrabajadas: u.sumLeadTime || 0
            }));
        }

        function renderProductividadPicking() {
            const tipo = document.getElementById('prodTipoSelect').value;
            const fI = document.getElementById('prodFechaInicio').value;
            const fF = document.getElementById('prodFechaFin').value;
            const dep = document.getElementById('fDepartamento').value;
            const met = document.getElementById('prodMetricaSelect').value;
            const tb = document.getElementById('tb-productividad'); tb.innerHTML = '';
            if (!fI || !fF) {
                if (chartProductividadInst) { chartProductividadInst.destroy(); chartProductividadInst = null; }
                tb.innerHTML = '<tr><td colspan="3" class="text-center py-2 text-slate-400">Selecciona un rango</td></tr>';
                window._productividadData = { processed: [], imagenes: [] };
                return;
            }
            const datos = obtenerDatosProductividadRango(tipo, fI, fF, dep);
            if (datos.length === 0) {
                if (chartProductividadInst) { chartProductividadInst.destroy(); chartProductividadInst = null; }
                tb.innerHTML = '<tr><td colspan="3" class="text-center py-2 text-slate-400">Sin registros</td></tr>';
                window._productividadData = { processed: [], imagenes: [] };
                return;
            }
            const total = datos.reduce((s, u) => s + u[met], 0);
            const processed = datos.map(u => ({ ...u, val: u[met], pct: total > 0 ? parseFloat(((u[met] / total) * 100).toFixed(1)) : 0 })).sort((a,b) => b.val - a.val);
            processed.forEach(it => {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td class="p-1 font-medium text-slate-700 truncate max-w-[100px]">${it.nombre}</td><td class="p-1 text-right text-slate-600 font-semibold">${fmtNum(it.val)}</td><td class="p-1 text-right text-emerald-600 font-bold">${fmtDec(it.pct, 1)}%</td>`;
                tb.appendChild(tr);
            });
            const ctx = document.getElementById('chartProductividad').getContext('2d');
            if (chartProductividadInst) { chartProductividadInst.destroy(); chartProductividadInst = null; }
            const imagenes = processed.map(i => { const img = new Image(); img.src = obtenerFotoUsuario(i.id, i.nombre); return img; });
            window._productividadData = { processed, imagenes };
            const fotoPlugin = { id: 'fotosProd', afterDraw(chart) {
                const { ctx, chartArea: { top, bottom, left, right } } = chart;
                const meta = chart.getDatasetMeta(0);
                meta.data.forEach((el, idx) => {
                    const x = el.x, y = el.y;
                    if (x < left || x > right || y < top || y > bottom) return;
                    const img = imagenes[idx];
                    if (img && img.complete && img.naturalWidth > 0) {
                        const size = 28, cx = x, cy = y - 8;
                        ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.closePath(); ctx.clip();
                        ctx.drawImage(img, cx - size/2, cy - size/2, size, size); ctx.restore();
                        ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.strokeStyle = '#10b981'; ctx.lineWidth = 2; ctx.stroke();
                        ctx.save(); ctx.fillStyle = '#0f172a'; ctx.font = 'bold 8px Arial'; ctx.textAlign = 'center';
                        ctx.fillText(`${fmtDec(processed[idx].pct, 1)}%`, cx, cy + size/2 + 10); ctx.restore();
                    }
                });
            }};
            chartProductividadInst = new Chart(ctx, {
                type: 'line',
                data: { labels: processed.map(i => formatearNombreVisual(i.nombre)), datasets: [{ label: '% Aporte', data: processed.map(i => i.pct), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.2)', fill: true, tension: 0.3, pointRadius: 0, pointHoverRadius: 0 }] },
                options: { responsive: true, maintainAspectRatio: false, layout: { padding: { top: 35, bottom: 15, left: 10, right: 30 } }, plugins: { legend: { display: false }, datalabels: { display: false } }, scales: { x: { ticks: { autoSkip: true, maxRotation: 35, minRotation: 20, font: { size: 8 } }, grid: { display: false } }, y: { beginAtZero: true, max: 100 } } },
                plugins: [fotoPlugin]
            });
        }

        // ============ MAPAS ============
        const DEPARTAMENTOS_PERU = {
            'AMAZONAS': { lon: -78.0, lat: -5.5 }, 'ANCASH': { lon: -77.5, lat: -8.8 }, 'APURIMAC': { lon: -73.0, lat: -14.0 },
            'AREQUIPA': { lon: -72.0, lat: -16.3 }, 'AYACUCHO': { lon: -74.0, lat: -13.0 }, 'CAJAMARCA': { lon: -78.5, lat: -6.5 },
            'CALLAO': { lon: -77.1, lat: -12.1 }, 'CUSCO': { lon: -72.5, lat: -13.5 }, 'HUANCAVELICA': { lon: -75.0, lat: -13.0 },
            'HUANUCO': { lon: -76.2, lat: -9.5 }, 'ICA': { lon: -75.5, lat: -14.0 }, 'JUNIN': { lon: -75.5, lat: -11.5 },
            'LA LIBERTAD': { lon: -78.5, lat: -8.0 }, 'LAMBAYEQUE': { lon: -79.8, lat: -6.5 }, 'LIMA': { lon: -77.0, lat: -11.5 },
            'LORETO': { lon: -74.0, lat: -3.5 }, 'MADRE DE DIOS': { lon: -70.5, lat: -11.5 }, 'MOQUEGUA': { lon: -71.0, lat: -17.0 },
            'PASCO': { lon: -75.5, lat: -10.5 }, 'PIURA': { lon: -80.0, lat: -5.0 }, 'PUNO': { lon: -70.0, lat: -15.5 },
            'SAN MARTIN': { lon: -76.5, lat: -6.5 }, 'TACNA': { lon: -70.0, lat: -18.0 }, 'TUMBES': { lon: -80.0, lat: -3.5 },
            'UCAYALI': { lon: -73.5, lat: -8.5 }
        };
        const PERU_GEOJSON = { "type": "FeatureCollection", "features": [
            { "type": "Feature", "properties": { "NOMBRE": "Amazonas" }, "geometry": { "type": "Polygon", "coordinates": [[[-78.5, -5.5], [-78.0, -5.0], [-77.5, -5.2], [-77.3, -5.5], [-77.5, -5.8], [-78.0, -6.0], [-78.3, -5.8], [-78.5, -5.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Áncash" }, "geometry": { "type": "Polygon", "coordinates": [[[-78.5, -8.0], [-77.8, -8.0], [-77.5, -8.3], [-77.3, -8.6], [-77.5, -9.0], [-77.8, -9.3], [-78.2, -9.5], [-78.5, -9.2], [-78.7, -8.8], [-78.5, -8.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Apurímac" }, "geometry": { "type": "Polygon", "coordinates": [[[-73.8, -13.5], [-73.2, -13.3], [-72.8, -13.5], [-72.5, -13.8], [-72.8, -14.2], [-73.2, -14.5], [-73.6, -14.3], [-73.8, -14.0], [-73.8, -13.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Arequipa" }, "geometry": { "type": "Polygon", "coordinates": [[[-73.0, -15.5], [-72.0, -15.2], [-71.5, -15.5], [-71.0, -15.8], [-71.2, -16.2], [-71.5, -16.5], [-72.0, -16.8], [-72.5, -17.0], [-73.0, -16.8], [-73.2, -16.5], [-73.0, -15.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Ayacucho" }, "geometry": { "type": "Polygon", "coordinates": [[[-74.5, -12.5], [-73.8, -12.3], [-73.5, -12.5], [-73.2, -12.8], [-73.3, -13.2], [-73.6, -13.5], [-74.0, -13.8], [-74.5, -14.0], [-74.8, -13.5], [-74.5, -12.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Cajamarca" }, "geometry": { "type": "Polygon", "coordinates": [[[-79.5, -6.0], [-78.8, -5.8], [-78.5, -6.0], [-78.2, -6.3], [-78.0, -6.6], [-78.3, -7.0], [-78.8, -7.3], [-79.2, -7.5], [-79.5, -7.2], [-79.8, -6.8], [-79.5, -6.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Callao" }, "geometry": { "type": "Polygon", "coordinates": [[[-77.2, -12.0], [-77.0, -12.0], [-76.9, -12.1], [-77.0, -12.2], [-77.2, -12.2], [-77.3, -12.1], [-77.2, -12.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Cusco" }, "geometry": { "type": "Polygon", "coordinates": [[[-73.5, -13.0], [-72.5, -12.8], [-72.0, -13.0], [-71.5, -13.3], [-71.7, -13.7], [-72.0, -14.0], [-72.5, -14.3], [-73.0, -14.5], [-73.5, -14.3], [-73.8, -14.0], [-73.5, -13.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Huancavelica" }, "geometry": { "type": "Polygon", "coordinates": [[[-75.5, -12.5], [-74.8, -12.3], [-74.5, -12.5], [-74.2, -12.8], [-74.3, -13.2], [-74.6, -13.5], [-75.0, -13.8], [-75.5, -14.0], [-75.8, -13.5], [-75.5, -12.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Huánuco" }, "geometry": { "type": "Polygon", "coordinates": [[[-77.0, -9.0], [-76.2, -8.8], [-75.8, -9.0], [-75.5, -9.3], [-75.6, -9.7], [-75.8, -10.0], [-76.2, -10.3], [-76.8, -10.5], [-77.2, -10.2], [-77.0, -9.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Ica" }, "geometry": { "type": "Polygon", "coordinates": [[[-76.0, -13.5], [-75.2, -13.3], [-74.8, -13.5], [-74.5, -13.8], [-74.6, -14.2], [-74.8, -14.5], [-75.2, -14.8], [-75.8, -15.0], [-76.2, -14.8], [-76.0, -13.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Junín" }, "geometry": { "type": "Polygon", "coordinates": [[[-76.5, -10.8], [-75.8, -10.5], [-75.2, -10.8], [-74.8, -11.2], [-75.0, -11.6], [-75.3, -12.0], [-75.8, -12.3], [-76.2, -12.5], [-76.8, -12.0], [-76.5, -10.8]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "La Libertad" }, "geometry": { "type": "Polygon", "coordinates": [[[-79.5, -7.5], [-78.8, -7.3], [-78.5, -7.5], [-78.2, -7.8], [-78.0, -8.2], [-78.3, -8.5], [-78.8, -8.8], [-79.2, -9.0], [-79.5, -8.8], [-79.8, -8.2], [-79.5, -7.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Lambayeque" }, "geometry": { "type": "Polygon", "coordinates": [[[-80.5, -6.0], [-79.8, -5.8], [-79.5, -6.0], [-79.2, -6.3], [-79.0, -6.6], [-79.2, -7.0], [-79.8, -7.3], [-80.2, -7.5], [-80.5, -7.2], [-80.8, -6.8], [-80.5, -6.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Lima" }, "geometry": { "type": "Polygon", "coordinates": [[[-77.5, -10.5], [-76.8, -10.3], [-76.5, -10.5], [-76.2, -10.8], [-76.3, -11.2], [-76.5, -11.5], [-76.8, -11.8], [-77.2, -12.0], [-77.8, -11.8], [-77.5, -10.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Loreto" }, "geometry": { "type": "Polygon", "coordinates": [[[-76.0, -2.5], [-74.0, -2.0], [-72.5, -2.5], [-71.0, -3.0], [-70.5, -3.5], [-71.0, -4.0], [-72.0, -4.5], [-73.5, -5.0], [-75.0, -5.5], [-76.5, -5.0], [-77.0, -4.5], [-76.0, -2.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Madre de Dios" }, "geometry": { "type": "Polygon", "coordinates": [[[-72.0, -10.5], [-70.5, -10.0], [-69.5, -10.5], [-68.5, -11.0], [-68.8, -11.5], [-69.0, -12.0], [-69.5, -12.5], [-70.0, -13.0], [-71.0, -12.8], [-72.0, -12.5], [-72.5, -12.0], [-72.0, -10.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Moquegua" }, "geometry": { "type": "Polygon", "coordinates": [[[-72.0, -16.0], [-71.0, -15.8], [-70.5, -16.0], [-70.2, -16.3], [-70.3, -16.7], [-70.5, -17.0], [-71.0, -17.3], [-71.5, -17.5], [-72.0, -17.3], [-72.3, -17.0], [-72.0, -16.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Pasco" }, "geometry": { "type": "Polygon", "coordinates": [[[-76.5, -9.8], [-75.8, -9.5], [-75.2, -9.8], [-74.8, -10.2], [-75.0, -10.6], [-75.3, -11.0], [-75.8, -11.3], [-76.2, -11.5], [-76.8, -11.2], [-76.5, -9.8]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Piura" }, "geometry": { "type": "Polygon", "coordinates": [[[-81.0, -4.5], [-80.2, -4.3], [-79.8, -4.5], [-79.5, -4.8], [-79.3, -5.2], [-79.5, -5.5], [-80.0, -5.8], [-80.5, -6.0], [-81.0, -5.8], [-81.3, -5.2], [-81.0, -4.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Puno" }, "geometry": { "type": "Polygon", "coordinates": [[[-71.0, -14.5], [-70.0, -14.0], [-69.0, -14.5], [-68.5, -15.0], [-68.8, -15.5], [-69.0, -16.0], [-69.5, -16.5], [-70.0, -17.0], [-70.5, -17.5], [-71.0, -17.0], [-71.5, -16.5], [-71.0, -14.5]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "San Martín" }, "geometry": { "type": "Polygon", "coordinates": [[[-77.5, -6.0], [-76.8, -5.8], [-76.2, -6.0], [-75.8, -6.3], [-75.6, -6.7], [-75.8, -7.0], [-76.2, -7.3], [-76.8, -7.5], [-77.2, -7.3], [-77.5, -7.0], [-77.8, -6.5], [-77.5, -6.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Tacna" }, "geometry": { "type": "Polygon", "coordinates": [[[-71.0, -17.0], [-70.0, -16.8], [-69.5, -17.0], [-69.2, -17.3], [-69.3, -17.7], [-69.5, -18.0], [-70.0, -18.3], [-70.5, -18.5], [-71.0, -18.3], [-71.3, -18.0], [-71.0, -17.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Tumbes" }, "geometry": { "type": "Polygon", "coordinates": [[[-80.5, -3.0], [-79.8, -2.8], [-79.5, -3.0], [-79.2, -3.3], [-79.0, -3.6], [-79.2, -4.0], [-79.8, -4.3], [-80.2, -4.5], [-80.5, -4.2], [-80.8, -3.8], [-80.5, -3.0]]] } },
            { "type": "Feature", "properties": { "NOMBRE": "Ucayali" }, "geometry": { "type": "Polygon", "coordinates": [[[-75.0, -7.5], [-73.5, -7.0], [-72.0, -7.5], [-70.5, -8.0], [-70.0, -8.5], [-70.5, -9.0], [-71.5, -9.5], [-73.0, -10.0], [-74.5, -10.5], [-75.5, -10.0], [-76.0, -9.5], [-75.0, -7.5]]] } }
        ]};

        function renderMapaDashboard(depList) {
            const cont = document.getElementById('mapaDashboard'); if (!cont) return;
            const rect = cont.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) { setTimeout(() => renderMapaDashboard(depList), 200); return; }
            cont.innerHTML = '';
            const canvas = document.createElement('canvas');
            canvas.width = rect.width; canvas.height = rect.height;
            canvas.style.width = '100%'; canvas.style.height = '100%';
            cont.appendChild(canvas);
            const ctx = canvas.getContext('2d');
            const w = canvas.width, h = canvas.height;
            let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            PERU_GEOJSON.features.forEach(f => { f.geometry.coordinates[0].forEach(p => { if (p[0] < minX) minX = p[0]; if (p[0] > maxX) maxX = p[0]; if (p[1] < minY) minY = p[1]; if (p[1] > maxY) maxY = p[1]; }); });
            const pad = 20;
            const sX = (w - pad*2) / (maxX - minX);
            const sY = (h - pad*2) / (maxY - minY);
            const sc = Math.min(sX, sY);
            const oX = (w - (maxX - minX) * sc) / 2 - minX * sc;
            const oY = (h - (maxY - minY) * sc) / 2 - minY * sc;
            function proj(lon, lat) { return [lon * sc + oX, lat * sc + oY]; }
            ctx.fillStyle = '#f0f4f8'; ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = '#64748b'; ctx.font = 'bold 12px sans-serif'; ctx.textAlign = 'center'; ctx.fillText('Mapa de Distribución - Perú', w/2, 18);
            PERU_GEOJSON.features.forEach(feat => {
                const coords = feat.geometry.coordinates[0];
                ctx.beginPath();
                coords.forEach((p, i) => { const [x, y] = proj(p[0], p[1]); i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y); });
                ctx.closePath();
                ctx.fillStyle = '#e2e8f0'; ctx.fill();
                ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 1.5; ctx.stroke();
                const cX = coords.reduce((s, p) => s + p[0], 0) / coords.length;
                const cY = coords.reduce((s, p) => s + p[1], 0) / coords.length;
                const [cx, cy] = proj(cX, cY);
                ctx.fillStyle = '#475569'; ctx.font = '8px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(feat.properties.NOMBRE, cx, cy);
            });
            if (!depList || Object.keys(depList).length === 0) {
                ctx.fillStyle = '#94a3b8'; ctx.font = '14px sans-serif'; ctx.textAlign = 'center';
                ctx.fillText('Cargando datos...', w/2, h/2);
                return;
            }
            const list = Object.keys(depList).map(k => ({ dep: k, ...depList[k] }));
            const maxP = list.reduce((m, d) => Math.max(m, d.pedidos), 0);
            list.forEach(item => {
                const coords = DEPARTAMENTOS_PERU[item.dep.toUpperCase().trim()];
                if (!coords) return;
                const [x, y] = proj(coords.lon, coords.lat);
                const radio = maxP > 0 ? Math.min(Math.max((item.pedidos / maxP) * 20, 6), 35) : 8;
                ctx.shadowColor = 'rgba(0,0,0,0.15)'; ctx.shadowBlur = 8; ctx.shadowOffsetY = 2;
                const grad = ctx.createRadialGradient(x - radio*0.3, y - radio*0.3, 0, x, y, radio);
                grad.addColorStop(0, '#34d399'); grad.addColorStop(0.6, '#10b981'); grad.addColorStop(1, '#059669');
                ctx.beginPath(); ctx.arc(x, y, radio, 0, Math.PI*2); ctx.fillStyle = grad; ctx.fill();
                ctx.shadowColor = 'transparent'; ctx.shadowBlur = 0;
                ctx.strokeStyle = 'white'; ctx.lineWidth = 2; ctx.stroke();
                ctx.fillStyle = 'white'; ctx.font = 'bold 11px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(fmtNum(item.pedidos), x, y);
            });
        }

        function renderMapaSeguimiento() {
            const cont = document.getElementById('mapaSeguimiento'); if (!cont) return;
            const depMap = {};
            seguimientoData.forEach(row => {
                const dep = row['UBIG DEPARTAMENTO'] || 'DESCONOCIDO';
                if (!depMap[dep]) depMap[dep] = { entregados: 0, pendientes: 0 };
                if (row['SITUACION'] === 'Entregado') depMap[dep].entregados++;
                else depMap[dep].pendientes++;
            });
            renderMapaGenerico(cont, depMap, 'entregados', 'Seguimiento de Entregas');
        }

        function renderMapaEntregas(datos) {
            const cont = document.getElementById('mapaEntregas'); if (!cont) return;
            const depMap = {};
            (datos || []).forEach(row => {
                const dep = row['UBIG DEPARTAMENTO'] || 'DESCONOCIDO';
                if (!depMap[dep]) depMap[dep] = { entregados: 0, pendientes: 0 };
                if (row['SITUACION'] === 'Entregado') depMap[dep].entregados++;
                else depMap[dep].pendientes++;
            });
            renderMapaGenerico(cont, depMap, 'entregados', 'Dashboard de Entregas');
        }

        function renderMapaGenerico(cont, depMap, metrica, titulo) {
            const rect = cont.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) { setTimeout(() => renderMapaGenerico(cont, depMap, metrica, titulo), 200); return; }
            cont.innerHTML = '';
            const canvas = document.createElement('canvas');
            canvas.width = rect.width; canvas.height = rect.height;
            canvas.style.width = '100%'; canvas.style.height = '100%';
            cont.appendChild(canvas);
            const ctx = canvas.getContext('2d');
            const w = canvas.width, h = canvas.height;
            let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
            PERU_GEOJSON.features.forEach(f => { f.geometry.coordinates[0].forEach(p => { if (p[0] < minX) minX = p[0]; if (p[0] > maxX) maxX = p[0]; if (p[1] < minY) minY = p[1]; if (p[1] > maxY) maxY = p[1]; }); });
            const pad = 20;
            const sX = (w - pad*2) / (maxX - minX);
            const sY = (h - pad*2) / (maxY - minY);
            const sc = Math.min(sX, sY);
            const oX = (w - (maxX - minX) * sc) / 2 - minX * sc;
            const oY = (h - (maxY - minY) * sc) / 2 - minY * sc;
            function proj(lon, lat) { return [lon * sc + oX, lat * sc + oY]; }
            ctx.fillStyle = '#f0f4f8'; ctx.fillRect(0, 0, w, h);
            ctx.fillStyle = '#64748b'; ctx.font = 'bold 12px sans-serif'; ctx.textAlign = 'center'; ctx.fillText(titulo || 'Mapa de Perú', w/2, 18);
            PERU_GEOJSON.features.forEach(feat => {
                const coords = feat.geometry.coordinates[0];
                ctx.beginPath();
                coords.forEach((p, i) => { const [x, y] = proj(p[0], p[1]); i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y); });
                ctx.closePath();
                ctx.fillStyle = '#e2e8f0'; ctx.fill();
                ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 1; ctx.stroke();
            });
            if (!depMap || Object.keys(depMap).length === 0) {
                ctx.fillStyle = '#94a3b8'; ctx.font = '14px sans-serif'; ctx.textAlign = 'center';
                ctx.fillText('Sin datos disponibles', w/2, h/2); return;
            }
            const maxV = Object.values(depMap).reduce((m, d) => Math.max(m, d[metrica] || 0), 0);
            Object.keys(depMap).forEach(dep => {
                const coords = DEPARTAMENTOS_PERU[dep.toUpperCase().trim()];
                if (!coords) return;
                const v = depMap[dep][metrica] || 0;
                const [x, y] = proj(coords.lon, coords.lat);
                const r = maxV > 0 ? Math.min(Math.max((v / maxV) * 20, 6), 30) : 8;
                const color = v > 0 ? '#10b981' : '#f59e0b';
                const grad = ctx.createRadialGradient(x - r*0.3, y - r*0.3, 0, x, y, r);
                grad.addColorStop(0, v > 0 ? '#34d399' : '#fbbf24'); grad.addColorStop(1, color);
                ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI*2); ctx.fillStyle = grad; ctx.fill();
                ctx.strokeStyle = 'white'; ctx.lineWidth = 2; ctx.stroke();
                ctx.fillStyle = 'white'; ctx.font = 'bold 10px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(v || '0', x, y); ctx.textBaseline = 'alphabetic';
            });
        }

        // ============ MODAL FERIADOS ============
        function abrirModalFeriados() {
            const trabajados = HORARIO_LABORAL.feriadosTrabajados || [];
            const cont = document.getElementById('listaFeriados');
            cont.innerHTML = HORARIO_LABORAL.feriados.map(f => {
                const d = new Date(f + 'T12:00:00');
                const dias = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
                const diaSem = dias[d.getDay()];
                const nombre = NOMBRES_FERIADOS[f] || '—';
                const check = trabajados.includes(f) ? 'checked' : '';
                return `
                    <label class="flex items-center gap-3 p-2.5 rounded-lg hover:bg-orange-50 cursor-pointer border border-transparent hover:border-orange-200 transition">
                        <input type="checkbox" class="feriado-check" value="${f}" ${check}
                               style="width:16px;height:16px;accent-color:#ea580c;cursor:pointer;">
                        <div class="flex-1">
                            <p class="text-xs font-bold text-slate-800">${f} <span class="text-slate-500 font-normal">(${diaSem})</span></p>
                            <p class="text-[10px] text-slate-500">${nombre}</p>
                        </div>
                        <span class="text-[9px] font-bold uppercase px-2 py-0.5 rounded-full ${trabajados.includes(f) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'}">
                            ${trabajados.includes(f) ? 'LABORABLE' : 'NO LABORABLE'}
                        </span>
                    </label>
                `;
            }).join('');

            cont.querySelectorAll('.feriado-check').forEach(cb => {
                cb.addEventListener('change', function() {
                    const span = this.parentElement.querySelector('span:last-child');
                    if (this.checked) {
                        span.className = 'text-[9px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700';
                        span.textContent = 'LABORABLE';
                    } else {
                        span.className = 'text-[9px] font-bold uppercase px-2 py-0.5 rounded-full bg-red-100 text-red-700';
                        span.textContent = 'NO LABORABLE';
                    }
                    actualizarContadorFeriados();
                });
            });

            actualizarContadorFeriados();
            document.getElementById('modalFeriados').classList.remove('hidden');
        }

        function actualizarContadorFeriados() {
            const n = document.querySelectorAll('.feriado-check:checked').length;
            document.getElementById('contadorFeriados').innerText =
                `${n} feriado${n === 1 ? '' : 's'} trabajado${n === 1 ? '' : 's'}`;
        }

        function cerrarModalFeriados() {
            document.getElementById('modalFeriados').classList.add('hidden');
        }

        function guardarFeriados() {
            const checks = document.querySelectorAll('.feriado-check:checked');
            HORARIO_LABORAL.feriadosTrabajados = Array.from(checks).map(c => c.value);
            try {
                localStorage.setItem('dimexa_feriados_trab', JSON.stringify(HORARIO_LABORAL.feriadosTrabajados));
            } catch (e) {}
            actualizarBadgeFeriados();
            cerrarModalFeriados();
            procesarDashboard();
            console.log('✅ Feriados trabajados:', HORARIO_LABORAL.feriadosTrabajados);
        }

        function actualizarBadgeFeriados() {
            const badge = document.getElementById('badge-feriados-trab');
            if (!badge) return;
            const n = (HORARIO_LABORAL.feriadosTrabajados || []).length;
            badge.innerText = n;
            if (n > 0) {
                badge.style.background = '#ea580c';
                badge.style.color = 'white';
            } else {
                badge.style.background = '#fed7aa';
                badge.style.color = '#9a3412';
            }
        }

        // ============ SEGUIMIENTO ============
        function renderSeguimiento() {
            const tb = document.getElementById('tb-seguimiento'); tb.innerHTML = '';
            const verTodos = document.getElementById('chkVerTodos').checked;
            let datos = verTodos ? seguimientoData : seguimientoData.filter(r => r['SITUACION'] !== 'Entregado' && r['SITUACION'] !== 'Anulado');
            const fI = document.getElementById('fSeguimientoInicio').value;
            const fF = document.getElementById('fSeguimientoFin').value;
            const fE = document.getElementById('fSeguimientoEstado').value;
            const fB = document.getElementById('fSeguimientoBuscar').value.toLowerCase();
            const ltMap = {};
            leadTimeData.forEach(lt => { const p = lt.provincia.toUpperCase().trim(); if (p) ltMap[p] = lt.lead_time; });
            filteredSeguimiento = datos.filter(row => {
                const f = row['FECHA DESPACHO'] || '';
                const fs = f instanceof Date ? f.toISOString().split('T')[0] : f;
                if (fI && fs < fI) return false;
                if (fF && fs > fF) return false;
                if (fE !== 'TODOS' && row['SITUACION'] !== fE) return false;
                if (fB) {
                    const fact = String(row['NUMERO FACT.'] || '').toLowerCase();
                    const cli = String(row['CLIENTE'] || '').toLowerCase();
                    const reg = String(row['REGSALIDA'] || '').toLowerCase();
                    if (!fact.includes(fB) && !cli.includes(fB) && !reg.includes(fB)) return false;
                }
                return true;
            });
            if (filteredSeguimiento.length === 0) {
                tb.innerHTML = '<tr><td colspan="14" class="text-center py-4 text-slate-400">No hay registros</td></tr>';
                document.getElementById('contador-registros').innerText = '0 registros'; return;
            }
            filteredSeguimiento.forEach((row) => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100";
                const estCl = obtenerEstadoClase(row['SITUACION']);
                const prov = (row['UBIG PROVINCIA'] || '').trim().toUpperCase();
                const ltEst = ltMap[prov] || null;
                let cumpl = '-', dif = '-', ltEstStr = '-';
                if (ltEst) ltEstStr = ltEst + ' h';
                if (ltEst && row['FECHA ENTREGA']) {
                    const dH = calcularLeadTimeHoras(row['FECHA DESPACHO'], row['FECHA ENTREGA']);
                    if (dH !== null) { if (dH <= ltEst) cumpl = '✅ A tiempo'; else { cumpl = '⚠️ Retrasado'; dif = fmtDec(dH - ltEst, 1) + ' h'; } }
                }
                let fotoHTML = '';
                if (row['URL_ENTREGA']) {
                    if (row['URL_ENTREGA'].startsWith('data:image')) fotoHTML = `<img src="${row['URL_ENTREGA']}" class="foto-entrega" onclick="window.open('${row['URL_ENTREGA']}','_blank')" alt="Foto">`;
                    else fotoHTML = `<img src="${row['URL_ENTREGA']}" class="foto-entrega" onclick="window.open('${row['URL_ENTREGA']}','_blank')" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-block'"><span class="foto-link" style="display:none;" onclick="window.open('${row['URL_ENTREGA']}','_blank')">🔗 Ver</span>`;
                } else fotoHTML = `<button onclick="abrirModalFoto('${row['REGSALIDA']}')" class="text-blue-600 hover:text-blue-800 text-xs">📷 Subir</button>`;
                let fDesp = '';
                if (row['FECHA DESPACHO'] instanceof Date) fDesp = formatearSoloFecha(row['FECHA DESPACHO']);
                else if (typeof row['FECHA DESPACHO'] === 'string') { const d = normalizarFecha(row['FECHA DESPACHO']); fDesp = d ? formatearSoloFecha(d) : row['FECHA DESPACHO']; }
                const cumplCl = cumpl === '✅ A tiempo' ? 'cumplimiento-tiempo' : (cumpl === '⚠️ Retrasado' ? 'cumplimiento-retrasado' : '');
                tr.innerHTML = `
                    <td class="p-2 border font-mono text-xs">${row['REGSALIDA'] || ''}</td>
                    <td class="p-2 border font-mono text-xs">${row['NUMERO FACT.'] || ''}</td>
                    <td class="p-2 border max-w-[120px] truncate" title="${row['CLIENTE'] || ''}">${row['CLIENTE'] || ''}</td>
                    <td class="p-2 border">${row['ZONA'] || ''}</td>
                    <td class="p-2 border">${prov}</td>
                    <td class="p-2 border text-xs">${fDesp}</td>
                    <td class="p-2 border text-center">${row['BULTOS'] || 0}</td>
                    <td class="p-2 border"><span class="estado-badge ${estCl}">${row['SITUACION'] || 'Pendiente'}</span></td>
                    <td class="p-2 border text-xs">${formatearFechaHora(row['FECHA CAMBIO'])}</td>
                    <td class="p-2 border">${fotoHTML}</td>
                    <td class="p-2 border text-xs font-semibold">${ltEstStr}</td>
                    <td class="p-2 border text-xs font-semibold ${cumplCl}">${cumpl}</td>
                    <td class="p-2 border text-xs font-semibold">${dif}</td>
                    <td class="p-2 border">${row['SITUACION'] === 'Entregado' ? `<button onclick="deshacerEntrega('${row['REGSALIDA']}')" class="text-red-600 hover:text-red-800 text-xs">↩️ Deshacer</button>` : `<select onchange="cambiarEstadoSeguimiento('${row['REGSALIDA']}', this.value)" class="text-xs border rounded px-1 py-0.5"><option value="Despachado" ${row['SITUACION']==='Despachado'?'selected':''}>Despachado</option><option value="En Reparto" ${row['SITUACION']==='En Reparto'?'selected':''}>En Reparto</option><option value="Entregado" ${row['SITUACION']==='Entregado'?'selected':''}>Entregado</option></select>`}</td>
                `;
                tb.appendChild(tr);
            });
            document.getElementById('contador-registros').innerText = `${filteredSeguimiento.length} registros mostrados`;
        }

        function renderMetricasSeguimiento() {
            const total = seguimientoData.length;
            const desp = seguimientoData.filter(r => r['SITUACION'] === 'Despachado').length;
            const rep = seguimientoData.filter(r => r['SITUACION'] === 'En Reparto').length;
            const ent = seguimientoData.filter(r => r['SITUACION'] === 'Entregado').length;
            document.getElementById('total-registros').innerText = fmtNum(total);
            document.getElementById('total-despachados').innerText = fmtNum(desp);
            document.getElementById('total-reparto').innerText = fmtNum(rep);
            document.getElementById('total-entregados').innerText = fmtNum(ent);
            let totLT = 0, cntLT = 0;
            seguimientoData.forEach(r => { const lt = calcularLeadTime(r['FECHA DESPACHO'], r['FECHA ENTREGA']); if (lt) { const h = parseInt(lt.split('h')[0]); if (!isNaN(h)) { totLT += h; cntLT++; } } });
            document.getElementById('lead-time-prom').innerText = `${fmtNum(cntLT > 0 ? Math.round(totLT / cntLT) : 0)}h`;
        }

        function cambiarEstadoSeguimiento(regsalida, nuevoEstado) {
            const item = seguimientoData.find(r => r['REGSALIDA'] === regsalida); if (!item) return;
            if (nuevoEstado === 'Entregado' && item['SITUACION'] !== 'Entregado') {
                item['FECHA ENTREGA'] = new Date().toISOString();
                item['USUARIO ENTREGA'] = 'USUARIO_' + Math.random().toString(36).substr(2, 5);
            }
            item['SITUACION'] = nuevoEstado;
            item['FECHA CAMBIO'] = new Date().toISOString();
            renderSeguimiento(); renderMetricasSeguimiento(); renderMapaSeguimiento(); actualizarDashboardEntregas();
        }

        function deshacerEntrega(regsalida) {
            document.getElementById('regsalidaPassword').value = regsalida;
            document.getElementById('inputPassword').value = '';
            document.getElementById('modalPassword').classList.remove('hidden');
        }

        function verificarPassword() {
            const p = document.getElementById('inputPassword').value;
            const rs = document.getElementById('regsalidaPassword').value;
            if (p !== CONTRASENA_ADMIN) { alert('Contraseña incorrecta.'); return; }
            const item = seguimientoData.find(r => r['REGSALIDA'] === rs);
            if (item) {
                item['SITUACION'] = 'Despachado'; item['FECHA CAMBIO'] = new Date().toISOString();
                item['FECHA ENTREGA'] = ''; item['USUARIO ENTREGA'] = '';
                renderSeguimiento(); renderMetricasSeguimiento(); renderMapaSeguimiento(); actualizarDashboardEntregas();
                alert('Entrega deshecha.');
            }
            cerrarModalPassword();
        }

        function cerrarModalPassword() { document.getElementById('modalPassword').classList.add('hidden'); }

        function abrirModalFoto(regsalida) {
            document.getElementById('regsalidaFoto').value = regsalida;
            document.getElementById('inputURLFoto').value = '';
            document.getElementById('inputFotoEntrega').value = '';
            document.getElementById('modalFoto').classList.remove('hidden');
        }
        function cerrarModalFoto() { document.getElementById('modalFoto').classList.add('hidden'); }

        function guardarFotoEntrega() {
            const rs = document.getElementById('regsalidaFoto').value;
            const urlI = document.getElementById('inputURLFoto').value.trim();
            const fileI = document.getElementById('inputFotoEntrega');
            if (!rs) { alert('Error: sin registro'); return; }
            const item = seguimientoData.find(r => r['REGSALIDA'] === rs);
            if (!item) { alert('Error: no encontrado'); return; }
            if (urlI) {
                try { new URL(urlI); item['URL_ENTREGA'] = urlI; renderSeguimiento(); cerrarModalFoto(); alert('✅ URL guardada'); }
                catch (e) { alert('❌ URL inválida'); }
                return;
            }
            if (!fileI.files || fileI.files.length === 0) { alert('Debes pegar URL o seleccionar archivo'); return; }
            const reader = new FileReader();
            reader.onload = function(e) { item['URL_ENTREGA'] = e.target.result; renderSeguimiento(); cerrarModalFoto(); alert('✅ Foto guardada'); };
            reader.readAsDataURL(fileI.files[0]);
        }

        function aplicarFiltrosSeguimiento() { renderSeguimiento(); }
        function filtrarPorEstado(estado) { document.getElementById('fSeguimientoEstado').value = estado; renderSeguimiento(); }
        function limpiarFiltrosSeguimiento() {
            document.getElementById('fSeguimientoInicio').value = '';
            document.getElementById('fSeguimientoFin').value = '';
            document.getElementById('fSeguimientoEstado').value = 'TODOS';
            document.getElementById('fSeguimientoBuscar').value = '';
            document.getElementById('chkVerTodos').checked = false;
            renderSeguimiento();
        }

        // ============ DASHBOARD ENTREGAS ============
        function setFiltroEntregas(tipo) {
            const hoy = new Date(), ini = new Date();
            if (tipo === 'semana') ini.setDate(hoy.getDate() - 7);
            else if (tipo === 'mes') ini.setDate(1);
            document.getElementById('fEntregasInicio').value = formatearFechaInput(ini);
            document.getElementById('fEntregasFin').value = formatearFechaInput(hoy);
            actualizarDashboardEntregas();
        }
        function limpiarFiltrosEntregas() {
            document.getElementById('fEntregasInicio').value = '';
            document.getElementById('fEntregasFin').value = '';
            actualizarDashboardEntregas();
        }

        function actualizarDashboardEntregas() {
            if (seguimientoData.length === 0) {
                ['kpi-despachados','kpi-reparto','kpi-entregados','kpi-pendientes'].forEach(id => document.getElementById(id).innerText = '0');
                document.getElementById('kpi-cumplimiento').innerText = '0%';
                document.getElementById('kpi-leadtime').innerText = '0h';
                return;
            }
            const fI = document.getElementById('fEntregasInicio').value;
            const fF = document.getElementById('fEntregasFin').value;
            function enRango(fv) {
                if (!fv) return false;
                const d = new Date(fv); if (isNaN(d.getTime())) return false;
                const ds = obtenerFechaLocal(d);
                if (fI && ds < fI) return false;
                if (fF && ds > fF) return false;
                return true;
            }
            let desp = 0, rep = 0, ent = 0, pend = 0, totLT = 0, cntLT = 0;
            seguimientoData.forEach(row => {
                const est = row['SITUACION'] || '';
                const fd = row['FECHA DESPACHO'], fe = row['FECHA ENTREGA'];
                if (est === 'Despachado' && enRango(fd)) { desp++; pend++; }
                else if (est === 'En Reparto' && enRango(fd)) { rep++; pend++; }
                else if (est === 'Entregado' && enRango(fe)) {
                    ent++;
                    if (enRango(fd) && enRango(fe)) { const lt = calcularLeadTimeHoras(fd, fe); if (lt !== null && lt >= 0) { totLT += lt; cntLT++; } }
                }
            });
            const totDR = desp + rep;
            const cumpl = totDR > 0 ? Math.round((ent / totDR) * 100) : 0;
            const ltP = cntLT > 0 ? (totLT / cntLT) : 0;
            document.getElementById('kpi-despachados').innerText = fmtNum(desp);
            document.getElementById('kpi-reparto').innerText = fmtNum(rep);
            document.getElementById('kpi-entregados').innerText = fmtNum(ent);
            document.getElementById('kpi-pendientes').innerText = fmtNum(pend);
            document.getElementById('kpi-cumplimiento').innerText = fmtPct(cumpl, 0);
            document.getElementById('kpi-leadtime').innerText = fmtDec(ltP, 1) + 'h';
            const datos = seguimientoData.filter(row => {
                const f = row['FECHA DESPACHO'] || row['FECHA ENTREGA'] || '';
                const d = new Date(f); if (isNaN(d.getTime())) return false;
                const ds = obtenerFechaLocal(d);
                if (fI && ds < fI) return false;
                if (fF && ds > fF) return false;
                return true;
            });
            renderGraficoEntregas(datos);
            renderGraficoEstados(datos);
            renderTablaEntregasDepartamentos(datos);
            renderMapaEntregas(datos);
        }

        function renderGraficoEntregas(datos) {
            const ctx = document.getElementById('chartEntregas').getContext('2d');
            if (chartEntregasInst) chartEntregasInst.destroy();
            const map = {};
            datos.forEach(row => {
                const fD = row['FECHA DESPACHO'] instanceof Date ? obtenerFechaLocal(row['FECHA DESPACHO']) : null;
                const fE = row['FECHA ENTREGA'] instanceof Date ? obtenerFechaLocal(row['FECHA ENTREGA']) : null;
                if (fD) { if (!map[fD]) map[fD] = { desp: 0, ent: 0 }; map[fD].desp++; }
                if (fE && row['SITUACION'] === 'Entregado') { if (!map[fE]) map[fE] = { desp: 0, ent: 0 }; map[fE].ent++; }
            });
            const labels = Object.keys(map).sort();
            chartEntregasInst = new Chart(ctx, {
                type: 'line',
                data: { labels, datasets: [
                    { label: 'Despachados', data: labels.map(d => map[d].desp), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', fill: true, tension: 0.2 },
                    { label: 'Entregados', data: labels.map(d => map[d].ent), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.1)', fill: true, tension: 0.2 }
                ]},
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { boxWidth: 10, font: { size: 10 } } }, datalabels: { display: true, color: '#334155', font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'end', align: 'top', offset: 2 } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true } } }
            });
        }

        function renderGraficoEstados(datos) {
            const ctx = document.getElementById('chartEstados').getContext('2d');
            if (chartEstadosInst) chartEstadosInst.destroy();
            const d = datos.filter(r => r['SITUACION'] === 'Despachado').length;
            const r = datos.filter(r => r['SITUACION'] === 'En Reparto').length;
            const e = datos.filter(r => r['SITUACION'] === 'Entregado').length;
            chartEstadosInst = new Chart(ctx, {
                type: 'doughnut',
                data: { labels: ['Despachados', 'En Reparto', 'Entregados'], datasets: [{ data: [d, r, e], backgroundColor: ['#3b82f6', '#f59e0b', '#10b981'] }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }, datalabels: { display: true, color: '#fff', font: { size: 10, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '' } } }
            });
        }

        function renderTablaEntregasDepartamentos(datos) {
            const tb = document.getElementById('tb-entregas-departamentos'); tb.innerHTML = '';
            const m = {};
            datos.forEach(row => {
                const dep = row['UBIG DEPARTAMENTO'] || 'DESCONOCIDO';
                if (!m[dep]) m[dep] = { desp: 0, ent: 0, pend: 0, sumLT: 0, cntLT: 0 };
                if (row['SITUACION'] === 'Entregado') { m[dep].ent++; const lt = calcularLeadTimeHoras(row['FECHA DESPACHO'], row['FECHA ENTREGA']); if (lt !== null) { m[dep].sumLT += lt; m[dep].cntLT++; } }
                else if (row['SITUACION'] === 'Despachado' || row['SITUACION'] === 'En Reparto') { m[dep].desp++; m[dep].pend++; }
            });
            const list = Object.keys(m).map(d => ({
                dep: d, desp: m[d].desp, ent: m[d].ent, pend: m[d].pend,
                cumpl: (m[d].desp + m[d].ent) > 0 ? Math.round((m[d].ent / (m[d].desp + m[d].ent)) * 100) : 0,
                lt: m[d].cntLT > 0 ? (m[d].sumLT / m[d].cntLT) : 0
            })).sort((a, b) => b.ent - a.ent);
            list.forEach(it => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100";
                tr.innerHTML = `<td class="p-2 border">${it.dep}</td><td class="p-2 border text-center">${fmtNum(it.desp)}</td><td class="p-2 border text-center font-semibold text-emerald-600">${fmtNum(it.ent)}</td><td class="p-2 border text-center text-amber-600">${fmtNum(it.pend)}</td><td class="p-2 border text-center">${fmtPct(it.cumpl, 0)}</td><td class="p-2 border text-center">${fmtDec(it.lt, 1)}h</td>`;
                tb.appendChild(tr);
            });
        }

        // ============ EXPORTAR ============
        function exportarSeguimientoExcel() {
            if (!seguimientoData || seguimientoData.length === 0) { alert('Sin datos'); return; }
            try {
                const ltMap = {};
                leadTimeData.forEach(lt => { const p = lt.provincia.toUpperCase().trim(); if (p) ltMap[p] = lt.lead_time; });
                const datos = seguimientoData.map(row => {
                    const nr = { ...row };
                    ['FECHA DESPACHO','FECHA ENTREGA','FECHA CAMBIO'].forEach(k => {
                        if (nr[k] instanceof Date) nr[k] = formatearFechaHora(nr[k]);
                        else if (typeof nr[k] === 'string') { const d = normalizarFecha(nr[k]); if (d) nr[k] = formatearFechaHora(d); }
                    });
                    if (nr['URL_ENTREGA'] && typeof nr['URL_ENTREGA'] === 'string' && nr['URL_ENTREGA'].length > 1000) nr['URL_ENTREGA'] = nr['URL_ENTREGA'].substring(0, 1000) + '...';
                    const prov = (row['UBIG PROVINCIA'] || '').trim().toUpperCase();
                    const ltE = ltMap[prov] || null;
                    let ltStr = '-', cumpl = '-', dif = '-';
                    if (ltE) {
                        ltStr = ltE + ' h';
                        if (row['FECHA ENTREGA']) { const dH = calcularLeadTimeHoras(row['FECHA DESPACHO'], row['FECHA ENTREGA']); if (dH !== null) { if (dH <= ltE) cumpl = 'A tiempo'; else { cumpl = 'Retrasado'; dif = fmtDec(dH - ltE, 1) + ' h'; } } }
                    }
                    nr['LEAD TIME EST.'] = ltStr; nr['CUMPLIMIENTO'] = cumpl; nr['DIFERENCIA'] = dif;
                    return nr;
                });
                const ws = XLSX.utils.json_to_sheet(datos); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Seguimiento");
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = 'SEGUIMIENTO.xlsx';
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Descargado');
            } catch (e) { alert('❌ ' + e.message); }
        }

        function exportarExcelModificado() {
            const datos = filtrarPedidosValidos(rawPedidosData);
            if (!datos || datos.length === 0) return;
            try {
                const ws = XLSX.utils.json_to_sheet(datos); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Pedidos");
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = 'Pedidos.xlsx';
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Descargado');
            } catch (e) { alert('❌ ' + e.message); }
        }

        function exportarDepartamentosExcel() {
            const tb = document.getElementById('tb-entregas-departamentos');
            const rows = tb.querySelectorAll('tr');
            if (rows.length === 0) { alert('Sin datos'); return; }
            const data = [];
            rows.forEach(tr => {
                const c = tr.querySelectorAll('td');
                if (c.length) data.push({ 'Departamento': c[0].innerText, 'Despachados': c[1].innerText, 'Entregados': c[2].innerText, 'Pendientes': c[3].innerText, '% Cumplimiento': c[4].innerText, 'Lead Time Prom (h)': c[5].innerText });
            });
            try {
                const ws = XLSX.utils.json_to_sheet(data); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Entregas");
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = 'Entregas_Departamento.xlsx';
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Descargado');
            } catch (e) { alert('❌ ' + e.message); }
        }

        // ============ TABLA GRID ============
        function renderTablaGrid() {
            const thead = document.getElementById('thead-grid'), tbody = document.getElementById('tbody-grid');
            if (!rawPedidosData || rawPedidosData.length === 0) { tbody.innerHTML = '<tr><td class="p-4 text-center text-slate-400">Sin datos.</td></tr>'; return; }
            let hh = '<tr><th class="p-2 border-r bg-slate-200 text-center sticky left-0 z-20">#</th>';
            columnasExcel.forEach(c => hh += `<th class="p-2 border-r text-slate-700 font-bold min-w-[120px]">${c}</th>`);
            hh += '</tr>';
            thead.innerHTML = hh;
            renderFilasGrid(rawPedidosData);
        }
        function renderFilasGrid(datos) {
            const tbody = document.getElementById('tbody-grid'); tbody.innerHTML = '';
            datos.forEach((row, rIdx) => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100";
                let rh = `<td class="p-2 border-r font-bold text-slate-400 text-center bg-slate-50 sticky left-0 z-10">${rIdx + 1}</td>`;
                columnasExcel.forEach(col => {
                    let v = row[col];
                    if (col.includes('FECHA') && v instanceof Date) v = formatearSoloFecha(v);
                    else if (col.includes('HORA') && v instanceof Date) v = formatearHoraCorta(v);
                    else if (v instanceof Date) v = formatearFechaHora(v);
                    v = (v === null || v === undefined) ? '' : String(v);
                    rh += `<td class="p-2 border-r text-slate-700 max-w-[250px] truncate cursor-pointer hover:bg-amber-50" ondblclick="editarCelda(this, ${rIdx}, '${col.replace(/'/g, "\\'")}')" title="${v.replace(/"/g, '&quot;')}">${v}</td>`;
                });
                tr.innerHTML = rh; tbody.appendChild(tr);
            });
        }
        function editarCelda(td, ri, cn) {
            const va = rawPedidosData[ri][cn] || '';
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.value = va instanceof Date ? va.toISOString().split('T')[0] : va;
            inp.className = "w-full p-1 border-2 border-blue-500 rounded text-xs bg-white";
            td.innerHTML = ''; td.appendChild(inp); inp.focus();
            function guardar() { const nv = inp.value.trim(); rawPedidosData[ri][cn] = nv; td.innerText = nv; td.title = nv; procesarDashboard(); }
            inp.addEventListener('blur', guardar);
            inp.addEventListener('keydown', e => { if (e.key === 'Enter') guardar(); });
        }
        function filtrarTablaGrid() {
            const q = document.getElementById('inputBuscarGrid').value.toLowerCase();
            if (!q) { renderFilasGrid(rawPedidosData); return; }
            renderFilasGrid(rawPedidosData.filter(r => columnasExcel.some(c => String(r[c] || '').toLowerCase().includes(q))));
        }
        const filtrarTablaGridDebounced = debounce(filtrarTablaGrid, 250);

        // ============ MODALES GENÉRICOS ============
        function mostrarModalConDatos(titulo, subtitulo, filtrados, opciones = {}) {
            document.getElementById('modalTitulo').innerText = titulo;
            document.getElementById('modalSubtitulo').innerText = subtitulo;
            document.getElementById('inputBuscarModal').value = '';
            document.getElementById('inputBuscarModal').disabled = false;
            document.getElementById('inputBuscarModal').style.display = 'block';
            document.getElementById('modalResumenSelect').style.display = 'block';
            modalDatosOriginales = filtrados;
            modalModoResumen = 'fecha';
            document.getElementById('modalResumenSelect').value = 'fecha';
            modalColHoraContexto = opciones.colHoraContexto || null;
            modalColFechaContexto = opciones.colFechaContexto || null;
            modalColumnaExtra = opciones.columnaExtra || null;
            if (columnasExcel.length === 0 && filtrados.length > 0) columnasExcel = Object.keys(filtrados[0]);
            const badge = document.getElementById('modalInfoBadge');
            if (badge) { badge.classList.add('hidden'); badge.style.display = 'none'; }
            actualizarModalSegunResumen();
            document.getElementById('modalDetalle').classList.remove('hidden');
        }
        function cambiarModoResumenModal() { modalModoResumen = document.getElementById('modalResumenSelect').value; actualizarModalSegunResumen(); }

        function actualizarModalSegunResumen() {
            const datos = modalDatosOriginales;
            const thead = document.getElementById('modal-thead'), tbody = document.getElementById('modal-tbody');
            if (modalModoResumen === 'detalle') {
                let hh = '<tr><th class="p-2 border-r bg-slate-200 text-center">#</th>';
                if (modalColumnaExtra) hh += `<th class="p-2 border-r text-slate-700 font-bold min-w-[80px]">${modalColumnaExtra.nombre}</th>`;
                columnasExcel.forEach(c => hh += `<th class="p-2 border-r text-slate-700 font-bold min-w-[120px]">${c}</th>`);
                hh += '</tr>';
                thead.innerHTML = hh;
                tbody.innerHTML = '';
                datos.forEach((row, rIdx) => {
                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-50 border-b border-slate-100";
                    let rh = `<td class="p-2 border-r font-bold text-slate-400 text-center bg-slate-50">${rIdx + 1}</td>`;
                    if (modalColumnaExtra) rh += `<td class="p-2 border-r text-slate-700 font-semibold text-center">${modalColumnaExtra.valor}</td>`;
                    columnasExcel.forEach(col => {
                        let v = row[col];
                        if (col.includes('FECHA') && v instanceof Date) v = formatearSoloFecha(v);
                        else if (col.includes('HORA') && v instanceof Date) v = formatearHoraCorta(v);
                        else if (v instanceof Date) v = formatearFechaHora(v);
                        v = (v === null || v === undefined) ? '' : String(v);
                        rh += `<td class="p-2 border-r text-slate-700 max-w-[250px] truncate" title="${v.replace(/"/g, '&quot;')}">${v}</td>`;
                    });
                    tr.innerHTML = rh;
                    tr.addEventListener('click', function() { document.querySelectorAll('#modal-tbody tr').forEach(r => r.classList.remove('fila-seleccionada')); this.classList.add('fila-seleccionada'); });
                    tbody.appendChild(tr);
                });
                document.getElementById('modalContadorRegistros').innerText = `${fmtNum(datos.length)} registros encontrados`;
            } else if (modalModoResumen === 'fecha') {
                let cF = modalColFechaContexto;
                if (!cF) { for (let c of columnasExcel) if (c.toUpperCase().includes('FECHA')) { cF = c; break; } }
                let res = {}, totC = 0, totS = 0;
                datos.forEach(row => {
                    let fE = null, fV = false;
                    if (cF) {
                        const v = row[cF];
                        if (v !== undefined && v !== '' && v !== null) {
                            let d = null;
                            if (v instanceof Date) d = v;
                            else if (typeof v === 'number') d = new Date((v - 25569) * 86400 * 1000);
                            else if (typeof v === 'string') { d = new Date(v); if (isNaN(d.getTime())) { const p = v.split(/[\/\-]/); if (p.length === 3) { const dd = parseInt(p[0]), mm = parseInt(p[1]) - 1, yy = parseInt(p[2]); if (!isNaN(dd) && !isNaN(mm) && !isNaN(yy)) d = new Date(yy, mm, dd); } } }
                            if (d && !isNaN(d.getTime())) { fE = obtenerFechaLocal(d); fV = true; }
                        }
                    }
                    if (fV && fE) { if (!res[fE]) res[fE] = 0; res[fE]++; totC++; } else totS++;
                });
                const fOrd = Object.keys(res).sort(compararFechas);
                thead.innerHTML = `<tr><th class="p-2 border-r bg-slate-200 text-center">#</th><th class="p-2 border-r text-slate-700 font-bold min-w-[150px]">Fecha (${cF || 'N/A'})</th><th class="p-2 border-r text-slate-700 font-bold text-center min-w-[120px]">Total Registros</th><th class="p-2 border-r text-slate-700 font-bold text-center min-w-[100px]">Acción</th></tr>`;
                tbody.innerHTML = '';
                if (fOrd.length === 0) tbody.innerHTML = `<tr><td colspan="4" class="text-center py-4 text-slate-400">Sin registros con fecha válida</td></tr>`;
                else fOrd.forEach((f, idx) => {
                    const tr = document.createElement('tr');
                    tr.className = "fila-resumen-fecha border-b border-slate-100";
                    tr.ondblclick = function() { abrirModalResumenHoraPorFecha(f, datos); };
                    tr.innerHTML = `<td class="p-2 border-r font-bold text-slate-400 text-center bg-slate-50">${idx+1}</td><td class="p-2 border-r text-slate-700 font-semibold">${f}</td><td class="p-2 border-r text-slate-700 text-center font-bold text-blue-600">${fmtNum(res[f])}</td><td class="p-2 border-r text-slate-700 text-center"><button onclick="abrirModalResumenHoraPorFecha('${f}', modalDatosOriginales)" class="bg-indigo-100 hover:bg-indigo-600 hover:text-white text-indigo-700 px-2 py-0.5 rounded text-[10px] font-semibold transition">Ver horas</button></td>`;
                    tbody.appendChild(tr);
                });
                document.getElementById('modalContadorRegistros').innerText = `${fmtNum(fOrd.length)} fechas agrupadas (${fmtNum(totC)} registros)`;
            } else {
                let cH = modalColHoraContexto;
                if (!cH) { for (let c of columnasExcel) if (c.toUpperCase().includes('HORA')) { cH = c; break; } }
                let res = {}, totC = 0, totS = 0;
                datos.forEach(row => {
                    let hE = null, minE = 0, v = false;
                    if (cH) { const p = parsearHora(row[cH]); if (p !== null) { hE = p.horas; minE = p.minutos; v = true; } }
                    if (v) { const hStr = String(hE).padStart(2,'0') + ':' + String(minE).padStart(2,'0'); if (!res[hStr]) res[hStr] = 0; res[hStr]++; totC++; } else totS++;
                });
                const hOrd = Object.keys(res).sort(compararHoras);
                thead.innerHTML = `<tr><th class="p-2 border-r bg-slate-200 text-center">#</th><th class="p-2 border-r text-slate-700 font-bold min-w-[120px]">Hora (HH:MM)</th><th class="p-2 border-r text-slate-700 font-bold text-center min-w-[120px]">Total Registros</th></tr>`;
                tbody.innerHTML = '';
                if (hOrd.length === 0) tbody.innerHTML = `<tr><td colspan="3" class="text-center py-4 text-slate-400">Sin registros con hora válida</td></tr>`;
                else hOrd.forEach((h, idx) => {
                    const tr = document.createElement('tr');
                    tr.className = "hover:bg-slate-50 border-b border-slate-100 fila-hora-clickeable";
                    tr.ondblclick = function() {
                        const filt = datos.filter(row => { const p = parsearHora(row[cH]); return p && (String(p.horas).padStart(2,'0') + ':' + String(p.minutos).padStart(2,'0')) === h; });
                        mostrarModalConDatos(`${document.getElementById('modalTitulo').innerText} - Hora: ${h}`, `Registros con hora exacta: ${h}`, filt, { columnaExtra: { nombre: 'Hora', valor: h } });
                    };
                    tr.innerHTML = `<td class="p-2 border-r font-bold text-slate-400 text-center bg-slate-50">${idx+1}</td><td class="p-2 border-r text-slate-700 font-semibold">${h}</td><td class="p-2 border-r text-slate-700 text-center font-bold text-blue-600">${fmtNum(res[h])}</td>`;
                    tbody.appendChild(tr);
                });
                document.getElementById('modalContadorRegistros').innerText = `${fmtNum(hOrd.length)} horas encontradas`;
            }
        }

        function abrirModalResumenHoraPorFecha(fechaStr, datosOrig) {
            const cF = modalColFechaContexto;
            const filt = datosOrig.filter(row => {
                let d = null;
                if (cF) { if (row[cF] instanceof Date) d = row[cF]; else d = new Date(row[cF]); }
                else { for (let c of columnasExcel) if (c.includes('FECHA')) { d = row[c] instanceof Date ? row[c] : new Date(row[c]); if (d && !isNaN(d.getTime())) break; } }
                return d && !isNaN(d.getTime()) && obtenerFechaLocal(d) === fechaStr;
            });
            if (filt.length === 0) { alert('Sin registros'); return; }
            let cH = modalColHoraContexto;
            if (!cH) { for (let c of columnasExcel) if (c.toUpperCase().includes('HORA')) { cH = c; break; } }
            let res = {};
            filt.forEach(row => { if (cH) { const p = parsearHora(row[cH]); if (p !== null) { const h = String(p.horas).padStart(2,'0') + ':' + String(p.minutos).padStart(2,'0'); if (!res[h]) res[h] = 0; res[h]++; } } });
            const thead = document.getElementById('modal-hora-fecha-thead'), tbody = document.getElementById('modal-hora-fecha-tbody');
            document.getElementById('modalHoraFechaTitulo').innerText = `Resumen - ${fechaStr}`;
            document.getElementById('modalHoraFechaSubtitulo').innerText = `Total: ${fmtNum(filt.length)}`;
            const hOrd = Object.keys(res).sort(compararHoras);
            thead.innerHTML = `<tr><th class="p-2 border-r bg-slate-200 text-center">#</th><th class="p-2 border-r text-slate-700 font-bold">Hora</th><th class="p-2 border-r text-slate-700 font-bold text-center">Total</th></tr>`;
            tbody.innerHTML = '';
            hOrd.forEach((h, idx) => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100";
                tr.innerHTML = `<td class="p-2 border-r font-bold text-slate-400 text-center bg-slate-50">${idx+1}</td><td class="p-2 border-r text-slate-700 font-semibold">${h}</td><td class="p-2 border-r text-slate-700 text-center font-bold text-blue-600">${fmtNum(res[h])}</td>`;
                tbody.appendChild(tr);
            });
            document.getElementById('modalHoraFechaContador').innerText = `${fmtNum(hOrd.length)} horas`;
            document.getElementById('modalResumenHoraFecha').classList.remove('hidden');
        }
        function cerrarModalHoraFecha() { document.getElementById('modalResumenHoraFecha').classList.add('hidden'); }

        function filtrarTablaModal() {
            if (modalModoResumen !== 'detalle') return;
            const q = document.getElementById('inputBuscarModal').value.toLowerCase();
            if (!q) { actualizarModalSegunResumen(); return; }
            modalDatosOriginales = modalDatosOriginales.filter(r => columnasExcel.some(c => String(r[c] || '').toLowerCase().includes(q)));
            actualizarModalSegunResumen();
        }

        function cerrarModalDetalle() {
            document.getElementById('modalDetalle').classList.add('hidden');
            document.getElementById('inputBuscarModal').style.display = 'block';
            document.getElementById('modalResumenSelect').style.display = 'block';
            modalColHoraContexto = null; modalColFechaContexto = null;
            window._digImpRegistrosConTipo = null; window._digImpTipoFiltro = null;
        }

        function abrirModalDetalleAnulados() {
            const fIni = document.getElementById('fInicio').value;
            const fFin = document.getElementById('fFin').value;
            let anuladosEnRango = 0;
            anuladosData.forEach(row => {
                const dF = normalizarFecha(row['FECHA DIGITACION']) || normalizarFecha(row['FECHA']);
                if (!dF) return;
                if (!dentroDeRangoFecha(dF, fIni, fFin)) return;
                anuladosEnRango++;
            });
            const datos = filtrarPedidosValidos(rawPedidosData);
            let validosEnRango = 0;
            datos.forEach(row => {
                const dF = normalizarFecha(row['FECHA DIGITACION']) || normalizarFecha(row['FECHA']);
                if (!dF) return;
                if (!dentroDeRangoFecha(dF, fIni, fFin)) return;
                validosEnRango++;
            });
            const totalEnRango = validosEnRango + anuladosEnRango;
            const tasaAnulacion = totalEnRango > 0 ? ((anuladosEnRango / totalEnRango) * 100) : 0;
            if (anuladosEnRango === 0) { alert('✅ No hay pedidos anulados en el rango seleccionado.'); return; }
            const rangoTxt = (fIni || fFin) ? `${fIni || 'inicio'} → ${fFin || 'hoy'}` : 'Todo el archivo';
            document.getElementById('modalTitulo').innerText = '🚫 Pedidos Anulados';
            document.getElementById('modalSubtitulo').innerText = `Rango: ${rangoTxt}`;
            document.getElementById('inputBuscarModal').style.display = 'none';
            document.getElementById('modalResumenSelect').style.display = 'none';
            const b = document.getElementById('modalInfoBadge');
            if (b) { b.classList.add('hidden'); b.style.display = 'none'; }
            document.getElementById('modal-thead').innerHTML = `<tr><th class="p-3 border-r text-slate-700 font-bold text-left">Métrica</th><th class="p-3 border-r text-slate-700 font-bold text-right">Valor</th></tr>`;
            document.getElementById('modal-tbody').innerHTML = `
                <tr class="border-b"><td class="p-3 border-r font-semibold text-slate-700">📅 Rango</td><td class="p-3 border-r text-right font-bold text-slate-800">${rangoTxt}</td></tr>
                <tr class="border-b bg-slate-50"><td class="p-3 border-r font-semibold text-slate-700">📦 Total en rango</td><td class="p-3 border-r text-right font-black text-slate-800">${fmtNum(totalEnRango)}</td></tr>
                <tr class="border-b bg-emerald-50"><td class="p-3 border-r font-semibold text-emerald-700">✅ Válidos</td><td class="p-3 border-r text-right font-black text-emerald-700">${fmtNum(validosEnRango)}</td></tr>
                <tr class="border-b bg-red-50"><td class="p-3 border-r font-semibold text-red-700">🚫 Anulados</td><td class="p-3 border-r text-right font-black text-red-700">${fmtNum(anuladosEnRango)}</td></tr>
                <tr class="border-b bg-red-100"><td class="p-3 border-r font-bold text-red-800">📊 Tasa</td><td class="p-3 border-r text-right font-black text-red-800 text-lg">${fmtPct(tasaAnulacion, 2)}</td></tr>
            `;
            document.getElementById('modalContadorRegistros').innerText = 'Anulados del rango seleccionado';
            document.getElementById('modalDetalle').classList.remove('hidden');
        }

        function abrirModalDetalleMetrica(tipo) {
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const patrones = {
                'digitado': { fecha: ['FECHA','DIGIT'], hora: ['HORA','DIGIT'], excluir: ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL'] },
                'impreso': { fecha: ['FECHA','IMPRES'], hora: ['HORA','IMPRES'], excluir: ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL'] },
                'recepcion': { fecha: ['FECHA','RECEP'], hora: ['HORA','RECEP'], excluir: ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH','ANUL'] },
                'preparado': { fecha: ['FECHA','PREPAR'], hora: ['HORA','PREPAR'], excluir: ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL'] },
                'embalado': { fecha: ['FECHA','EMBAL'], hora: ['HORA','EMBAL'], excluir: ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL'] },
                'despacho': { fecha: ['FECHA','DESPACH'], hora: ['HORA','DESPACH'], excluir: ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL','ANUL'] }
            };
            const p = patrones[tipo];
            const cF = buscarPrimeraColumna(p.fecha, p.excluir);
            const cH = buscarPrimeraColumna(p.hora, p.excluir);
            if (!cF) { alert('No se encontró columna FECHA'); return; }
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = [];
            datos.forEach(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return;
                const fV = row[cF]; if (!fV && fV !== 0) return;
                const fO = normalizarFecha(fV); if (!fO || isNaN(fO.getTime())) return;
                let h = 0, m = 0;
                if (cH) { const p2 = parsearHora(row[cH]); if (p2) { h = p2.horas; m = p2.minutos; } }
                const fC = new Date(fO); fC.setHours(h, m, 0, 0);
                if (dentroDeRangoFecha(fC, fI, fF)) filt.push(row);
            });
            let tit = `Detalle ${tipo.toUpperCase()}`;
            const titulos = { 'digitado': '📝 Detalle Digitado', 'impreso': '🖨️ Detalle Impreso', 'recepcion': '📦 Detalle Recepcionado', 'preparado': '📋 Detalle Preparado', 'embalado': '📦 Detalle Embalado', 'despacho': '🚚 Detalle Despachado' };
            if (titulos[tipo]) tit = titulos[tipo];
            document.getElementById('modalTitulo').innerText = tit;
            document.getElementById('modalSubtitulo').innerText = `Fecha: ${cF} | Hora: ${cH || 'N/A'}`;
            document.getElementById('inputBuscarModal').value = '';
            document.getElementById('inputBuscarModal').style.display = 'block';
            document.getElementById('modalResumenSelect').style.display = 'block';
            modalColFechaContexto = cF; modalColHoraContexto = cH;
            modalDatosOriginales = filt; modalModoResumen = 'fecha';
            document.getElementById('modalResumenSelect').value = 'fecha'; modalColumnaExtra = null;
            const b = document.getElementById('modalInfoBadge'); if (b) { b.classList.add('hidden'); b.style.display = 'none'; }
            actualizarModalSegunResumen();
            document.getElementById('modalDetalle').classList.remove('hidden');
        }

        function abrirModalDetalleFechaTipo(fechaStr, tipo) {
            const cMap = {
                'desp': { fecha: buscarPrimeraColumna(['FECHA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL','ANUL']), hora: buscarPrimeraColumna(['HORA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL']) },
                'prep': { fecha: buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']), hora: buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']) },
                'emb': { fecha: buscarPrimeraColumna(['FECHA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL']), hora: buscarPrimeraColumna(['HORA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH']) }
            };
            const cF = cMap[tipo].fecha, cH = cMap[tipo].hora;
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                const d = parseFechaHora(row, cF, cH); if (!d) return false;
                return obtenerFechaLocal(d) === fechaStr;
            });
            mostrarModalConDatos(`Histórico - ${fechaStr} (${tipo.toUpperCase()})`, `Columna: ${cF}`, filt, { colFechaContexto: cF, colHoraContexto: cH });
        }

        function abrirModalDetalleUsuario(userId, tipo, nombre) {
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const esPrep = tipo === 'PREPARADO';
            const cU = esPrep ? buscarPrimeraColumna(['USUARIO','PREPAR'], ['EMBAL']) : buscarPrimeraColumna(['USUARIO','EMBAL'], []);
            const cF = esPrep ? buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']) : buscarPrimeraColumna(['FECHA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL']);
            const cH = esPrep ? buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']) : buscarPrimeraColumna(['HORA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH']);
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                const uId = String(row[cU] || '').trim().replace('.0','');
                if (uId !== userId) return false;
                const d = parseFechaHora(row, cF, cH);
                return dentroDeRangoFecha(d, fI, fF);
            });
            mostrarModalConDatos(`Colaborador: ${nombre} (${tipo})`, `ID: ${userId}`, filt, { colFechaContexto: cF, colHoraContexto: cH });
        }

        function abrirModalDetalleDepartamento(depName) {
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (dV.toUpperCase() !== depName.toUpperCase()) return false;
                return dentroDeRangoFecha(parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO'), fI, fF);
            });
            mostrarModalConDatos(`Departamento: ${depName}`, `Despachos`, filt);
        }

        function abrirModalDetalleFiltroSituacion(estado) {
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                const sv = getString(row, ['SITUACION']).toUpperCase();
                if (estado === 'DIGITADO') return sv.includes('DIGITADO');
                if (estado === 'IMPRESO') return sv.includes('IMPRESO');
                if (estado === 'RECEPCIONADO') return sv.includes('RECEPCIONADO');
                if (estado === 'PREPARADO') return sv.includes('PREPARADO');
                if (estado === 'EMBALADO') return sv.includes('EMBALADO');
                if (estado === 'REDESPACHO') return sv.includes('REDESPACHO') || sv.includes('REPROGRAMADO');
                if (estado === 'DEVOLUCION') return sv.includes('DEV');
                return true;
            });
            mostrarModalConDatos(`Situación: ${estado}`, `Total: ${fmtNum(filt.length)}`, filt);
        }

        // ============ AMPLIAR TABLA ============
        function abrirModalAmpliarTabla(tipo) {
            const modal = document.getElementById('modalAmpliarTabla');
            const thead = document.getElementById('modal-ampliar-thead'), tbody = document.getElementById('modal-ampliar-tbody');
            const titulo = document.getElementById('modalAmpliarTitulo'), cont = document.getElementById('modalAmpliarContador');
            tbody.innerHTML = ''; let hh = '', fh = '';
            if (tipo === 'picking') {
                titulo.innerText = 'Ranking Picking';
                hh = `<tr><th class="p-2 border-b">#</th><th class="p-2 border-b">Colaborador</th><th class="p-2 border-b text-center">Pedidos</th><th class="p-2 border-b text-center">SKUs</th><th class="p-2 border-b text-right">Cant.</th><th class="p-2 border-b text-right">L.Time</th></tr>`;
                const s = document.getElementById('sortPicking').value;
                let list = Object.values(lastPickingDataMap).map(i => ({ ...i, lt: i.countLeadTime > 0 ? i.sumLeadTime / i.countLeadTime : 0 }));
                if (s === 'leadTime') list.sort((a,b) => a.lt - b.lt); else list.sort((a,b) => b[s] - a[s]);
                list.forEach((it, idx) => { const fU = obtenerFotoUsuario(it.id, it.nombre); fh += `<tr class="hover:bg-slate-50 border-b"><td class="p-2 font-bold text-slate-400">${idx+1}</td><td class="p-2 font-medium flex items-center gap-2"><img src="${fU}" class="w-8 h-8 rounded-full object-cover"><span>${it.nombre}</span></td><td class="p-2 text-center font-semibold">${fmtNum(it.pedidos)}</td><td class="p-2 text-center">${fmtNum(it.sku)}</td><td class="p-2 text-right font-bold">${fmtNum(it.cantidad)}</td><td class="p-2 text-right text-indigo-600">${formatearHorasMinutos(it.lt)}</td></tr>`; });
                cont.innerText = `${fmtNum(list.length)} colaboradores`;
            } else if (tipo === 'packing') {
                titulo.innerText = 'Ranking Packing';
                hh = `<tr><th class="p-2 border-b">#</th><th class="p-2 border-b">Colaborador</th><th class="p-2 border-b text-center">Pedidos</th><th class="p-2 border-b text-center">SKUs</th><th class="p-2 border-b text-right">Cant.</th></tr>`;
                const s = document.getElementById('sortPacking').value;
                const list = Object.values(lastPackingDataMap).sort((a,b) => b[s] - a[s]);
                list.forEach((it, idx) => { const fU = obtenerFotoUsuario(it.id, it.nombre); fh += `<tr class="hover:bg-slate-50 border-b"><td class="p-2 font-bold text-slate-400">${idx+1}</td><td class="p-2 font-medium flex items-center gap-2"><img src="${fU}" class="w-8 h-8 rounded-full object-cover"><span>${it.nombre}</span></td><td class="p-2 text-center font-semibold">${fmtNum(it.pedidos)}</td><td class="p-2 text-center">${fmtNum(it.sku)}</td><td class="p-2 text-right font-bold">${fmtNum(it.cantidad)}</td></tr>`; });
                cont.innerText = `${fmtNum(list.length)} colaboradores`;
            } else if (tipo === 'departamentos') {
                titulo.innerText = 'Despacho por Departamento';
                hh = `<tr><th class="p-2 border-b">Departamento</th><th class="p-2 border-b text-center">Pedidos</th><th class="p-2 border-b text-right">Bultos</th></tr>`;
                const list = Object.keys(lastDepMapFiltrado).map(k => ({ dep: k, ...lastDepMapFiltrado[k] })).sort((a,b) => b.pedidos - a.pedidos);
                list.forEach(it => { fh += `<tr class="hover:bg-slate-50 border-b"><td class="p-2 font-medium">${it.dep}</td><td class="p-2 text-center font-bold">${fmtNum(it.pedidos)}</td><td class="p-2 text-right text-amber-700 font-bold">${fmtNum(it.bultos || 0)}</td></tr>`; });
                cont.innerText = `${fmtNum(list.length)} departamentos`;
            }
            thead.innerHTML = hh; tbody.innerHTML = fh; modal.classList.remove('hidden');
        }
        function cerrarModalAmpliarTabla() { document.getElementById('modalAmpliarTabla').classList.add('hidden'); }

        // ============ FELICITAR ============
        function abrirModalFelicitar() { document.getElementById('modalFelicitar').classList.remove('hidden'); actualizarModalFelicitar(); }
        function cerrarModalFelicitar() { document.getElementById('modalFelicitar').classList.add('hidden'); document.getElementById('tablaTodosFelicitar').classList.add('hidden'); }

        function actualizarModalFelicitar() {
            const tipo = document.getElementById('felicitarTipo').value;
            const met = document.getElementById('felicitarMetrica').value;
            const fI = document.getElementById('prodFechaInicio').value, fF = document.getElementById('prodFechaFin').value;
            const dep = document.getElementById('fDepartamento').value;
            const datos = obtenerDatosProductividadRango(tipo, fI, fF, dep);
            const total = datos.reduce((s, u) => s + u[met], 0);
            const proc = datos.map(u => ({ ...u, val: u[met], pct: total > 0 ? parseFloat(((u[met] / total) * 100).toFixed(1)) : 0 })).sort((a,b) => b.val - a.val);
            const podio = document.getElementById('podioContainer'); podio.innerHTML = '';
            if (proc.length === 0) { podio.innerHTML = '<p class="text-center text-slate-400 text-sm">Sin datos.</p>'; return; }
            const top3 = proc.slice(0, 3);
            const medallas = ['🥇','🥈','🥉'];
            top3.forEach((it, idx) => {
                const fU = obtenerFotoUsuario(it.id, it.nombre);
                const div = document.createElement('div');
                div.className = 'flex flex-col items-center p-3 rounded-xl bg-white shadow-md min-w-[100px]';
                div.innerHTML = `<div class="text-3xl mb-1">${medallas[idx]}</div><img src="${fU}" class="w-16 h-16 rounded-full object-cover border-4 border-slate-200 shadow-md"><p class="text-xs font-bold text-slate-700 mt-1 text-center">${it.nombre}</p><p class="text-[10px] text-slate-500">#${idx+1}</p><p class="text-sm font-black text-emerald-600">${fmtDec(it.pct, 1)}%</p>`;
                podio.appendChild(div);
            });
            const ctx = document.getElementById('chartFelicitar').getContext('2d');
            if (chartFelicitarInst) chartFelicitarInst.destroy();
            const labels = proc.map(i => formatearNombreVisual(i.nombre));
            const dataPct = proc.map(i => i.pct);
            const imgs = proc.map(i => { const im = new Image(); im.src = obtenerFotoUsuario(i.id, i.nombre); return im; });
            const fotoP = { id: 'fotoFeli', afterDraw(chart) {
                const { ctx, chartArea: { top, bottom, left, right } } = chart;
                const meta = chart.getDatasetMeta(0);
                meta.data.forEach((el, i) => {
                    const x = el.x, y = el.y;
                    if (x < left || x > right || y < top || y > bottom) return;
                    const im = imgs[i];
                    if (im && im.complete && im.naturalWidth > 0) {
                        const size = 36, cx = x, cy = y - 8;
                        ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.closePath(); ctx.clip();
                        ctx.drawImage(im, cx - size/2, cy - size/2, size, size); ctx.restore();
                        ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.strokeStyle = '#3b82f6'; ctx.lineWidth = 2; ctx.stroke();
                        ctx.save(); ctx.fillStyle = '#0f172a'; ctx.font = 'bold 8px Arial'; ctx.textAlign = 'center';
                        ctx.fillText(`${fmtDec(dataPct[i], 1)}%`, cx, cy + size/2 + 12); ctx.restore();
                    }
                });
            }};
            chartFelicitarInst = new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets: [{ label: '% Aporte', data: dataPct, backgroundColor: '#3b82f6', borderColor: '#2563eb', borderWidth: 1 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, datalabels: { display: true, color: '#1e293b', font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? `${fmtDec(v, 1)}%` : '', anchor: 'end', align: 'end', offset: 4 } }, scales: { x: { ticks: { autoSkip: false, rotation: 35, font: { size: 8 } }, grid: { display: false } }, y: { beginAtZero: true, max: 100 } } },
                plugins: [fotoP]
            });
            document.getElementById('tablaTodosFelicitar').classList.add('hidden');
        }

        function verTodosFelicitar() {
            const div = document.getElementById('tablaTodosFelicitar'), tb = document.getElementById('tablaTodosFelicitarBody');
            const tipo = document.getElementById('felicitarTipo').value;
            const met = document.getElementById('felicitarMetrica').value;
            const fI = document.getElementById('prodFechaInicio').value, fF = document.getElementById('prodFechaFin').value;
            const dep = document.getElementById('fDepartamento').value;
            const datos = obtenerDatosProductividadRango(tipo, fI, fF, dep);
            const total = datos.reduce((s, u) => s + u[met], 0);
            const proc = datos.map(u => ({ ...u, val: u[met], pct: total > 0 ? parseFloat(((u[met] / total) * 100).toFixed(1)) : 0 })).sort((a,b) => b.val - a.val);
            tb.innerHTML = '';
            if (proc.length === 0) tb.innerHTML = '<tr><td colspan="4" class="text-center py-2 text-slate-400">Sin datos</td></tr>';
            else proc.forEach((it, i) => {
                const tr = document.createElement('tr'); tr.className = 'border-b hover:bg-slate-50';
                tr.innerHTML = `<td class="p-1.5">${i+1}</td><td class="p-1.5 flex items-center gap-2"><img src="${obtenerFotoUsuario(it.id, it.nombre)}" class="w-6 h-6 rounded-full"><span>${it.nombre}</span></td><td class="p-1.5 text-right">${fmtNum(it.val)}</td><td class="p-1.5 text-right font-bold text-emerald-600">${fmtDec(it.pct, 1)}%</td>`;
                tb.appendChild(tr);
            });
            div.classList.toggle('hidden');
        }

        function abrirModalAmpliarProductividad() { document.getElementById('modalAmpliarProductividad').classList.remove('hidden'); renderProductividadAmpliada(); }
        function cerrarModalAmpliarProductividad() { document.getElementById('modalAmpliarProductividad').classList.add('hidden'); if (chartProductividadAmpliadaInst) { chartProductividadAmpliadaInst.destroy(); chartProductividadAmpliadaInst = null; } }

        function renderProductividadAmpliada() {
            const data = window._productividadData;
            const ctx = document.getElementById('chartProductividadAmpliada').getContext('2d');
            if (chartProductividadAmpliadaInst) chartProductividadAmpliadaInst.destroy();
            if (!data || data.processed.length === 0) {
                chartProductividadAmpliadaInst = new Chart(ctx, { type: 'line', data: { labels: ['Sin datos'], datasets: [{ data: [0] }] }, options: { plugins: { legend: { display: false }, datalabels: { display: false } } } });
                return;
            }
            const { processed, imagenes } = data;
            const fotoP = { id: 'fotoAmp', afterDraw(chart) {
                const { ctx, chartArea: { top, bottom, left, right } } = chart;
                const meta = chart.getDatasetMeta(0);
                meta.data.forEach((el, i) => {
                    const x = el.x, y = el.y;
                    if (x < left || x > right || y < top || y > bottom) return;
                    const im = imagenes[i];
                    if (im && im.complete && im.naturalWidth > 0) {
                        const size = 36, cx = x, cy = y - 10;
                        ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.closePath(); ctx.clip();
                        ctx.drawImage(im, cx - size/2, cy - size/2, size, size); ctx.restore();
                        ctx.beginPath(); ctx.arc(cx, cy, size/2, 0, Math.PI*2); ctx.strokeStyle = '#10b981'; ctx.lineWidth = 2; ctx.stroke();
                        ctx.save(); ctx.fillStyle = '#0f172a'; ctx.font = 'bold 10px Arial'; ctx.textAlign = 'center';
                        ctx.fillText(`${fmtDec(processed[i].pct, 1)}%`, cx, cy + size/2 + 14); ctx.restore();
                    }
                });
            }};
            chartProductividadAmpliadaInst = new Chart(ctx, {
                type: 'line',
                data: { labels: processed.map(i => formatearNombreVisual(i.nombre)), datasets: [{ label: '% Aporte', data: processed.map(i => i.pct), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.2)', fill: true, tension: 0.3, pointRadius: 0, pointHoverRadius: 0 }] },
                options: { responsive: true, maintainAspectRatio: false, layout: { padding: { top: 45, bottom: 25, left: 20, right: 40 } }, plugins: { legend: { display: false }, datalabels: { display: false } }, scales: { x: { ticks: { autoSkip: true, maxRotation: 40, minRotation: 25, font: { size: 10 } }, grid: { display: false } }, y: { beginAtZero: true, max: 100 } } },
                plugins: [fotoP]
            });
        }

        // ============ AVANCE POR HORAS ============
        function renderAvancePorHorasIndependiente() {
            const proceso = document.getElementById('selProcesoHoras').value;
            const modo = document.getElementById('selModoAvanceHoras').value;
            let tipo = 'line';
            if (modo === 'comparar') { const s = document.getElementById('selTipoGraficaCompararHoras'); tipo = s ? s.value : 'line'; }
            const depF = document.getElementById('fDepartamento').value;
            const colMap = {
                'recepcionado': { fecha: ['FECHA','RECEP'], hora: ['HORA','RECEP'] },
                'preparado': { fecha: ['FECHA','PREPAR'], hora: ['HORA','PREPAR'] },
                'embalado': { fecha: ['FECHA','EMBAL'], hora: ['HORA','EMBAL'] },
                'despacho': { fecha: ['FECHA','DESPACH'], hora: ['HORA','DESPACH'] }
            };
            const cFD = buscarPrimeraColumna(colMap[proceso].fecha, ['DIGIT','IMPRES','ANUL'].concat(['recepcionado','preparado','embalado','despacho'].filter(p => p !== proceso).map(p => p.substring(0,5).toUpperCase())));
            const cHD = buscarPrimeraColumna(colMap[proceso].hora, ['DIGIT','IMPRES'].concat(['recepcionado','preparado','embalado','despacho'].filter(p => p !== proceso).map(p => p.substring(0,5).toUpperCase())));
            const cF = cFD ? [cFD] : colMap[proceso].fecha;
            const cH = cHD ? [cHD] : colMap[proceso].hora;
            function getV(row, keys) { for (let k of keys) if (row[k] !== undefined && row[k] !== '' && row[k] !== null) return row[k]; return null; }
            const datos = filtrarPedidosValidos(rawPedidosData);
            const datosPorDiaHora = {}, fSet = new Set(), hSet = new Set();
            let fechasComp = [];
            if (modo === 'rango') {
                let fI = document.getElementById('fHorasInicio').value, fF = document.getElementById('fHorasFin').value;
                if (!fI || !fF) { const hoy = new Date(), hs = formatearFechaInput(hoy); if (!fI) { fI = hs; document.getElementById('fHorasInicio').value = hs; } if (!fF) { fF = hs; document.getElementById('fHorasFin').value = hs; } }
                datos.forEach(row => {
                    const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                    if (depF !== 'TODOS' && dV !== depF) return;
                    const fV = getV(row, cF); if (!fV) return;
                    const fO = normalizarFecha(fV); if (!fO) return;
                    const hV = getV(row, cH); if (!hV) return;
                    const p = parsearHora(hV); if (p === null) return;
                    const h = p.horas;
                    const fC = new Date(fO); fC.setHours(h, 0, 0, 0);
                    if (!dentroDeRangoFecha(fC, fI, fF)) return;
                    const fS = obtenerFechaLocal(fC), hS = String(h).padStart(2,'0') + ':00';
                    fSet.add(fS); hSet.add(hS);
                    if (!datosPorDiaHora[fS]) datosPorDiaHora[fS] = {};
                    if (!datosPorDiaHora[fS][hS]) datosPorDiaHora[fS][hS] = 0;
                    datosPorDiaHora[fS][hS]++;
                });
                fechasComp = Array.from(fSet).sort();
            } else {
                let f1 = document.getElementById('fHorasComparar1').value, f2 = document.getElementById('fHorasComparar2').value;
                if (!f1 || !f2) { const hoy = new Date(), ayer = new Date(); ayer.setDate(hoy.getDate()-1); if (!f1) { f1 = formatearFechaInput(ayer); document.getElementById('fHorasComparar1').value = f1; } if (!f2) { f2 = formatearFechaInput(hoy); document.getElementById('fHorasComparar2').value = f2; } }
                const fV = [f1, f2];
                datos.forEach(row => {
                    const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                    if (depF !== 'TODOS' && dV !== depF) return;
                    const fVR = getV(row, cF); if (!fVR) return;
                    const fO = normalizarFecha(fVR); if (!fO) return;
                    const fS = obtenerFechaLocal(fO);
                    if (!fV.includes(fS)) return;
                    const hV = getV(row, cH); if (!hV) return;
                    const p = parsearHora(hV); if (p === null) return;
                    const hS = String(p.horas).padStart(2,'0') + ':00';
                    fSet.add(fS); hSet.add(hS);
                    if (!datosPorDiaHora[fS]) datosPorDiaHora[fS] = {};
                    if (!datosPorDiaHora[fS][hS]) datosPorDiaHora[fS][hS] = 0;
                    datosPorDiaHora[fS][hS]++;
                });
                fechasComp = Array.from(fSet).sort();
            }
            const hOrd = Array.from(hSet).sort(compararHoras);
            const tb = document.getElementById('tb-avance-horas'); tb.innerHTML = '';
            if (fechasComp.length === 0 || hOrd.length === 0) tb.innerHTML = '<tr><td colspan="3" class="text-center py-2 text-slate-400">Sin registros</td></tr>';
            else if (modo === 'comparar' && fechasComp.length === 2) {
                const f1 = fechasComp[0], f2 = fechasComp[1];
                let t1 = 0, t2 = 0;
                hOrd.forEach(h => {
                    const c1 = datosPorDiaHora[f1]?.[h] || 0, c2 = datosPorDiaHora[f2]?.[h] || 0;
                    if (c1 === 0 && c2 === 0) return;
                    t1 += c1; t2 += c2;
                    const tr = document.createElement('tr'); tr.className = 'hover:bg-slate-50 border-b';
                    tr.innerHTML = `<td class="p-1 font-medium">${h}</td><td class="p-1 text-[10px]"><span class="text-blue-600">${f1}: ${fmtNum(c1)}</span> | <span class="text-red-600">${f2}: ${fmtNum(c2)}</span></td><td class="p-1 text-right font-bold">${(c2-c1>0?'+':'') + fmtNum(c2-c1)}</td>`;
                    tb.appendChild(tr);
                });
                const trT = document.createElement('tr'); trT.className = 'border-t-2 border-slate-300 font-bold bg-slate-50';
                trT.innerHTML = `<td class="p-1">📊 TOTAL</td><td class="p-1 text-[10px]">${f1}: ${fmtNum(t1)} | ${f2}: ${fmtNum(t2)}</td><td class="p-1 text-right">${(t2-t1>0?'+':'') + fmtNum(t2-t1)}</td>`;
                tb.appendChild(trT);
            } else {
                const tot = {}; let gt = 0;
                hOrd.forEach(h => { let t = 0; fechasComp.forEach(f => { t += datosPorDiaHora[f]?.[h] || 0; }); tot[h] = t; gt += t; });
                hOrd.forEach(h => {
                    const c = tot[h]; if (c === 0) return;
                    const tr = document.createElement('tr'); tr.className = 'hover:bg-slate-50 border-b';
                    tr.innerHTML = `<td class="p-1 font-medium">${h}</td><td class="p-1 text-[10px]">${fechasComp.length} días</td><td class="p-1 text-right font-bold">${fmtNum(c)}</td>`;
                    tb.appendChild(tr);
                });
                const trT = document.createElement('tr'); trT.className = 'border-t-2 border-slate-300 font-bold bg-slate-50';
                trT.innerHTML = `<td class="p-1">📊 TOTAL</td><td class="p-1"></td><td class="p-1 text-right">${fmtNum(gt)}</td>`;
                tb.appendChild(trT);
            }
            const ctx = document.getElementById('chartAvanceHoras').getContext('2d');
            if (chartAvanceHorasInst) chartAvanceHorasInst.destroy();
            const colors = { 'recepcionado': '#8b5cf6', 'preparado': '#f59e0b', 'embalado': '#10b981', 'despacho': '#ef4444' };
            const palette = ['#3b82f6','#ef4444','#f59e0b','#10b981','#8b5cf6','#ec4899','#06b6d4','#f97316'];
            let dts = [], chartType = 'line', isBox = false;
            if (tipo === 'bar') chartType = 'bar';
            else if (tipo === 'boxplot') { chartType = 'boxplot'; isBox = true; }
            if (isBox) {
                const bd = hOrd.map(h => {
                    const vals = [];
                    fechasComp.forEach(f => { const v = datosPorDiaHora[f]?.[h] || 0; if (v > 0) vals.push(v); });
                    if (vals.length === 0) return { min: 0, q1: 0, med: 0, q3: 0, max: 0 };
                    const s = vals.sort((a,b) => a-b), n = s.length;
                    return { min: s[0], q1: s[Math.floor(n*0.25)]||s[0], med: s[Math.floor(n*0.50)]||s[0], q3: s[Math.floor(n*0.75)]||s[n-1], max: s[n-1] };
                });
                const color = colors[proceso] || '#3b82f6';
                chartAvanceHorasInst = new Chart(ctx, {
                    type: 'bar',
                    data: { labels: hOrd, datasets: [
                        { label: 'Rango', data: bd.map(d => d.max), backgroundColor: color+'15', borderColor: color, borderWidth: 1, borderSkipped: false, barPercentage: 0.5 },
                        { label: 'Q1-Q3', data: bd.map(d => d.q3 - d.q1), backgroundColor: color+'50', borderColor: color, borderWidth: 1, barPercentage: 0.5 },
                        { label: 'Mediana', data: bd.map(d => d.med), borderColor: '#ff0000', backgroundColor: 'rgba(255,0,0,0.2)', borderWidth: 2, pointRadius: 4, type: 'line', fill: false, tension: 0, showLine: true },
                        { label: 'Mínimo', data: bd.map(d => d.min), borderColor: color, backgroundColor: color+'15', borderWidth: 1, pointRadius: 3, type: 'line', fill: false, tension: 0, showLine: true, borderDash: [3,3] }
                    ]},
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { boxWidth: 12, font: { size: 9 }, usePointStyle: true } }, datalabels: { display: true, color: '#1e293b', font: { size: 8 }, formatter: (v, c) => c.datasetIndex === 2 && v > 0 ? fmtNum(v) : '', anchor: 'center', align: 'center' } }, scales: { x: { grid: { display: false }, ticks: { font: { size: 8 } } }, y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } } } }
                });
            } else {
                fechasComp.forEach((f, i) => {
                    const color = palette[i % palette.length];
                    const data = hOrd.map(h => datosPorDiaHora[f]?.[h] || 0);
                    let hidden = fechasComp.length > 6 && i >= 6;
                    if (tipo === 'bar') dts.push({ label: f, data, backgroundColor: color+'CC', borderColor: color, borderWidth: 1, borderRadius: 3, hidden });
                    else dts.push({ label: f, data, borderColor: color, backgroundColor: color+'33', fill: true, tension: 0.3, pointRadius: 4, pointBackgroundColor: color, borderWidth: 2, pointBorderColor: '#fff', pointBorderWidth: 1.5, pointHoverRadius: 7, hidden });
                });
                if (dts.length === 0) {
                    const c = colors[proceso] || '#3b82f6';
                    dts = [{ label: proceso.charAt(0).toUpperCase() + proceso.slice(1), data: hOrd.map(() => 0), borderColor: c, backgroundColor: c+'33', fill: true, tension: 0.3, pointRadius: 0 }];
                }
                let dC = tipo === 'bar' ? { display: true, color: '#1e293b', font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'center', align: 'center' } : { display: true, color: '#1e293b', font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'end', align: 'top', offset: 4, clip: false };
                chartAvanceHorasInst = new Chart(ctx, {
                    type: chartType,
                    data: { labels: hOrd, datasets: dts },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', labels: { boxWidth: 12, font: { size: 9 }, usePointStyle: true, pointStyle: chartType === 'line' ? 'circle' : 'rectRounded' } }, datalabels: dC }, scales: { x: { grid: { display: false }, ticks: { font: { size: 8 }, maxRotation: 45, autoSkip: true, maxTicksLimit: 24 } }, y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.06)' } } } }
                });
            }
        }

        function abrirModalDetalleFechaHoraProceso(fechaStr, horaStr, proceso) {
            const colMap = {
                'recepcionado': { fecha: buscarPrimeraColumna(['FECHA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH','ANUL']), hora: buscarPrimeraColumna(['HORA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH']) },
                'preparado': { fecha: buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']), hora: buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']) },
                'embalado': { fecha: buscarPrimeraColumna(['FECHA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL']), hora: buscarPrimeraColumna(['HORA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH']) },
                'despacho': { fecha: buscarPrimeraColumna(['FECHA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL','ANUL']), hora: buscarPrimeraColumna(['HORA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL']) }
            };
            const cF = colMap[proceso].fecha, cH = colMap[proceso].hora;
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                const fV = row[cF]; if (!fV) return false;
                const fO = normalizarFecha(fV); if (!fO) return false;
                const hV = cH ? row[cH] : null; if (!hV) return false;
                const p = parsearHora(hV); if (p === null) return false;
                const fC = new Date(fO); fC.setHours(p.horas, p.minutos, 0, 0);
                const fR = obtenerFechaLocal(fC), hR = String(p.horas).padStart(2,'0') + ':' + String(p.minutos).padStart(2,'0');
                if (fechaStr === 'todas las fechas') return true;
                return fR === fechaStr && hR === horaStr;
            });
            const labels = { 'recepcionado':'Recepcionado','preparado':'Preparado','embalado':'Embalado','despacho':'Despachado' };
            mostrarModalConDatos(`Detalle: ${fechaStr} ${horaStr} (${labels[proceso]})`, 'Registros', filt, { columnaExtra: { nombre: 'Fecha/Hora', valor: `${fechaStr} ${horaStr}` } });
        }

        function toggleFechasAvanceHoras() {
            const modo = document.getElementById('selModoAvanceHoras').value;
            const gR = document.getElementById('grupoFechasRangoAvance');
            const gC = document.getElementById('grupoFechasCompararAvance');
            const gT = document.getElementById('grupoTipoGraficoComparar');
            if (modo === 'rango') { gR.style.display = 'flex'; gC.style.display = 'none'; if (gT) gT.style.display = 'none'; }
            else { gR.style.display = 'none'; gC.style.display = 'flex'; if (gT) gT.style.display = 'flex'; }
        }

        // ============ DIGITADO VS IMPRESO ============
        function renderDigVsImp() {
            if (!rawPedidosData || rawPedidosData.length === 0) {
                const tb = document.getElementById('tb-dig-imp');
                if (tb) tb.innerHTML = '<tr><td colspan="6" class="text-center py-2 text-slate-400">Carga primero pedidos</td></tr>';
                return;
            }
            const fI = document.getElementById('fDigImpInicio').value, fF = document.getElementById('fDigImpFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const modo = document.getElementById('selModoDigImp').value;
            const tipoG = document.getElementById('selTipoGraficaDigImp').value;
            const tend = document.getElementById('selTendenciaDigImp').value === 'si';
            const cFD = buscarPrimeraColumna(['FECHA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHD = buscarPrimeraColumna(['HORA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH']);
            const cFI = buscarPrimeraColumna(['FECHA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHI = buscarPrimeraColumna(['HORA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH']);
            if (!cFD || !cFI) { alert('No se detectaron columnas de fecha Dig/Imp'); return; }
            const datos = filtrarPedidosValidos(rawPedidosData);
            const digMap = {}, impMap = {}, digMH = {}, impMH = {};
            const fSet = new Set(), hSet = new Set();
            datos.forEach(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return;
                const fD = normalizarFecha(row[cFD]); const hD = cHD ? row[cHD] : null;
                if (fD && hD && dentroDeRangoFecha(fD, fI, fF)) { const p = parsearHora(hD); if (p !== null) { const fS = obtenerFechaLocal(fD); if (modo === 'dia') { fSet.add(fS); if (!digMap[fS]) digMap[fS] = 0; digMap[fS]++; } else { const hB = String(p.horas).padStart(2,'0')+':00'; fSet.add(fS); hSet.add(hB); const k = fS+'|'+hB; if (!digMH[k]) digMH[k] = 0; digMH[k]++; } } }
                const fImp = normalizarFecha(row[cFI]); const hImp = cHI ? row[cHI] : null;
                if (fImp && hImp && dentroDeRangoFecha(fImp, fI, fF)) { const p = parsearHora(hImp); if (p !== null) { const fS = obtenerFechaLocal(fImp); if (modo === 'dia') { fSet.add(fS); if (!impMap[fS]) impMap[fS] = 0; impMap[fS]++; } else { const hB = String(p.horas).padStart(2,'0')+':00'; fSet.add(fS); hSet.add(hB); const k = fS+'|'+hB; if (!impMH[k]) impMH[k] = 0; impMH[k]++; } } }
            });
            const fOrd = Array.from(fSet).sort(compararFechas);
            const hOrd = Array.from(hSet).sort(compararHoras);
            let labels = [], dts = [];
            if (modo === 'dia') {
                labels = fOrd;
                const dd = labels.map(f => digMap[f] || 0);
                const di = labels.map(f => impMap[f] || 0);
                dts = [
                    { label: '📝 Digitados', data: dd, borderColor: '#3b82f6', backgroundColor: '#3b82f6', fill: false, tension: 0.3, pointRadius: 5, pointHoverRadius: 7, pointBackgroundColor: '#3b82f6', pointBorderColor: '#fff', pointBorderWidth: 2, borderWidth: 2.5 },
                    { label: '🖨️ Impresos', data: di, borderColor: '#8b5cf6', backgroundColor: '#8b5cf6', fill: false, tension: 0.3, pointRadius: 5, pointHoverRadius: 7, pointBackgroundColor: '#8b5cf6', pointBorderColor: '#fff', pointBorderWidth: 2, borderWidth: 2.5 }
                ];
                if (tend && labels.length > 1) {
                    const n = dd.length;
                    let sx = 0, sy = 0, sxy = 0, sx2 = 0;
                    for (let i = 0; i < n; i++) { sx += i; sy += dd[i]; sxy += i*dd[i]; sx2 += i*i; }
                    const sl = (n*sxy - sx*sy) / (n*sx2 - sx*sx);
                    const int = (sy - sl*sx) / n;
                    dts.push({ label: '📈 Tendencia', data: dd.map((_, i) => sl*i + int), borderColor: '#ef4444', backgroundColor: '#ef4444', borderDash: [5,5], borderWidth: 2, pointRadius: 0, fill: false, tension: 0 });
                }
            } else {
                labels = hOrd;
                const colors = ['#3b82f6','#8b5cf6','#f59e0b','#10b981','#ef4444','#ec4899','#06b6d4','#f97316'];
                fOrd.forEach((f, i) => {
                    const c = colors[i % colors.length];
                    dts.push({ label: f+' (📝DIGITADO)', data: hOrd.map(h => digMH[f+'|'+h] || 0), borderColor: c, backgroundColor: c, fill: false, tension: 0.3, pointRadius: 4, pointBackgroundColor: c, pointBorderColor: '#fff', pointBorderWidth: 1.5, borderWidth: 2 });
                });
                fOrd.forEach((f, i) => {
                    const c = colors[(i+3) % colors.length];
                    dts.push({ label: f+' (🖨️IMPRESO)', data: hOrd.map(h => impMH[f+'|'+h] || 0), borderColor: c, backgroundColor: c, fill: false, tension: 0.3, pointRadius: 4, pointBackgroundColor: c, pointBorderColor: '#fff', pointBorderWidth: 1.5, borderWidth: 2, borderDash: [4,4] });
                });
            }
            let tD = 0, tI = 0;
            if (modo === 'dia') { fOrd.forEach(f => { tD += digMap[f] || 0; tI += impMap[f] || 0; }); } else { Object.values(digMH).forEach(v => tD += v); Object.values(impMH).forEach(v => tI += v); }
            let mD = 0, hP = '--:--';
            if (modo === 'dia') { fOrd.forEach(f => { const d = digMap[f] || 0; if (d > mD) { mD = d; hP = f; } }); }
            else { fOrd.forEach(f => { hOrd.forEach(h => { const d = digMH[f+'|'+h] || 0; if (d > mD) { mD = d; hP = f+' '+h; } }); }); }
            document.getElementById('res-dig-total').innerText = fmtNum(tD);
            document.getElementById('res-imp-total').innerText = fmtNum(tI);
            document.getElementById('res-diferencia').innerText = fmtNum(tD - tI);
            document.getElementById('res-hora-pico').innerText = hP;
            const tb = document.getElementById('tb-dig-imp'); tb.innerHTML = '';
            if (labels.length === 0 || (tD === 0 && tI === 0)) tb.innerHTML = '<tr><td colspan="6" class="text-center py-2 text-slate-400">Sin registros</td></tr>';
            else {
                if (modo === 'dia') {
                    fOrd.forEach(f => {
                        const d = digMap[f] || 0, i = impMap[f] || 0;
                        if (d === 0 && i === 0) return;
                        const dif = d - i;
                        let est = '✅ NORMAL', ec = 'text-emerald-600';
                        if (dif > 15) { est = '⚠️ ACUMULACIÓN'; ec = 'text-amber-600'; } else if (dif > 25) { est = '🚨 CUELLO'; ec = 'text-red-600'; } else if (dif < -5) { est = '📉 ADELANTADA'; ec = 'text-blue-600'; }
                        const tr = document.createElement('tr'); tr.className = 'hover:bg-slate-50 border-b cursor-pointer';
                        tr.ondblclick = () => abrirModalDetalleDigImpKey(f, fI, fF, depF, modo);
                        tr.innerHTML = `<td class="p-1 font-medium">${f}</td><td class="p-1 text-right">-</td><td class="p-1 text-right text-blue-600 font-semibold">${fmtNum(d)}</td><td class="p-1 text-right text-indigo-600 font-semibold">${fmtNum(i)}</td><td class="p-1 text-right font-bold ${dif > 0 ? 'text-amber-600' : 'text-emerald-600'}">${(dif > 0 ? '+' : '') + fmtNum(dif)}</td><td class="p-1 text-right text-[10px] ${ec}">${est}</td>`;
                        tb.appendChild(tr);
                    });
                } else {
                    fOrd.forEach(f => {
                        hOrd.forEach(h => {
                            const d = digMH[f+'|'+h] || 0, i = impMH[f+'|'+h] || 0;
                            if (d === 0 && i === 0) return;
                            const dif = d - i;
                            let est = '✅ NORMAL', ec = 'text-emerald-600';
                            if (dif > 15) { est = '⚠️ ACUMULACIÓN'; ec = 'text-amber-600'; } else if (dif > 25) { est = '🚨 CUELLO'; ec = 'text-red-600'; } else if (dif < -5) { est = '📉 ADELANTADA'; ec = 'text-blue-600'; }
                            const tr = document.createElement('tr'); tr.className = 'hover:bg-slate-50 border-b cursor-pointer';
                            tr.ondblclick = () => abrirModalDetalleDigImpKey(f+' '+h, fI, fF, depF, modo);
                            tr.innerHTML = `<td class="p-1 text-[10px]">${f}</td><td class="p-1 text-right">${h}</td><td class="p-1 text-right text-blue-600 font-semibold">${fmtNum(d)}</td><td class="p-1 text-right text-indigo-600 font-semibold">${fmtNum(i)}</td><td class="p-1 text-right font-bold ${dif > 0 ? 'text-amber-600' : 'text-emerald-600'}">${(dif > 0 ? '+' : '') + fmtNum(dif)}</td><td class="p-1 text-right text-[10px] ${ec}">${est}</td>`;
                            tb.appendChild(tr);
                        });
                    });
                }
                const dT = tD - tI;
                const trT = document.createElement('tr'); trT.className = 'border-t-2 border-slate-300 font-bold bg-slate-50';
                trT.innerHTML = `<td class="p-1 font-bold" colspan="2">📊 TOTAL</td><td class="p-1 text-right text-blue-600 font-bold">${fmtNum(tD)}</td><td class="p-1 text-right text-indigo-600 font-bold">${fmtNum(tI)}</td><td class="p-1 text-right font-bold ${dT > 0 ? 'text-amber-600' : 'text-emerald-600'}">${(dT > 0 ? '+' : '') + fmtNum(dT)}</td><td class="p-1"></td>`;
                tb.appendChild(trT);
            }
            const ctx = document.getElementById('chartDigVsImp');
            if (!ctx) return;
            if (chartDigVsImpInst) chartDigVsImpInst.destroy();
            if (labels.length === 0 || (tD === 0 && tI === 0)) { chartDigVsImpInst = new Chart(ctx, { type: 'line', data: { labels: ['Sin datos'], datasets: [{ data: [0] }] }, options: { plugins: { legend: { display: false }, datalabels: { display: false } } } }); return; }
            const isBar = tipoG === 'bar';
            const dCB = { display: true, color: '#1e293b', font: { size: 11, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'center', align: 'center', offset: 0, clip: false, backgroundColor: 'rgba(255,255,255,0.95)', borderColor: 'rgba(200,200,200,0.5)', borderWidth: 1, borderRadius: 4, padding: { top: 3, bottom: 3, left: 6, right: 6 } };
            const dCL = { display: true, color: c => c.dataset.borderColor, font: { size: 9, weight: 'bold' }, formatter: v => v > 0 ? fmtNum(v) : '', anchor: 'end', align: 'top', offset: 4, clip: false, backgroundColor: 'rgba(255,255,255,0.85)', borderRadius: 4, padding: { top: 2, bottom: 2, left: 4, right: 4 } };
            const dCF = isBar ? dCB : dCL;
            const dtsF = dts.map(ds => { if (isBar) { const c = ds.borderColor || '#3b82f6'; return { ...ds, backgroundColor: c, borderColor: c, borderWidth: 1, fill: false, tension: 0, pointRadius: 0, pointHoverRadius: 0 }; } return ds; });
            chartDigVsImpInst = new Chart(ctx, {
                type: isBar ? 'bar' : 'line',
                data: { labels, datasets: dtsF },
                options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'top', labels: { boxWidth: 12, font: { size: 9, weight: 'bold' }, padding: 10, usePointStyle: true, pointStyle: isBar ? 'rectRounded' : 'circle' } }, datalabels: dCF }, scales: { x: { grid: { display: false }, ticks: { font: { size: 8 }, maxRotation: 45, minRotation: 30 } }, y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } } } }
            });
            chartDigVsImpInst.canvas.addEventListener('dblclick', function(e) {
                const p = chartDigVsImpInst.getElementsAtEventForMode(e, 'nearest', { intersect: true }, true);
                if (p.length) {
                    const idx = p[0].index, key = labels[idx], di = p[0].datasetIndex;
                    const dl = chartDigVsImpInst.data.datasets[di].label || '';
                    let tC = 'AMBOS';
                    if (dl.includes('Digitad')) tC = 'DIGITADO';
                    else if (dl.includes('Impres')) tC = 'IMPRESO';
                    abrirDetalleDigImpPorKey(key, fI, fF, depF, modo, tC);
                }
            });
        }

        function limpiarFiltrosDigImp() {
            document.getElementById('fDigImpInicio').value = '';
            document.getElementById('fDigImpFin').value = '';
            document.getElementById('selModoDigImp').value = 'dia';
            document.getElementById('selTipoGraficaDigImp').value = 'line';
            document.getElementById('selTendenciaDigImp').value = 'no';
            renderDigVsImp();
        }

        function abrirModalDetalleDigImpKey(key, fI, fF, depF, modo) {
            const cFD = buscarPrimeraColumna(['FECHA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHD = buscarPrimeraColumna(['HORA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH']);
            const cFI = buscarPrimeraColumna(['FECHA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHI = buscarPrimeraColumna(['HORA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH']);
            const datos = filtrarPedidosValidos(rawPedidosData);
            const filt = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                let ok = false;
                const fD = normalizarFecha(row[cFD]); const hD = cHD ? row[cHD] : null;
                if (fD && hD && dentroDeRangoFecha(fD, fI, fF)) { const p = parsearHora(hD); if (p !== null) { const hB = String(p.horas).padStart(2,'0')+':00'; const fS = obtenerFechaLocal(fD); const k = modo === 'dia' ? fS : fS+' '+hB; if (k === key) ok = true; } }
                if (!ok) {
                    const fImp = normalizarFecha(row[cFI]); const hImp = cHI ? row[cHI] : null;
                    if (fImp && hImp && dentroDeRangoFecha(fImp, fI, fF)) { const p = parsearHora(hImp); if (p !== null) { const hB = String(p.horas).padStart(2,'0')+':00'; const fS = obtenerFechaLocal(fImp); const k = modo === 'dia' ? fS : fS+' '+hB; if (k === key) ok = true; } }
                }
                return ok;
            });
            mostrarModalConDatos(`📊 Detalle - ${key}`, 'Registros', filt, { columnaExtra: { nombre: modo === 'dia' ? 'Fecha' : 'Fecha/Hora', valor: key } });
        }

        function abrirDetalleDigImp(tipo) {
            if (!rawPedidosData || rawPedidosData.length === 0) { alert('Carga pedidos'); return; }
            const fI = document.getElementById('fDigImpInicio').value, fF = document.getElementById('fDigImpFin').value;
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const cFD = buscarPrimeraColumna(['FECHA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHD = buscarPrimeraColumna(['HORA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH']);
            const cFI = buscarPrimeraColumna(['FECHA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHI = buscarPrimeraColumna(['HORA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH']);
            const regs = [];
            datos.forEach(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return;
                const fD = normalizarFecha(row[cFD]); const hD = cHD ? row[cHD] : null;
                const fImp = normalizarFecha(row[cFI]); const hImp = cHI ? row[cHI] : null;
                const digR = fD && dentroDeRangoFecha(fD, fI, fF);
                const impR = fImp && dentroDeRangoFecha(fImp, fI, fF);
                if (!digR && !impR) return;
                const tD = digR && hD, tI = impR && hImp;
                let fO = fD || fImp;
                const pD = tD ? parsearHora(hD) : null;
                if (fO && pD) { const f = new Date(fO); f.setHours(pD.horas, pD.minutos, 0, 0); fO = f; }
                regs.push({ row, tD, tI, fO, _t: tD && tI ? 'AMBOS' : tD ? 'DIGITADO' : 'IMPRESO' });
            });
            let filt = regs, tit = '', sub = '';
            switch (tipo) {
                case 'DIGITADO': filt = regs.filter(r => r.tD); tit = '📝 Solo Digitados'; sub = 'Con fecha de digitación en el rango'; break;
                case 'IMPRESO': filt = regs.filter(r => r.tI); tit = '🖨️ Solo Impresos'; sub = 'Con fecha de impresión en el rango'; break;
                case 'SOLO_DIG_NO_IMP': filt = regs.filter(r => r.tD && !r.tI); tit = '⚠️ Digitados SIN Imprimir'; sub = 'Cuello de botella'; break;
                case 'SOLO_IMP_NO_DIG': filt = regs.filter(r => r.tI && !r.tD); tit = '📉 Impresos sin Digitación'; sub = 'Impresión adelantada'; break;
                default: filt = regs; tit = '🔀 Ambos'; sub = 'Todos los registros'; break;
            }
            filt.sort((a, b) => { if (!a.fO) return 1; if (!b.fO) return -1; return a.fO - b.fO; });
            window._digImpRegistrosConTipo = filt;
            window._digImpTipoFiltro = tipo;
            mostrarModalConDatos(`${tit} (${fmtNum(filt.length)})`, sub, filt.map(r => r.row), {
                colFechaContexto: tipo === 'IMPRESO' ? cFI : cFD,
                colHoraContexto: tipo === 'IMPRESO' ? cHI : cHD
            });
            setTimeout(() => { document.getElementById('modalResumenSelect').value = 'detalle'; modalModoResumen = 'detalle'; actualizarModalSegunResumen(); agregarColumnaTipoEnModal(filt, tipo); }, 100);
        }

        function agregarColumnaTipoEnModal(regs, tf) {
            if (modalModoResumen !== 'detalle') return;
            const thead = document.getElementById('modal-thead'), tbody = document.getElementById('modal-tbody');
            const pr = thead.querySelector('tr');
            if (pr && !pr.querySelector('.th-tipo-di')) {
                const th = document.createElement('th');
                th.className = 'p-2 border-r bg-gradient-to-r from-blue-100 to-indigo-100 text-blue-800 font-black min-w-[110px] th-tipo-di';
                th.textContent = 'TIPO';
                pr.insertBefore(th, pr.children[1]);
            }
            Array.from(tbody.querySelectorAll('tr')).forEach((tr, i) => {
                if (tr.querySelector('.td-tipo-di')) return;
                const td = document.createElement('td');
                td.className = 'p-2 border-r text-center td-tipo-di';
                const r = regs[i];
                let t = '—', cc = 'bg-slate-100 text-slate-600';
                if (r) { t = r._t; if (t === 'DIGITADO') cc = 'bg-blue-100 text-blue-700'; else if (t === 'IMPRESO') cc = 'bg-indigo-100 text-indigo-700'; else if (t === 'AMBOS') cc = 'bg-emerald-100 text-emerald-700'; }
                td.innerHTML = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${cc}">${t}</span>`;
                tr.insertBefore(td, tr.children[1]);
            });
        }

        function abrirDetalleDigImpPorKey(key, fI, fF, depF, modo, tClic) {
            const cFD = buscarPrimeraColumna(['FECHA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHD = buscarPrimeraColumna(['HORA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH']);
            const cFI = buscarPrimeraColumna(['FECHA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cHI = buscarPrimeraColumna(['HORA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH']);
            const datos = filtrarPedidosValidos(rawPedidosData);
            const regs = [];
            datos.forEach(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO','REGION','DESTINO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return;
                const fD = normalizarFecha(row[cFD]); const hD = cHD ? row[cHD] : null;
                const fImp = normalizarFecha(row[cFI]); const hImp = cHI ? row[cHI] : null;
                let mD = false, mI = false;
                if (fD && hD && dentroDeRangoFecha(fD, fI, fF)) { const p = parsearHora(hD); if (p !== null) { const hB = String(p.horas).padStart(2,'0')+':00'; const fS = obtenerFechaLocal(fD); const k = modo === 'dia' ? fS : fS+' '+hB; if (k === key) mD = true; } }
                if (fImp && hImp && dentroDeRangoFecha(fImp, fI, fF)) { const p = parsearHora(hImp); if (p !== null) { const hB = String(p.horas).padStart(2,'0')+':00'; const fS = obtenerFechaLocal(fImp); const k = modo === 'dia' ? fS : fS+' '+hB; if (k === key) mI = true; } }
                if (!mD && !mI) return;
                if (tClic === 'DIGITADO' && !mD) return;
                if (tClic === 'IMPRESO' && !mI) return;
                regs.push({ row, tD: mD, tI: mI, _t: mD && mI ? 'AMBOS' : mD ? 'DIGITADO' : 'IMPRESO' });
            });
            if (regs.length === 0) { alert(`Sin registros para "${key}"`); return; }
            window._digImpRegistrosConTipo = regs;
            window._digImpTipoFiltro = tClic;
            mostrarModalConDatos(`${tClic === 'AMBOS' ? '🔀' : tClic === 'DIGITADO' ? '📝' : '🖨️'} Detalle ${tClic} - ${key}`, 'Registros', regs.map(r => r.row), {
                colFechaContexto: tClic === 'IMPRESO' ? cFI : cFD,
                colHoraContexto: tClic === 'IMPRESO' ? cHI : cHD
            });
            setTimeout(() => { document.getElementById('modalResumenSelect').value = 'detalle'; modalModoResumen = 'detalle'; actualizarModalSegunResumen(); agregarColumnaTipoEnModal(regs, tClic); }, 100);
        }

        // ============ MODAL TRANSPORTISTAS ============
        function abrirModalTransportistas(depto) {
            modalTranspDeptoActual = depto;
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const regs = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO']) || 'DESCONOCIDO';
                if (dV.toUpperCase() !== depto.toUpperCase()) return false;
                return dentroDeRangoFecha(parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO'), fI, fF);
            });
            const map = {}; let tP = 0, tB = 0;
            regs.forEach(row => {
                const tr = String(row['TRANSPORTISTA'] || 'SIN TRANSPORTISTA').trim() || 'SIN TRANSPORTISTA';
                const b = getNumber(row, ['BULTOS']);
                if (!map[tr]) map[tr] = { nombre: tr, pedidos: 0, bultos: 0 };
                map[tr].pedidos++; map[tr].bultos += b; tP++; tB += b;
            });
            const lista = Object.values(map).sort((a,b) => b.pedidos - a.pedidos);
            modalTranspDatosCache = lista.map(t => ({ ...t, pct: tP > 0 ? (t.pedidos / tP) * 100 : 0 }));
            document.getElementById('modalTranspTitle').innerText = `🚚 ${depto} — Distribución por Transportista`;
            document.getElementById('modalTranspSubtitle').innerText = `Rango: ${fI || 'sin filtro'} → ${fF || 'sin filtro'}`;
            document.getElementById('modalTranspResumen').innerHTML = `📊 Total: <strong>${fmtNum(tP)}</strong> pedidos | <strong>${fmtNum(tB)}</strong> bultos`;
            document.getElementById('modalTranspContador').innerText = `${fmtNum(lista.length)} transportistas`;
            const tb = document.getElementById('modal-transp-tbody'); tb.innerHTML = '';
            if (lista.length === 0) tb.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-slate-400">No hay pedidos para este departamento.</td></tr>`;
            else {
                lista.forEach((t, i) => {
                    const tr = document.createElement('tr');
                    tr.className = 'fila-transportista border-b';
                    tr.ondblclick = () => abrirModalDetalleTransportista(depto, t.nombre);
                    tr.innerHTML = `<td class="p-2 border-r text-center font-bold text-slate-400">${i+1}</td><td class="p-2 border-r font-semibold text-slate-800">${t.nombre}</td><td class="p-2 border-r text-center font-bold">${fmtNum(t.pedidos)}</td><td class="p-2 border-r text-center font-bold text-amber-700">${fmtNum(t.bultos)}</td><td class="p-2 border-r text-center font-bold text-emerald-700">${fmtDec((t.pedidos/tP)*100, 1)}%</td>`;
                    tb.appendChild(tr);
                });
                const trT = document.createElement('tr');
                trT.className = 'border-t-2 border-slate-300 bg-slate-50 font-bold';
                trT.innerHTML = `<td class="p-2 border-r"></td><td class="p-2 border-r">📊 TOTAL</td><td class="p-2 border-r text-center">${fmtNum(tP)}</td><td class="p-2 border-r text-center text-amber-800">${fmtNum(tB)}</td><td class="p-2 border-r text-center text-emerald-800">100%</td>`;
                tb.appendChild(trT);
            }
            document.getElementById('modalTransportistas').classList.remove('hidden');
        }
        function cerrarModalTransportistas() { document.getElementById('modalTransportistas').classList.add('hidden'); modalTranspDeptoActual = ''; modalTranspDatosCache = []; }
        function abrirModalDetalleTransportista(depto, transp) {
            modalDetalleTranspDeptoActual = depto; modalDetalleTranspTranspActual = transp;
            const fI = document.getElementById('fInicio').value, fF = document.getElementById('fFin').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const regs = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO']) || 'DESCONOCIDO';
                if (dV.toUpperCase() !== depto.toUpperCase()) return false;
                if ((String(row['TRANSPORTISTA'] || 'SIN TRANSPORTISTA').trim() || 'SIN TRANSPORTISTA') !== transp) return false;
                return dentroDeRangoFecha(parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO'), fI, fF);
            });
            modalDetalleTranspCache = regs;
            document.getElementById('modalDetalleTranspTitle').innerText = `📋 Pedidos — ${depto} / ${transp}`;
            document.getElementById('modalDetalleTranspSubtitle').innerText = `Rango: ${fI || 'sin filtro'} → ${fF || 'sin filtro'}`;
            const tB = regs.reduce((s, r) => s + getNumber(r, ['BULTOS']), 0);
            document.getElementById('modalDetalleTranspResumen').innerHTML = `📦 <strong>${fmtNum(regs.length)}</strong> pedidos | <strong>${fmtNum(tB)}</strong> bultos`;
            renderDetalleTransportista(regs);
            document.getElementById('modalDetalleTransportista').classList.remove('hidden');
        }
        function renderDetalleTransportista(regs) {
            const tb = document.getElementById('modal-detalle-transp-tbody'); tb.innerHTML = '';
            if (regs.length === 0) { tb.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-slate-400">Sin pedidos</td></tr>`; document.getElementById('modalDetalleTranspContador').innerText = '0 pedidos'; return; }
            regs.forEach((row, i) => {
                const tr = document.createElement('tr'); tr.className = 'border-b hover:bg-slate-50';
                const dD = parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO');
                const sit = getString(row, ['SITUACION']) || 'Pendiente';
                tr.innerHTML = `<td class="p-2 border-r text-center font-bold text-slate-400">${i+1}</td><td class="p-2 border-r font-mono text-xs font-semibold">${row['REGSALIDA'] || ''}</td><td class="p-2 border-r font-mono text-xs">${row['SERIE FACT.'] || ''}-${row['NUMERO FACT.'] || ''}</td><td class="p-2 border-r truncate max-w-[250px]">${row['CLIENTE'] || ''}</td><td class="p-2 border-r text-center font-bold text-amber-700">${fmtNum(getNumber(row, ['BULTOS']))}</td><td class="p-2 border-r text-xs">${dD ? formatearSoloFecha(dD) : '-'}</td><td class="p-2 border-r text-center"><span class="estado-badge ${obtenerEstadoClase(sit)}">${sit}</span></td>`;
                tb.appendChild(tr);
            });
            document.getElementById('modalDetalleTranspContador').innerText = `${fmtNum(regs.length)} pedidos`;
        }
        function volverAlResumenTransportistas() { document.getElementById('modalDetalleTransportista').classList.add('hidden'); if (modalTranspDeptoActual) abrirModalTransportistas(modalTranspDeptoActual); }
        function cerrarDetalleTransportista() { document.getElementById('modalDetalleTransportista').classList.add('hidden'); modalDetalleTranspCache = []; modalDetalleTranspDeptoActual = ''; modalDetalleTranspTranspActual = ''; }
        function filtrarDetalleTransportista() {
            const q = document.getElementById('inputBuscarDetalleTransp').value.toLowerCase().trim();
            if (!q) { renderDetalleTransportista(modalDetalleTranspCache); return; }
            renderDetalleTransportista(modalDetalleTranspCache.filter(row => [row['REGSALIDA'], row['SERIE FACT.'], row['NUMERO FACT.'], row['CLIENTE']].join(' ').toLowerCase().includes(q)));
        }
        function exportarTransportistasExcel() {
            if (!modalTranspDatosCache || modalTranspDatosCache.length === 0) { alert('Sin datos'); return; }
            const d = modalTranspDatosCache.map(t => ({ 'Departamento': modalTranspDeptoActual, 'Transportista': t.nombre, 'Pedidos': t.pedidos, 'Bultos': t.bultos, '% del Depto': fmtDec(t.pct, 2) + '%' }));
            try {
                const ws = XLSX.utils.json_to_sheet(d); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Transportistas');
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = `Transportistas_${modalTranspDeptoActual}.xlsx`;
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Exportado');
            } catch (e) { alert('❌ ' + e.message); }
        }
        function exportarDetalleTransportistaExcel() {
            if (!modalDetalleTranspCache || modalDetalleTranspCache.length === 0) { alert('Sin datos'); return; }
            const d = modalDetalleTranspCache.map(row => ({ 'REGSALIDA': row['REGSALIDA'] || '', 'SERIE FACT.': row['SERIE FACT.'] || '', 'NUMERO FACT.': row['NUMERO FACT.'] || '', 'CLIENTE': row['CLIENTE'] || '', 'BULTOS': getNumber(row, ['BULTOS']), 'FECHA DESPACHO': formatearSoloFecha(parseFechaHora(row, 'FECHA DESPACHO', 'HORA DESPACHO')), 'SITUACION': row['SITUACION'] || '', 'TRANSPORTISTA': row['TRANSPORTISTA'] || '', 'DEPARTAMENTO': row['UBIG DEPARTAMENTO'] || '' }));
            try {
                const ws = XLSX.utils.json_to_sheet(d); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Pedidos');
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = `Pedidos_${modalDetalleTranspDeptoActual}.xlsx`;
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Exportado');
            } catch (e) { alert('❌ ' + e.message); }
        }

        // ============ PENDIENTES DE ORDENADO ============
        function obtenerPendientesOrdenado() {
            if (!rawPedidosData || rawPedidosData.length === 0) return [];
            const datos = filtrarPedidosValidos(rawPedidosData);
            const pen = [];
            function buscarV(row, pc) { for (let k of Object.keys(row)) if (k.toUpperCase().includes(pc.toUpperCase())) { const v = row[k]; if (v !== undefined && v !== '' && v !== null) return v; } return ''; }
            function buscarF(row, pc) { for (let k of Object.keys(row)) if (k.toUpperCase().includes(pc.toUpperCase())) { const v = row[k]; if (v !== undefined && v !== '' && v !== null) { const f = normalizarFecha(v); if (f) return f; } } return null; }
            const estados = ['DIGITADO','IMPRESO','RECEPCIONADO','RECEPCIONADO ALMACEN','PREPARADO','PREPARADO ALMACEN','EMBALADO','EMBALADO ALMACEN'];
            datos.forEach(row => {
                const sit = getString(row, ['SITUACION','SITUACIÓN']).toUpperCase().trim();
                if (!estados.some(e => sit.includes(e))) return;
                if (sit.includes('DESPACHADO')) return;
                const fD = buscarF(row, 'DIGITACION') || buscarF(row, 'DIGITACIÓN');
                let hD = buscarV(row, 'DIGITACION') || buscarV(row, 'DIGITACIÓN');
                if (hD && hD instanceof Date) hD = formatearHoraCorta(hD);
                const fI = buscarF(row, 'IMPRESION') || buscarF(row, 'IMPRESIÓN');
                let hI = buscarV(row, 'IMPRESION') || buscarV(row, 'IMPRESIÓN');
                if (hI && hI instanceof Date) hI = formatearHoraCorta(hI);
                const fR = buscarF(row, 'RECEPCION') || buscarF(row, 'RECEPCIÓN');
                let hR = buscarV(row, 'RECEPCION') || buscarV(row, 'RECEPCIÓN');
                if (hR && hR instanceof Date) hR = formatearHoraCorta(hR);
                const fP = buscarF(row, 'PREPARADO') || buscarF(row, 'PREPARACIÓN');
                let hP = buscarV(row, 'PREPARADO') || buscarV(row, 'PREPARACIÓN');
                if (hP && hP instanceof Date) hP = formatearHoraCorta(hP);
                const fE = buscarF(row, 'EMBALADO') || buscarF(row, 'EMBALAJE');
                let hE = buscarV(row, 'EMBALADO') || buscarV(row, 'EMBALAJE');
                if (hE && hE instanceof Date) hE = formatearHoraCorta(hE);
                const uP = buscarV(row, 'USUARIO PREPARADO') || buscarV(row, 'USUARIO_PREPARADO');
                const uE = buscarV(row, 'USUARIO EMBALADO') || buscarV(row, 'USUARIO_EMBALADO');
                if (!fD) return;
                let eb = sit;
                if (eb.includes('RECEPCIONADO ALMACEN') || eb.includes('RECEPCIONADO')) eb = 'RECEPCIONADO';
                else if (eb.includes('PREPARADO ALMACEN') || eb.includes('PREPARADO')) eb = 'PREPARADO';
                else if (eb.includes('EMBALADO ALMACEN') || eb.includes('EMBALADO')) eb = 'EMBALADO';
                else if (eb.includes('IMPRESO')) eb = 'IMPRESO';
                else if (eb.includes('DIGITADO')) eb = 'DIGITADO';
                const ahora = new Date();
                const hDD = (ahora - fD) / 3600000;
                const sinPrep = !sit.includes('PREPARADO') && !sit.includes('EMBALADO');
                pen.push({
                    'ALMACEN ORIGEN': row['ALMACEN ORIGEN'] || '',
                    'SERIE GUIA': row['SERIE GUIA'] || '',
                    'NUMERO GUIA': row['NUMERO GUIA'] || '',
                    'SERIE FACT.': row['SERIE FACT.'] || '',
                    'NUMERO FACT.': row['NUMERO FACT.'] || '',
                    'CLIENTE': row['CLIENTE'] || '',
                    'UBIG PROVINCIA': row['UBIG PROVINCIA'] || '',
                    'SITUACION': sit, 'estadoBase': eb,
                    'horasDesdeDigitacion': hDD, 'sinPreparar': sinPrep,
                    'FECHA DIGITACION': fD, 'HORA DIGITACION': hD || '',
                    'FECHA IMPRESION': fI, 'HORA IMPRESION': hI || '',
                    'FECHA RECEPCION ALMACEN': fR, 'HORA RECEPCION ALMACEN': hR || '',
                    'FECHA PREPARADO ALMACEN': fP, 'HORA PREPARADO ALMACEN': hP || '',
                    'USUARIO PREPARADO': uP || '',
                    'FECHA EMBALADO ALMACEN': fE, 'HORA EMBALADO ALMACEN': hE || '',
                    'USUARIO EMBALADO': uE || ''
                });
            });
            pen.sort((a, b) => {
                const dA = new Date(a['FECHA DIGITACION']), dB = new Date(b['FECHA DIGITACION']);
                if (dA - dB !== 0) return dA - dB;
                const hA = parsearHora(a['HORA DIGITACION']), hB = parsearHora(b['HORA DIGITACION']);
                if (hA && hB) return (hA.horas*60 + hA.minutos) - (hB.horas*60 + hB.minutos);
                return 0;
            });
            return pen;
        }

        function actualizarBadgePendientesOrdenado() {
            const p = obtenerPendientesOrdenado();
            document.getElementById('badge-pendientes').innerText = fmtNum(p.length);
        }

        function aplicarFiltrosPendientes() {
    const cbs = document.querySelectorAll('.filtro-situacion:checked');
    const fa = Array.from(cbs).map(cb => cb.value);
    document.getElementById('filtroBadge').innerText = fmtNum(fa.length);
    
    const q = document.getElementById('inputBuscarPendientes').value.toLowerCase();
    const selectZona = document.getElementById('filtroZonaPendientes');
    const zona = selectZona ? selectZona.value : 'TODOS';

    const filt = pendientesCache.filter(p => {
        // 1. Filtro por situación (Checkboxes)
        if (!fa.includes(p.estadoBase)) return false;

        // 2. Filtro por Zona (Local vs Provincia)
        const prov = String(p['UBIG PROVINCIA'] || '').toUpperCase().trim();
        const dep = String(p['UBIG DEPARTAMENTO'] || '').toUpperCase().trim();
        
        //  LOCAL TRUJILLO (puedes agregar más provincias aquí si lo necesitas)
        const esLocal = (prov === 'TRUJILLO' || prov === 'TRUJILLO' || prov.includes('TRUJILLO') || dep === 'LA LIBERTAD' || dep === 'LA LIBERTAD');

        if (zona === 'LOCAL' && !esLocal) return false;
        if (zona === 'PROVINCIA' && esLocal) return false;

        // 3. Filtro de búsqueda de texto
        if (q) {
            const fs = [
                p['SERIE GUIA'], p['NUMERO GUIA'], p['SERIE FACT.'], 
                p['NUMERO FACT.'], p['CLIENTE'], p['UBIG PROVINCIA'], 
                formatearSoloFecha(p['FECHA DIGITACION'])
            ];
            if (!fs.some(f => String(f).toLowerCase().includes(q))) return false;
        }
        return true;
    });
    
    pendientesFiltradosCache = filt;
    renderPendientesTabla(filt);
}
        const aplicarFiltrosPendientesDebounced = debounce(aplicarFiltrosPendientes, 250);

        function renderPendientesTabla(p) {
            const tb = document.getElementById('tbody-pendientes-ordenado');
            document.getElementById('modalPendientesTotal').innerText = fmtNum(p.length);
            document.getElementById('modalPendientesContador').innerText = `${fmtNum(p.length)} registros (total: ${fmtNum(pendientesCache.length)})`;
            const rf = {};
            p.forEach(x => { const f = formatearSoloFecha(x['FECHA DIGITACION']); if (!rf[f]) rf[f] = 0; rf[f]++; });
            document.getElementById('modalPendientesResumen').innerText = Object.keys(rf).map(f => `${f}: ${fmtNum(rf[f])}`).join(' | ') || 'Sin registros';
            const c48 = p.filter(x => x.sinPreparar && x.horasDesdeDigitacion > 48 && x.horasDesdeDigitacion <= 72).length;
            const c72 = p.filter(x => x.sinPreparar && x.horasDesdeDigitacion > 72).length;
            document.getElementById('modalPendientesColores').innerText = `🟡 ${fmtNum(c48)} (48h+) 🔴 ${fmtNum(c72)} (72h+)`;
            tb.innerHTML = '';
            if (p.length === 0) { tb.innerHTML = '<tr><td colspan="22" class="text-center py-4 text-slate-400">Sin coincidencias</td></tr>'; return; }
            p.forEach((x, idx) => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-slate-50 border-b border-slate-100";
                if (x.sinPreparar) { if (x.horasDesdeDigitacion > 72) tr.classList.add('fila-72horas'); else if (x.horasDesdeDigitacion > 48) tr.classList.add('fila-48horas'); }
                const uP = x['USUARIO PREPARADO'] ? obtenerNombreUsuario(x['USUARIO PREPARADO']) : '';
                const uE = x['USUARIO EMBALADO'] ? obtenerNombreUsuario(x['USUARIO EMBALADO']) : '';
                const fI = x['FECHA IMPRESION'] ? formatearSoloFecha(x['FECHA IMPRESION']) : '-';
                const hI = x['HORA IMPRESION'] ? formatearHoraCortaDesdeString(x['HORA IMPRESION']) : '-';
                const fR = x['FECHA RECEPCION ALMACEN'] ? formatearSoloFecha(x['FECHA RECEPCION ALMACEN']) : '-';
                const hR = x['HORA RECEPCION ALMACEN'] ? formatearHoraCortaDesdeString(x['HORA RECEPCION ALMACEN']) : '-';
                const fP = x['FECHA PREPARADO ALMACEN'] ? formatearSoloFecha(x['FECHA PREPARADO ALMACEN']) : '-';
                const hP = x['HORA PREPARADO ALMACEN'] ? formatearHoraCortaDesdeString(x['HORA PREPARADO ALMACEN']) : '-';
                const fE = x['FECHA EMBALADO ALMACEN'] ? formatearSoloFecha(x['FECHA EMBALADO ALMACEN']) : '-';
                const hE = x['HORA EMBALADO ALMACEN'] ? formatearHoraCortaDesdeString(x['HORA EMBALADO ALMACEN']) : '-';
                let aT = '';
                if (x.sinPreparar) { const h = Math.round(x.horasDesdeDigitacion); aT = h > 72 ? `🔴 ${h}h` : (h > 48 ? `🟡 ${h}h` : `${h}h`); }
                else aT = '✓&nbsp;Preparado';
                tr.innerHTML = `
                    <td class="text-center font-bold text-slate-400">${idx+1}</td>
                    <td>${x['ALMACEN ORIGEN']}</td>
                    <td>${x['SERIE GUIA']}</td>
                    <td class="font-mono text-xs">${x['NUMERO GUIA']}</td>
                    <td>${x['SERIE FACT.']}</td>
                    <td class="font-mono text-xs font-semibold">${x['NUMERO FACT.']}</td>
                    <td class="col-cliente" title="${x['CLIENTE']}">${x['CLIENTE']}</td>
                    <td class="col-provincia" title="${x['UBIG PROVINCIA']}">${x['UBIG PROVINCIA']}</td>
                    <td><span class="estado-badge estado-pendiente">${x['SITUACION']}</span></td>
                    <td class="text-xs">${formatearSoloFecha(x['FECHA DIGITACION'])}</td>
                    <td class="text-xs">${formatearHoraCorta(x['FECHA DIGITACION'])}</td>
                    <td class="text-xs">${fI}</td>
                    <td class="text-xs">${hI}</td>
                    <td class="text-xs">${fR}</td>
                    <td class="text-xs">${hR}</td>
                    <td class="text-xs">${fP}</td>
                    <td class="text-xs">${hP}</td>
                    <td class="text-xs">${uP || '-'}</td>
                    <td class="text-xs">${fE}</td>
                    <td class="text-xs">${hE}</td>
                    <td class="text-xs">${uE || '-'}</td>
                    <td class="text-xs font-bold">${aT}</td>`;
                tb.appendChild(tr);
            });
        }

        function abrirModalPendientesOrdenado() {
            pendientesCache = obtenerPendientesOrdenado();
            pendientesFiltradosCache = pendientesCache;
            document.querySelectorAll('.filtro-situacion').forEach(cb => cb.checked = true);
            document.getElementById('inputBuscarPendientes').value = '';
            renderPendientesTabla(pendientesCache);
            document.getElementById('filtroBadge').innerText = '5';
            document.getElementById('modalPendientesOrdenado').classList.remove('hidden');
        }
        function cerrarModalPendientesOrdenado() { document.getElementById('modalPendientesOrdenado').classList.add('hidden'); }

        function exportarPendientesOrdenadoExcel() {
            const p = pendientesFiltradosCache.length > 0 ? pendientesFiltradosCache : pendientesCache;
            if (p.length === 0) { alert('Sin datos'); return; }
            const d = p.map(x => ({
                'SERIE GUIA': x['SERIE GUIA'], 'NUMERO GUIA': x['NUMERO GUIA'],
                'SERIE FACT.': x['SERIE FACT.'], 'NUMERO FACT.': x['NUMERO FACT.'],
                'CLIENTE': x['CLIENTE'], 'PROVINCIA': x['UBIG PROVINCIA'], 'SITUACION': x['SITUACION'],
                'FECHA DIGITACION': formatearSoloFecha(x['FECHA DIGITACION']),
                'HORA DIGITACION': formatearHoraCorta(x['FECHA DIGITACION']),
                'FECHA IMPRESION': x['FECHA IMPRESION'] ? formatearSoloFecha(x['FECHA IMPRESION']) : '',
                'HORA IMPRESION': x['HORA IMPRESION'] || '',
                'FECHA RECEPCION': x['FECHA RECEPCION ALMACEN'] ? formatearSoloFecha(x['FECHA RECEPCION ALMACEN']) : '',
                'HORA RECEPCION': x['HORA RECEPCION ALMACEN'] || '',
                'FECHA PREPARADO': x['FECHA PREPARADO ALMACEN'] ? formatearSoloFecha(x['FECHA PREPARADO ALMACEN']) : '',
                'HORA PREPARADO': x['HORA PREPARADO ALMACEN'] || '',
                'USUARIO PREPARADO': x['USUARIO PREPARADO'] ? obtenerNombreUsuario(x['USUARIO PREPARADO']) : '',
                'FECHA EMBALADO': x['FECHA EMBALADO ALMACEN'] ? formatearSoloFecha(x['FECHA EMBALADO ALMACEN']) : '',
                'HORA EMBALADO': x['HORA EMBALADO ALMACEN'] || '',
                'USUARIO EMBALADO': x['USUARIO EMBALADO'] ? obtenerNombreUsuario(x['USUARIO EMBALADO']) : '',
                'ANTIGÜEDAD (horas)': x.sinPreparar ? Math.round(x.horasDigitacion) : 'Preparado'
            }));
            try {
                const ws = XLSX.utils.json_to_sheet(d); const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Pendientes');
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a'); l.href = URL.createObjectURL(blob); l.download = 'Pendientes_Ordenado.xlsx';
                document.body.appendChild(l); l.click(); document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert('✅ Exportado');
            } catch (e) { alert('❌ ' + e.message); }
        }

        // ============ NAVEGACIÓN ============
        function cambiarPestana(pestana) {
            document.querySelectorAll('.pestana').forEach(el => el.classList.add('hidden'));
            document.getElementById(`pestana-${pestana}`).classList.remove('hidden');
            const btns = document.querySelectorAll('.tab-btn');
            btns.forEach(b => b.classList.remove('active', 'bg-blue-600', 'text-white'));
            const aBtn = document.getElementById(`btn-tab-${pestana}`);
            if (aBtn) aBtn.classList.add('active', 'bg-blue-600', 'text-white');
            if (pestana === 'tabla') renderTablaGrid();
            if (pestana === 'seguimiento') setTimeout(renderMapaSeguimiento, 200);
            if (pestana === 'entregas') { actualizarDashboardEntregas(); setTimeout(renderMapaEntregas, 200); }
            if (pestana === 'dashboard') setTimeout(() => renderMapaDashboard(lastDepMapGlobal), 200);
        }

        // ============ INICIALIZACIÓN ============
        document.addEventListener('DOMContentLoaded', function() {
            inicializarFechasAvanceHoras();
            const hoy = new Date(), h7 = new Date();
            h7.setDate(hoy.getDate() - 7);
            document.getElementById('prodFechaInicio').value = formatearFechaInput(h7);
            document.getElementById('prodFechaFin').value = formatearFechaInput(hoy);
            renderProductividadPicking();
            const w = document.getElementById('tablaSeguimientoWrapper');
            if (w) {
                w.addEventListener('wheel', function(e) {
                    if (e.deltaY !== 0) { e.preventDefault(); this.scrollLeft += e.deltaY * 0.8; }
                }, { passive: false });
            }
            actualizarBadgePendientesOrdenado();
            toggleFechasAvanceHoras();

            // Cargar feriados guardados
            try {
                const saved = localStorage.getItem('dimexa_feriados_trab');
                if (saved) HORARIO_LABORAL.feriadosTrabajados = JSON.parse(saved);
            } catch (e) {}
            actualizarBadgeFeriados();
        });

        const onResizeDebounced = debounce(function() {
            if (lastDepMapGlobal) renderMapaDashboard(lastDepMapGlobal);
            const pS = document.getElementById('pestana-seguimiento');
            if (!pS.classList.contains('hidden')) renderMapaSeguimiento();
            const pE = document.getElementById('pestana-entregas');
            if (!pE.classList.contains('hidden')) renderMapaEntregas(seguimientoData);
        }, 250);
        window.addEventListener('resize', onResizeDebounced);

        // ============ INDICADORES AVANZADOS ============
        function inicializarFechasIndAv() {
            const fi = document.getElementById('indAvFechaInicio');
            const ff = document.getElementById('indAvFechaFin');
            if (!fi || !ff) return;
            if (!fi.value || !ff.value) {
                const fechasP = Object.keys(dailyPickingUsersMap).concat(Object.keys(dailyPackingUsersMap)).sort();
                if (fechasP.length > 0) {
                    fi.value = fechasP[0];
                    ff.value = fechasP[fechasP.length - 1];
                } else {
                    const hoy = new Date();
                    const hace30 = new Date();
                    hace30.setDate(hoy.getDate() - 30);
                    fi.value = formatearFechaInput(hace30);
                    ff.value = formatearFechaInput(hoy);
                }
            }
        }

        function resetRangoIndAv() {
            const fechasP = Object.keys(dailyPickingUsersMap).concat(Object.keys(dailyPackingUsersMap)).sort();
            if (fechasP.length > 0) {
                document.getElementById('indAvFechaInicio').value = fechasP[0];
                document.getElementById('indAvFechaFin').value = fechasP[fechasP.length - 1];
            } else {
                document.getElementById('indAvFechaInicio').value = '';
                document.getElementById('indAvFechaFin').value = '';
            }
            renderIndicadoresAvanzados();
        }

        function obtenerRangoIndAv() {
            const fi = document.getElementById('indAvFechaInicio').value;
            const ff = document.getElementById('indAvFechaFin').value;
            return {
                inicio: fi,
                fin: ff,
                label: fi && ff ? `${fi} → ${ff}` : 'Sin filtro'
            };
        }

        function abrirModalIndicadoresAvanzados() {
            document.getElementById('modalIndicadoresAvanzados').classList.remove('hidden');
            inicializarFechasIndAv();
            renderIndicadoresAvanzados();
        }

        function cerrarModalIndicadoresAvanzados() {
            document.getElementById('modalIndicadoresAvanzados').classList.add('hidden');
            if (chartIndAvTiemposInst) { chartIndAvTiemposInst.destroy(); chartIndAvTiemposInst = null; }
        }

        function renderIndicadoresAvanzados() {
            if (!rawPedidosData || rawPedidosData.length === 0) {
                document.getElementById('indAvInfo').innerText = 'Sin datos cargados';
                return;
            }
            const rango = obtenerRangoIndAv();
            const depF = document.getElementById('fDepartamento').value;
            const datos = filtrarPedidosValidos(rawPedidosData);
            const ahora = new Date();

            const cDigF = buscarPrimeraColumna(['FECHA','DIGIT'], ['IMPRES','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cImpF = buscarPrimeraColumna(['FECHA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH','ANUL']);
            const cImpH = buscarPrimeraColumna(['HORA','IMPRES'], ['DIGIT','RECEP','PREPAR','EMBAL','DESPACH']);
            const cRecF = buscarPrimeraColumna(['FECHA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH','ANUL']);
            const cRecH = buscarPrimeraColumna(['HORA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH']);
            const cPreF = buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']);
            const cPreH = buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']);
            const cEmbF = buscarPrimeraColumna(['FECHA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH','ANUL']);
            const cEmbH = buscarPrimeraColumna(['HORA','EMBAL'], ['DIGIT','IMPRES','RECEP','PREPAR','DESPACH']);
            const cDesF = buscarPrimeraColumna(['FECHA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL','ANUL']);
            const cDesH = buscarPrimeraColumna(['HORA','DESPACH'], ['DIGIT','IMPRES','RECEP','PREPAR','EMBAL']);

            function enRango(fecha) {
                if (!fecha) return false;
                const d = new Date(fecha);
                if (isNaN(d.getTime())) return false;
                if (rango.inicio) { const ini = new Date(rango.inicio + 'T00:00:00'); if (d < ini) return false; }
                if (rango.fin) { const fin = new Date(rango.fin + 'T23:59:59.999'); if (d > fin) return false; }
                return true;
            }

            const datosFiltrados = datos.filter(row => {
                const dV = getString(row, ['UBIG DEPARTAMENTO','DEPARTAMENTO']) || 'DESCONOCIDO';
                if (depF !== 'TODOS' && dV !== depF) return false;
                const dF = cDigF ? normalizarFecha(row[cDigF]) : null;
                if (!dF) return false;
                return enRango(dF);
            });

            let sumDI = 0, cntDI = 0, sumIR = 0, cntIR = 0, sumRP = 0, cntRP = 0, sumPE = 0, cntPE = 0, sumED = 0, cntED = 0;
            const minsEntre = (a, b) => {
                if (!a || !b) return null;
                const d = minutosLaborales(a, b);
                return (d !== null && d >= 0 && d <= 10080) ? d : null;
            };

            datosFiltrados.forEach(row => {
                const dF = cDigF ? normalizarFecha(row[cDigF]) : null;
                const dI = cImpF ? combinarFechaHora(row[cImpF], cImpH ? row[cImpH] : null) : null;
                const dR = cRecF ? combinarFechaHora(row[cRecF], cRecH ? row[cRecH] : null) : null;
                const dP = cPreF ? combinarFechaHora(row[cPreF], cPreH ? row[cPreH] : null) : null;
                const dE = cEmbF ? combinarFechaHora(row[cEmbF], cEmbH ? row[cEmbH] : null) : null;
                const dD = cDesF ? combinarFechaHora(row[cDesF], cDesH ? row[cDesH] : null) : null;
                const m1 = minsEntre(dF, dI); if (m1 !== null) { sumDI += m1; cntDI++; }
                const m2 = minsEntre(dI, dR); if (m2 !== null) { sumIR += m2; cntIR++; }
                const m3 = minsEntre(dR, dP); if (m3 !== null) { sumRP += m3; cntRP++; }
                const m4 = minsEntre(dP, dE); if (m4 !== null) { sumPE += m4; cntPE++; }
                const m5 = minsEntre(dE, dD); if (m5 !== null) { sumED += m5; cntED++; }
            });

            const promedios = {
                'Digitación → Impresión': cntDI > 0 ? sumDI / cntDI : 0,
                'Impresión → Recepción': cntIR > 0 ? sumIR / cntIR : 0,
                'Recepción → Preparado': cntRP > 0 ? sumRP / cntRP : 0,
                'Preparado → Embalado': cntPE > 0 ? sumPE / cntPE : 0,
                'Embalado → Despacho': cntED > 0 ? sumED / cntED : 0
            };

            const entrada = Object.entries(promedios).sort((a, b) => b[1] - a[1]);
            const cuelloEtapa = entrada[0][0], cuelloVal = entrada[0][1];
            const segunda = entrada[1] ? entrada[1][0] : '—';
            const segVal = entrada[1] ? entrada[1][1] : 0;

            document.getElementById('indAvCuelloEtapa').innerText = cuelloEtapa;
            document.getElementById('indAvCuelloValor').innerText = formatearHorasMinutos(cuelloVal) + ' promedio';
            document.getElementById('indAvCuello2').innerText = `${segunda} (${formatearHorasMinutos(segVal)})`;

            let enRiesgo = 0, criticos = 0, enProceso = 0;
            function obtenerFechaUltimaEtapa(row) {
                const dR = cRecF ? combinarFechaHora(row[cRecF], cRecH ? row[cRecH] : null) : null;
                const dP = cPreF ? combinarFechaHora(row[cPreF], cPreH ? row[cPreH] : null) : null;
                const dE = cEmbF ? combinarFechaHora(row[cEmbF], cEmbH ? row[cEmbH] : null) : null;
                const dD = cDesF ? combinarFechaHora(row[cDesF], cDesH ? row[cDesH] : null) : null;
                const dI = cImpF ? combinarFechaHora(row[cImpF], cImpH ? row[cImpH] : null) : null;
                const dF = cDigF ? normalizarFecha(row[cDigF]) : null;
                const fechas = [dD, dE, dP, dR, dI, dF].filter(f => f instanceof Date && !isNaN(f.getTime()));
                if (fechas.length === 0) return null;
                return new Date(Math.max(...fechas.map(f => f.getTime())));
            }
            datosFiltrados.forEach(row => {
                const sv = getString(row, ['SITUACION']).toUpperCase();
                if (sv.includes('DESPACHADO') || sv.includes('ENTREGADO') || sv.includes('ANULAD') || sv.includes('CANCELAD')) return;
                const fUltima = obtenerFechaUltimaEtapa(row);
                if (!fUltima) return;
                enProceso++;
                const h = (ahora - fUltima) / 3600000;
                if (h < 0) return;
                if (h > 48) criticos++;
                else if (h > 24) enRiesgo++;
            });
            document.getElementById('indAvRiesgo').innerText = fmtNum(enRiesgo);
            document.getElementById('indAvCriticos').innerText = fmtNum(criticos);
            document.getElementById('indAvProceso').innerText = fmtNum(enProceso);

            const totalPedidos = totalPedidosCargados || rawPedidosData.length;
            const pedidosAnulados = Math.max(0, totalPedidos - rawPedidosData.length);
            let pedidosAtendidos = 0, pedidosPorDespachar = 0, pedidosEnProceso = 0;
            datosFiltrados.forEach(row => {
                const sv = getString(row, ['SITUACION']).toUpperCase();
                if (sv.includes('ANULAD') || sv.includes('CANCELAD')) return;
                if (sv.includes('DESPACHADO') || sv.includes('ENTREGADO')) pedidosAtendidos++;
                else if (sv.includes('EMBALADO')) pedidosPorDespachar++;
                else pedidosEnProceso++;
            });
            document.getElementById('indAvTotal').innerText = fmtNum(datosFiltrados.length);
            document.getElementById('indAvAtendidos').innerText = fmtNum(pedidosAtendidos);
            document.getElementById('indAvPorDespachar').innerText = fmtNum(pedidosPorDespachar);
            document.getElementById('indAvEnProceso').innerText = fmtNum(pedidosEnProceso);
            document.getElementById('indAvAnulados').innerText = fmtNum(pedidosAnulados);

            renderChartIndAvTiempos(promedios);
            renderIndAvRanking(rango);

            const alertas = [];
            const tasaAnul = totalPedidos > 0 ? (pedidosAnulados / totalPedidos) * 100 : 0;
            if (tasaAnul > 5) alertas.push(`🚫 Tasa de anulación alta: ${fmtPct(tasaAnul, 1)} (${fmtNum(pedidosAnulados)} pedidos)`);
            if (criticos > 0) alertas.push(`🚨 ${fmtNum(criticos)} pedidos llevan más de 48h sin despacharse (CRÍTICO)`);
            if (enRiesgo > 0) alertas.push(`⚠️ ${fmtNum(enRiesgo)} pedidos llevan más de 24h sin avanzar`);
            if (cuelloVal > 120) alertas.push(`⏱️ Cuello de botella en "${cuelloEtapa}" (${formatearHorasMinutos(cuelloVal)})`);
            const panel = document.getElementById('indAvPanelAlertas');
            if (panel) {
                if (alertas.length > 0) {
                    document.getElementById('indAvListaAlertas').innerHTML = alertas.map(a => `<li>${a}</li>`).join('');
                    panel.classList.remove('hidden');
                } else panel.classList.add('hidden');
            }
            document.getElementById('indAvTitleSub').innerText = `${rango.label} | Departamento: ${depF === 'TODOS' ? 'Todos' : depF}`;
            document.getElementById('indAvInfo').innerText = `${fmtNum(datosFiltrados.length)} pedidos analizados`;
        }

        function renderChartIndAvTiempos(promedios) {
            const canvas = document.getElementById('chartIndAvTiempos');
            if (!canvas) return;
            if (chartIndAvTiemposInst) { chartIndAvTiemposInst.destroy(); chartIndAvTiemposInst = null; }
            const entries = Object.entries(promedios).sort((a, b) => b[1] - a[1]);
            const labels = entries.map(e => e[0]);
            const datos = entries.map(e => e[1]);
            const colores = datos.map((v, i) => i === 0 ? '#ef4444' : (i === 1 ? '#f59e0b' : '#10b981'));
            chartIndAvTiemposInst = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: { labels, datasets: [{ label: 'Minutos', data: datos, backgroundColor: colores, borderColor: colores, borderWidth: 1, borderRadius: 6 }] },
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, layout: { padding: { right: 70 } }, plugins: { legend: { display: false }, datalabels: { display: true, color: '#1e293b', font: { size: 11, weight: 'bold' }, anchor: 'end', align: 'end', offset: 6, backgroundColor: 'rgba(255,255,255,0.9)', borderRadius: 4, padding: { top: 2, bottom: 2, left: 6, right: 6 }, formatter: v => { if (v === 0) return '—'; const h = Math.floor(v/60), m = Math.round(v%60); return h > 0 ? `${h}h ${m}m` : `${m}m`; } } }, scales: { x: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { font: { size: 9 }, callback: v => { const h = Math.floor(v/60), m = Math.round(v%60); return h > 0 ? `${h}h` : `${m}m`; } } }, y: { grid: { display: false }, ticks: { font: { size: 10, weight: 'bold' }, color: '#475569' } } } }
            });
        }

        function renderIndAvRanking(rango) {
    const tipo = document.getElementById('indAvTipoRank').value;
    const met = document.getElementById('indAvMetricaRank').value;
    const depF = document.getElementById('fDepartamento').value;
    let fi = rango.inicio, ff = rango.fin;
    const fechasP = Object.keys(dailyPickingUsersMap).concat(Object.keys(dailyPackingUsersMap)).sort();
    if (fechasP.length > 0) {
        if (!fi || fi < fechasP[0]) fi = fechasP[0];
        if (!ff || ff > fechasP[fechasP.length - 1]) ff = fechasP[fechasP.length - 1];
    }
    
    const datos = obtenerDatosProductividadRango(tipo, fi, ff, depF);
    if (!datos || datos.length === 0) {
        document.getElementById('indAvTop5').innerHTML = '<p class="text-[10px] text-slate-400 text-center py-4">Sin datos en el rango</p>';
        document.getElementById('indAvBottom5').innerHTML = '<p class="text-[10px] text-slate-400 text-center py-4">Sin datos en el rango</p>';
        return;
    }

    let ordenados;
    if (met === 'leadTime') ordenados = datos.map(u => ({ ...u, val: u.leadTime || 0 })).filter(u => u.val > 0).sort((a, b) => a.val - b.val);
    else if (met === 'horasTrabajadas') ordenados = datos.map(u => ({ ...u, val: u.horasTrabajadas || 0 })).filter(u => u.val > 0).sort((a, b) => b.val - a.val);
    else ordenados = datos.map(u => ({ ...u, val: u[met] || 0 })).sort((a, b) => b.val - a.val);

    if (ordenados.length === 0) {
        document.getElementById('indAvTop5').innerHTML = '<p class="text-[10px] text-slate-400 text-center py-4">Sin datos para esta métrica</p>';
        document.getElementById('indAvBottom5').innerHTML = '<p class="text-[10px] text-slate-400 text-center py-4">Sin datos para esta métrica</p>';
        return;
    }

    const total = ordenados.reduce((s, u) => s + u.val, 0);
    const prom = total / ordenados.length;

    // --- NUEVA LÓGICA DE FILTRADO ---
    let top5, bottom5;
    
    if (met === 'leadTime') {
        top5 = ordenados.slice(0, 5);
        const mayoresTiempos = ordenados.filter(u => u.val > prom && u.val > 0).sort((a, b) => b.val - a.val);
        bottom5 = mayoresTiempos.slice(0, 5);
    } else {
        const mejores = ordenados.filter(u => u.val >= prom);
        top5 = mejores.slice(0, 5);
        if (top5.length === 0) top5 = ordenados.slice(0, 5);

        const peores = ordenados.filter(u => u.val < prom).sort((a, b) => a.val - b.val);
        bottom5 = peores.slice(0, 5);
    }

    const maxValTop = top5[0]?.val || 1;
    const maxValBottom = bottom5.length > 0 ? bottom5[bottom5.length-1]?.val || 1 : 1;

    function formatearValor(v) {
        if (met === 'leadTime') return formatearHorasMinutos(v);
        if (met === 'horasTrabajadas') { const h = Math.floor(v / 60); const m = Math.round(v % 60); return `${h}h ${m}m`; }
        return fmtNum(v);
    }

    function renderItem(u, idx, esTop) {
        const foto = obtenerFotoUsuario(u.id, u.nombre);
        const color = esTop ? '#10b981' : '#ef4444';
        const base = esTop ? maxValTop : maxValBottom;
        const pct = base > 0 ? (u.val / base) * 100 : 0;
        
        const vs = prom > 0 ? ((u.val - prom) / prom) * 100 : 0;
        const vsTxt = vs >= 0 ? `+${fmtDec(vs, 0)}%` : `${fmtDec(vs, 0)}%`;
        const vsColor = vs >= 0 ? 'text-emerald-700' : 'text-red-700';

        return `<div class="flex items-center gap-1.5 p-1 rounded hover:bg-white/60">
            <span class="text-[11px] font-black w-5 text-center flex-shrink-0 ${esTop ? 'text-emerald-700' : 'text-red-700'}">${idx + 1}</span>
            <img src="${foto}" class="w-6 h-6 rounded-full object-cover border border-white flex-shrink-0">
            <div class="flex-1 min-w-0">
                <p class="text-[10px] font-bold text-slate-700 truncate" title="${u.nombre}">${u.nombre}</p>
                <div class="flex items-center gap-1 mt-0.5">
                    <div class="flex-1 h-1 bg-slate-200 rounded-full overflow-hidden">
                        <div class="h-full rounded-full" style="width: ${Math.min(pct, 100)}%; background: ${color};"></div>
                    </div>
                    <span class="text-[9px] font-black text-slate-700 whitespace-nowrap">${formatearValor(u.val)}</span>
                </div>
            </div>
            <span class="text-[8px] font-bold ${vsColor} flex-shrink-0">${vsTxt}</span>
        </div>`;
    }

    document.getElementById('indAvTop5').innerHTML = top5.map((u, i) => renderItem(u, i, true)).join('');
    document.getElementById('indAvBottom5').innerHTML = bottom5.length > 0 
        ? bottom5.map((u, i) => renderItem(u, i, false)).join('') 
        : '<p class="text-[10px] text-slate-400 text-center py-4">Nadie está por debajo del promedio</p>';
}

        function exportarIndicadoresAvanzados() {
            if (typeof XLSX === 'undefined') { alert('❌ Error: XLSX no cargado'); return; }
            const rango = obtenerRangoIndAv();
            const tipo = document.getElementById('indAvTipoRank').value;
            const met = document.getElementById('indAvMetricaRank').value;
            const depF = document.getElementById('fDepartamento').value;
            const datos = obtenerDatosProductividadRango(tipo, rango.inicio, rango.fin, depF);
            if (!datos || datos.length === 0) { alert(`⚠️ No hay colaboradores en el rango seleccionado.`); return; }
            let ordenados;
            if (met === 'leadTime') ordenados = datos.map(u => ({ ...u, val: u.leadTime || 0 })).filter(u => u.val > 0).sort((a, b) => a.val - b.val);
            else if (met === 'horasTrabajadas') ordenados = datos.map(u => ({ ...u, val: u.horasTrabajadas || 0 })).filter(u => u.val > 0).sort((a, b) => b.val - a.val);
            else ordenados = datos.map(u => ({ ...u, val: u[met] || 0 })).sort((a, b) => b.val - a.val);
            const total = ordenados.reduce((s, u) => s + u.val, 0);
            function formatearMetrica(v) {
                if (met === 'leadTime') return formatearHorasMinutos(v);
                if (met === 'horasTrabajadas') { const h = Math.floor(v / 60); const m = Math.round(v % 60); return `${h}h ${m}m`; }
                return v;
            }
            const dataExport = ordenados.map((u, i) => ({
                '#': i + 1,
                'Colaborador': u.nombre,
                'Tipo': tipo === 'picking' ? 'Picking' : 'Packing',
                'Métrica': met === 'pedidos' ? 'Pedidos' : (met === 'sku' ? 'SKUs' : (met === 'cantidad' ? 'Cantidad' : (met === 'leadTime' ? 'Lead Time Promedio' : 'Horas Trabajadas'))),
                'Valor': met === 'leadTime' || met === 'horasTrabajadas' ? formatearMetrica(u.val) : u.val,
                'Minutos (raw)': met === 'leadTime' || met === 'horasTrabajadas' ? Math.round(u.val) : '',
                '% Aporte': total > 0 ? fmtDec((u.val / total) * 100, 2) + '%' : '0%'
            }));
            try {
                const ws = XLSX.utils.json_to_sheet(dataExport);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Ranking');
                const wbout = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
                const blob = new Blob([wbout], { type: 'application/octet-stream' });
                const l = document.createElement('a');
                l.href = URL.createObjectURL(blob);
                const fi = rango.inicio || 'inicio', ff = rango.fin || 'fin';
                l.download = `Ranking_${tipo}_${met}_${fi}_${ff}.xlsx`;
                document.body.appendChild(l);
                l.click();
                document.body.removeChild(l);
                setTimeout(() => URL.revokeObjectURL(l.href), 100);
                alert(`✅ Exportado: ${fmtNum(ordenados.length)} colaboradores`);
            } catch (e) {
                alert('❌ Error al exportar: ' + e.message);
            }
        }
     // ============================================================
// ============ SISTEMA DE ALERTAS DIMEXA =====================
// ============================================================

const CONFIG_ALERTAS = {
    horasRecepcionado: 8,
    horasPreparado: 6,
    umbralProductividad: 50,
    minPedidosEval: 5,
    diasVentana: 7,
    mostrarToast: true
};

let alertasActivas = [];
let tabAlertasActual = 'todas';
let bannerSilenciadoHasta = 0;
let intervalAlertas = null;
let audioCtxAlertas = null;

// ---------- TOAST Y SONIDO ----------
function toast(mensaje, tipo = 'info', duracion = 4000, titulo = null) {
    const cont = document.getElementById('toastContainer');
    if (!cont) return;
    const iconos = { success:'✅', error:'❌', warning:'⚠️', info:'ℹ️', critical:'🚨' };
    const el = document.createElement('div');
    el.className = `toast-item toast-${tipo}`;
    el.innerHTML = `
        <div class="toast-icon">${iconos[tipo] || 'ℹ️'}</div>
        <div class="toast-body">
            ${titulo ? `<div class="toast-title">${titulo}</div>` : ''}
            <div class="toast-msg">${mensaje}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">✕</button>
    `;
    cont.appendChild(el);
    requestAnimationFrame(() => el.classList.add('show'));
    setTimeout(() => {
        el.classList.remove('show');
        setTimeout(() => el.remove(), 350);
    }, duracion);
}

function reproducirBeep() {
    try {
        if (!audioCtxAlertas) audioCtxAlertas = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtxAlertas.createOscillator();
        const gain = audioCtxAlertas.createGain();
        osc.connect(gain); gain.connect(audioCtxAlertas.destination);
        osc.frequency.value = 880; osc.type = 'sine';
        gain.gain.setValueAtTime(0.15, audioCtxAlertas.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtxAlertas.currentTime + 0.3);
        osc.start(); osc.stop(audioCtxAlertas.currentTime + 0.3);
    } catch (e) {}
}

// ---------- LÓGICA DE ANÁLISIS ----------
function horasDesde(fechaInicio) {
    if (!fechaInicio) return 0;
    const ahora = new Date();
    const min = minutosLaborales(fechaInicio, ahora);
    return min / 60;
}

function analizarPedidosEstancados() {
    if (!rawPedidosData || rawPedidosData.length === 0) return [];
    const datos = filtrarPedidosValidos(rawPedidosData);
    const alertas = [];

    const cRecF = buscarPrimeraColumna(['FECHA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH','ANUL']);
    const cRecH = buscarPrimeraColumna(['HORA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH']);
    const cPreF = buscarPrimeraColumna(['FECHA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH','ANUL']);
    const cPreH = buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']);

    const etapas = {
        RECEPCIONADO: { umbral: CONFIG_ALERTAS.horasRecepcionado, pedidos: [], colF: cRecF, colH: cRecH, titulo: '📥 Recepcionado sin preparar', proximo: 'PREPARADO' },
        PREPARADO:    { umbral: CONFIG_ALERTAS.horasPreparado,    pedidos: [], colF: cPreF, colH: cPreH, titulo: '📋 Preparado sin embalar', proximo: 'EMBALADO' }
    };

    datos.forEach(row => {
        const sit = getString(row, ['SITUACION']).toUpperCase().trim();
        if (sit.includes('DESPACHADO') || sit.includes('ENTREGADO') || sit.includes('ANULAD') || sit.includes('EMBALADO')) return;

        let etapaActual = null;
        if (sit.includes('PREPARADO')) etapaActual = 'PREPARADO';
        else if (sit.includes('RECEPCIONADO')) etapaActual = 'RECEPCIONADO';
        if (!etapaActual) return;

        const cfg = etapas[etapaActual];
        if (!cfg.colF) return;

        const fEtapa = combinarFechaHora(row[cfg.colF], cfg.colH ? row[cfg.colH] : null);
        if (!fEtapa || isNaN(fEtapa.getTime())) return;

        const horasEnEtapa = horasDesde(fEtapa);
        if (horasEnEtapa >= cfg.umbral) {
            cfg.pedidos.push({
                row, horas: horasEnEtapa, factura: getString(row, ['NUMERO FACT.']),
                cliente: getString(row, ['CLIENTE']), regsalida: getString(row, ['REGSALIDA'])
            });
        }
    });

    Object.keys(etapas).forEach(etapa => {
        const cfg = etapas[etapa];
        if (cfg.pedidos.length === 0) return;
        const criticos = cfg.pedidos.filter(p => p.horas >= cfg.umbral * 2).length;
       const nivel = criticos > 0 ? 'alto' : 'medio';

        alertas.push({
            id: `estancado-${etapa}`, categoria: 'pedidos', nivel, titulo: cfg.titulo,
            mensaje: `${cfg.pedidos.length} pedido(s) llevan +${cfg.umbral}h en "${etapa}"${criticos > 0 ? ` · ${criticos} críticos` : ''}`,
            detalle: `Etapa actual: ${etapa}`,
            icono: etapa === 'RECEPCIONADO' ? '📥' : '📋',
            timestamp: new Date(), data: { etapa, pedidos: cfg.pedidos, umbral: cfg.umbral }
        });
    });
    return alertas;
}

       function analizarPersonalBajaProductividad() {
    const alertas = [];
    
    // Si hay fechas en el dashboard, usar esas. Si no, usar la ventana por defecto
    let fIni = document.getElementById('fInicio')?.value;
    let fFin = document.getElementById('fFin')?.value;
    
    if (!fIni || !fFin) {
        const hoy = new Date();
        const haceNDias = new Date(); haceNDias.setDate(hoy.getDate() - CONFIG_ALERTAS.diasVentana);
        fIni = formatearFechaInput(haceNDias);
        fFin = formatearFechaInput(hoy);
    }

    const depF = document.getElementById('fDepartamento')?.value || 'TODOS';

    ['picking', 'packing'].forEach(tipo => {
        const datos = obtenerDatosProductividadRango(tipo, fIni, fFin, depF);
        if (!datos || datos.length === 0) return;

        // Solo evaluamos a quienes superan el mínimo de pedidos
        const evaluables = datos.filter(u => u.pedidos >= CONFIG_ALERTAS.minPedidosEval);
        if (evaluables.length < 2) return;

        // Calcular promedios del equipo
        const promPedidos = evaluables.reduce((s,u) => s + u.pedidos, 0) / evaluables.length;
        const promSku = evaluables.reduce((s,u) => s + u.sku, 0) / evaluables.length;
        const promCant = evaluables.reduce((s,u) => s + u.cantidad, 0) / evaluables.length;
        
        // Calcular promedio de Lead Time (solo de quienes tienen datos > 0)
        const conLT = evaluables.filter(u => u.leadTime > 0);
        const promLT = conLT.length > 0 ? conLT.reduce((s,u) => s + u.leadTime, 0) / conLT.length : 0;

        const umbral = CONFIG_ALERTAS.umbralProductividad / 100;
        const bajos = [];

        // Evaluar a cada colaborador
        evaluables.forEach(u => {
            const pctPedidos = promPedidos > 0 ? u.pedidos / promPedidos : 1;
            const pctSku = promSku > 0 ? u.sku / promSku : 1;
            const pctCant = promCant > 0 ? u.cantidad / promCant : 1;
            
            // Si está por debajo del umbral en CUALQUIERA de las métricas, entra en alerta
            if (pctPedidos < umbral || pctSku < umbral || pctCant < umbral) {
                                //  obtener el nombre real usando el ID
                const nombreReal = obtenerNombreUsuario(u.id) !== u.id ? obtenerNombreUsuario(u.id) : (u.nombre || u.id || 'DESCONOCIDO');

                bajos.push({
                    nombre: nombreReal, 
                    pedidos: u.pedidos,  
                    sku: u.sku, 
                    cantidad: u.cantidad,
                    leadTime: u.leadTime, 
                    foto: obtenerFotoUsuario(u.id, u.nombre)
                });
            }
        });

        if (bajos.length > 0) {
            bajos.sort((a,b) => a.pedidos - b.pedidos);
            
            alertas.push({
                id: `baja-prod-${tipo}`, 
                categoria: 'personal', 
                nivel: 'medio',
                titulo: `👥 Baja productividad en ${tipo === 'picking' ? 'Picking' : 'Packing'}`,
                mensaje: `${bajos.length} colaborador(es) por debajo del ${CONFIG_ALERTAS.umbralProductividad}% del promedio`,
                detalle: `Ventana: ${fIni} → ${fFin}`,
                icono: '👥', 
                timestamp: new Date(), 
                data: { 
                    tipo, 
                    bajos, 
                    promedios: { pedidos: promPedidos, sku: promSku, cantidad: promCant, leadTime: promLT } 
                }
            });
        }
    });
    return alertas;
}

function ejecutarAnalisisAlertas(silencioso = false) {
    if (!rawPedidosData || rawPedidosData.length === 0) {
        alertasActivas = []; actualizarUIAlertas(); return;
    }
    const antesIds = new Set(alertasActivas.map(a => a.id));
    const nuevas = [...analizarPedidosEstancados(), ...analizarPersonalBajaProductividad()];
    alertasActivas = nuevas;

    if (!silencioso && CONFIG_ALERTAS.mostrarToast) {
        const recien = nuevas.filter(a => !antesIds.has(a.id));
       recien.slice(0, 3).forEach(a => toast(a.mensaje, a.nivel === 'ALTO' ? 'critical' : 'warning', 6000, a.titulo));
if (recien.some(a => a.nivel === 'ALTO')) reproducirBeep();
    }
    actualizarUIAlertas();
}

// ---------- UI ALERTAS ----------
function actualizarUIAlertas() {
    const total = alertasActivas.length;
    const criticas = alertasActivas.filter(a => a.nivel === 'ALTO').length;
    const pedidos = alertasActivas.filter(a => a.categoria === 'pedidos').length;
    const personal = alertasActivas.filter(a => a.categoria === 'personal').length;

    const btn = document.getElementById('btnCampanaAlertas');
    const badge = document.getElementById('badgeCampana');
    if (btn && badge) {
        if (total > 0) {
            btn.classList.add('has-alerts'); badge.style.display = 'flex';
            badge.textContent = total > 99 ? '99+' : total;
        } else { btn.classList.remove('has-alerts'); badge.style.display = 'none'; }
    }

    document.getElementById('tabCountTodas').textContent = total;
    document.getElementById('tabCountPedidos').textContent = pedidos;
    document.getElementById('tabCountPersonal').textContent = personal;

    const banner = document.getElementById('bannerAlertasCriticas');
    if (banner && Date.now() > bannerSilenciadoHasta && criticas > 0) {
        document.getElementById('bannerTitulo').textContent = `🚨 ${criticas} alerta(s) crítica(s)`;
        document.getElementById('bannerDetail').textContent = `Revisa el panel para actuar de inmediato`;
        banner.classList.add('visible');
    } else if (banner) { banner.classList.remove('visible'); }

    renderPanelAlertas();
}

function renderPanelAlertas() {
    const body = document.getElementById('panelAlertasBody'); if (!body) return;
    let lista = alertasActivas;
    if (tabAlertasActual === 'pedidos') lista = lista.filter(a => a.categoria === 'pedidos');
    else if (tabAlertasActual === 'personal') lista = lista.filter(a => a.categoria === 'personal');
    const ordenNivel = { alto: 0, critico: 0, medio: 1, bajo: 2 };
lista = [...lista].sort((a, b) => {
    const na = ordenNivel[String(a.nivel).toLowerCase()] ?? 2;
    const nb = ordenNivel[String(b.nivel).toLowerCase()] ?? 2;
    return na - nb;
});

    if (lista.length === 0) {
        body.innerHTML = `<div class="panel-empty"><div class="panel-empty-icon">✅</div><div class="panel-empty-text">Todo en orden</div></div>`;
        return;
    }

    body.innerHTML = lista.map((a) => `
    <div class="alert-item nivel-${String(a.nivel).toLowerCase()}" onclick="abrirDetalleAlerta('${a.id}')">
            <div class="alert-item-header">
                <div class="alert-item-title">${a.icono} ${a.titulo}</div>
            </div>
            <div class="alert-item-msg">${a.mensaje}<br><small style="color:#94a3b8">${a.detalle}</small></div>
            <span class="alert-item-badge badge-${String(a.nivel).toLowerCase()}">${String(a.nivel).toUpperCase() === 'CRITICO' ? 'ALTO' : String(a.nivel).toUpperCase()}</span>
        </div>
    `).join('');
}

function abrirDetalleAlerta(id) {
    const alerta = alertasActivas.find(a => a.id === id); if (!alerta) return;
    
    if (alerta.categoria === 'pedidos') {
        const pedidos = alerta.data.pedidos;
        
        // Buscamos qué columna de hora corresponde a esta etapa
        let cH = '';
        if (alerta.data.etapa === 'RECEPCIONADO') cH = buscarPrimeraColumna(['HORA','RECEP'], ['DIGIT','IMPRES','PREPAR','EMBAL','DESPACH']);
        else if (alerta.data.etapa === 'PREPARADO') cH = buscarPrimeraColumna(['HORA','PREPAR'], ['DIGIT','IMPRES','RECEP','EMBAL','DESPACH']);

        mostrarModalConDatos(alerta.titulo, alerta.detalle, pedidos.map(p => p.row), { colHoraContexto: cH });
        
        // Forzamos a que el modal se abra en modo "Detalle" en lugar de "Resumen por Fecha"
        setTimeout(() => {
            document.getElementById('modalResumenSelect').value = 'detalle';
            modalModoResumen = 'detalle';
            actualizarModalSegunResumen();
        }, 50);
        
    } 
    else if (alerta.categoria === 'personal') {
        const bajos = alerta.data.bajos;
        document.getElementById('modalTitulo').innerText = alerta.titulo;
        document.getElementById('modalSubtitulo').innerText = alerta.detalle;
        document.getElementById('inputBuscarModal').style.display = 'none';
        document.getElementById('modalResumenSelect').style.display = 'none';
        const b = document.getElementById('modalInfoBadge'); if (b) { b.classList.add('hidden'); }
        
        let hh = `<tr>
            <th class="p-2 border-r text-left">Colaborador</th>
            <th class="p-2 border-r text-center">Pedidos</th>
            <th class="p-2 border-r text-center">SKUs</th>
            <th class="p-2 border-r text-center">Unidades</th>
            <th class="p-2 border-r text-right">Lead Time</th>
        </tr>`;
        
                let fh = bajos.map(u => `
            <tr class="border-b hover:bg-slate-50">
                <td class="p-2 border-r">
                    <div class="flex items-center gap-2">
                        <img src="${u.foto}" class="w-6 h-6 rounded-full object-cover border border-slate-200 flex-shrink-0"> 
                        <span class="font-bold text-slate-800">${u.nombre}</span>
                    </div>
                </td>
                <td class="p-2 border-r text-center font-bold text-red-600">${fmtNum(u.pedidos)}</td>
                <td class="p-2 border-r text-center">${fmtNum(u.sku)}</td>
                <td class="p-2 border-r text-center">${fmtNum(u.cantidad)}</td>
                <td class="p-2 border-r text-right font-semibold text-indigo-600">${formatearHorasMinutos(u.leadTime)}</td>
            </tr>
        `).join('');
        if (alerta.data.promedios) {
            const p = alerta.data.promedios;
            fh += `
            <tr class="bg-slate-100 font-bold border-t-2 border-slate-300">
                <td class="p-2 border-r text-slate-700">PROMEDIO DEL EQUIPO</td>
                <td class="p-2 border-r text-center text-slate-700">${fmtNum(Math.round(p.pedidos))}</td>
                <td class="p-2 border-r text-center text-slate-700">${fmtNum(Math.round(p.sku))}</td>
                <td class="p-2 border-r text-center text-slate-700">${fmtNum(Math.round(p.cantidad))}</td>
                <td class="p-2 border-r text-right text-slate-700">${formatearHorasMinutos(p.leadTime)}</td>
            </tr>`;
        }

        document.getElementById('modal-thead').innerHTML = hh;
        document.getElementById('modal-tbody').innerHTML = fh;
        document.getElementById('modalContadorRegistros').innerText = `${bajos.length} colaboradores en alerta`;
        document.getElementById('modalDetalle').classList.remove('hidden');
    }
}

function togglePanelAlertas() { document.getElementById('panelAlertas').classList.toggle('visible'); }
function cambiarTabAlertas(tab) {
    tabAlertasActual = tab;
    document.querySelectorAll('.panel-tab').forEach(b => b.classList.remove('active'));
    document.querySelector(`.panel-tab[data-tab="${tab}"]`).classList.add('active');
    renderPanelAlertas();
}
function silenciarBannerHasta() { bannerSilenciadoHasta = Date.now() + 15 * 60000; actualizarUIAlertas(); }

// ---------- CONFIGURACIÓN MODAL (Simple) ----------
function abrirConfigAlertas() {
    const hRec = prompt('Horas límite para "Recepcionado":', CONFIG_ALERTAS.horasRecepcionado);
    if (hRec) CONFIG_ALERTAS.horasRecepcionado = parseInt(hRec);
    const hPre = prompt('Horas límite para "Preparado":', CONFIG_ALERTAS.horasPreparado);
    if (hPre) CONFIG_ALERTAS.horasPreparado = parseInt(hPre);
    ejecutarAnalisisAlertas(true);
    toast('Configuración guardada', 'success');
}

// ---------- BUSCADOR GLOBAL Y ATAJOS ----------
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const input = document.getElementById('fSeguimientoBuscar');
        if (input) {
            cambiarPestana('seguimiento');
            input.focus();
        } else {
            toast('Carga el Excel de seguimiento para buscar allí', 'info');
        }
    }
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="modal"]').forEach(m => m.classList.add('hidden'));
        document.getElementById('panelAlertas').classList.remove('visible');
    }
});

// ---------- INICIO ----------
document.addEventListener('DOMContentLoaded', () => {
    intervalAlertas = setInterval(() => {
        if (rawPedidosData && rawPedidosData.length > 0) ejecutarAnalisisAlertas(true);
    }, 300000); // 5 min
});
        console.log('DIMEXA - Sistema cargado correctamente.');
    </script>
    <!-- CONTENEDOR DE TOASTS -->
<div id="toastContainer"></div>

<!-- PANEL DE ALERTAS -->
<div id="panelAlertas">
    <div class="panel-header">
        <h3>🔔 Centro de Alertas</h3>
        <button onclick="togglePanelAlertas()" style="background:rgba(255,255,255,0.2);border:none;color:white;width:24px;height:24px;border-radius:50%;cursor:pointer;">✕</button>
    </div>
    <div class="panel-tabs">
        <button class="panel-tab active" data-tab="todas" onclick="cambiarTabAlertas('todas')">Todas <span class="count" id="tabCountTodas">0</span></button>
        <button class="panel-tab" data-tab="pedidos" onclick="cambiarTabAlertas('pedidos')">📦 Pedidos <span class="count" id="tabCountPedidos">0</span></button>
        <button class="panel-tab" data-tab="personal" onclick="cambiarTabAlertas('personal')">👥 Personal <span class="count" id="tabCountPersonal">0</span></button>
    </div>
    <div class="panel-body" id="panelAlertasBody">
        <div class="panel-empty">
            <div class="panel-empty-icon">✅</div>
            <div class="panel-empty-text">Todo en orden</div>
        </div>
    </div>
    <div class="panel-footer">
        <button class="btn-reanalizar" onclick="ejecutarAnalisisAlertas(false)">🔄 Re-analizar</button>
        <button class="btn-config" onclick="abrirConfigAlertas()">⚙️ Configurar</button>
    </div>
</div>
</body>
</html>

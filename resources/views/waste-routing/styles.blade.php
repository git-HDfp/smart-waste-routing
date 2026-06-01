<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;overflow:hidden;background:#f0f4f8;}
#map{width:100vw;height:100vh;position:fixed;top:0;left:0;}

/* ── PANEL ── */
#panel{
  position:fixed;top:14px;left:14px;width:300px;
  background:rgba(255,255,255,0.95);
  backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
  border:1px solid rgba(255,255,255,0.9);border-radius:20px;
  padding:16px 15px 14px;box-shadow:0 8px 36px rgba(0,0,0,0.14);
  z-index:1000;max-height:calc(100vh - 28px);overflow-y:auto;
}
#panel::-webkit-scrollbar{width:3px;}
#panel::-webkit-scrollbar-thumb{background:#d1d5db;border-radius:3px;}
.p-title{font-size:14px;font-weight:700;color:#111827;display:flex;align-items:center;gap:7px;margin-bottom:2px;}
.p-sub{font-size:10px;color:#9ca3af;margin-bottom:13px;padding-bottom:11px;border-bottom:1px solid #f3f4f6;}
.lbl{font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:5px;display:block;}

/* Truck config */
.truck-cfg{display:flex;flex-direction:column;gap:6px;margin-bottom:12px;}
.truck-row{background:#f9fafb;border:1.5px solid #e5e7eb;border-radius:12px;padding:9px 11px;}
.truck-row-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;}
.truck-label{font-size:12px;font-weight:600;color:#374151;display:flex;align-items:center;gap:6px;}
.truck-color-dot{width:10px;height:10px;border-radius:50%;}
.btn-add-truck{font-size:11px;padding:5px 10px;border-radius:8px;background:#eff6ff;color:#3b82f6;border:1.5px solid #bfdbfe;cursor:pointer;font-weight:600;transition:all .15s;width:100%;margin-bottom:12px;}
.btn-add-truck:hover{background:#dbeafe;}
.btn-rm-truck{font-size:10px;padding:3px 7px;border-radius:6px;background:#fff;color:#ef4444;border:1px solid #fecaca;cursor:pointer;}
.btn-rm-truck:hover{background:#fee2e2;}
.tps-checks{display:flex;flex-direction:column;gap:3px;}
.tps-chk-item{display:flex;align-items:center;gap:7px;padding:5px 8px;border-radius:8px;border:1px solid #e5e7eb;background:#fff;cursor:pointer;font-size:11px;color:#374151;transition:all .12s;}
.tps-chk-item:hover{border-color:#93c5fd;background:#eff6ff;}
.tps-chk-item.selected{border-color:#3b82f6;background:#eff6ff;}
.tps-chk-item input{accent-color:#3b82f6;width:13px;height:13px;cursor:pointer;}
.tps-mini-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0;}

/* Speed */
.speed-wrap{background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:12px;padding:10px 12px;margin-bottom:11px;}
.speed-title{font-size:10px;font-weight:600;color:#0369a1;margin-bottom:7px;}
.speed-row{display:flex;align-items:center;gap:8px;}
.speed-row input[type=range]{flex:1;accent-color:#3b82f6;cursor:pointer;}
.speed-val{font-size:12px;font-weight:700;color:#1d4ed8;min-width:36px;text-align:right;}
.speed-hint{font-size:9px;color:#7dd3fc;margin-top:4px;}

/* Buttons */
#btn-start{width:100%;padding:10px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;border:none;border-radius:12px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px;margin-bottom:8px;}
#btn-start:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(59,130,246,.4);}
#btn-start:disabled{opacity:.5;cursor:not-allowed;transform:none;}
#btn-reset{width:100%;padding:7px;background:transparent;color:#9ca3af;border:1.5px solid #e5e7eb;border-radius:10px;font-size:11px;cursor:pointer;transition:all .2s;display:none;margin-bottom:8px;}
#btn-reset:hover{border-color:#ef4444;color:#ef4444;}
.btn-astar-toggle{width:100%;padding:8px;background:rgba(139,92,246,0.1);border:1.5px solid rgba(139,92,246,0.25);border-radius:10px;color:#8b5cf6;font-size:11px;font-weight:600;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:5px;margin-bottom:11px;}
.btn-astar-toggle:hover{background:rgba(139,92,246,0.18);border-color:#8b5cf6;}
.btn-astar-toggle.active{background:#8b5cf6;color:#fff;border-color:#7c3aed;box-shadow:0 2px 8px rgba(139,92,246,0.3);}
.astar-node-label{margin-top:-22px;background:#ffffff;border:1px solid #cbd5e1;padding:1px 3px;border-radius:3px;box-shadow:0 1px 3px rgba(0,0,0,0.1);font-family:monospace;}

/* Progress */
#prog-wrap{background:#e5e7eb;border-radius:99px;height:4px;overflow:hidden;display:none;margin-bottom:10px;}
#prog-bar{height:100%;width:0%;background:linear-gradient(90deg,#3b82f6,#10b981);border-radius:99px;transition:width .3s ease;}

/* Status */
#status-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:99px;font-size:11px;font-weight:600;background:#f3f4f6;color:#6b7280;margin-bottom:11px;}
#status-badge.searching{background:#fef3c7;color:#d97706;}
#status-badge.found{background:#d1fae5;color:#059669;}
#status-badge.moving{background:#dbeafe;color:#2563eb;}
#status-badge.fetching{background:#ede9fe;color:#7c3aed;}
#status-badge .dot{width:6px;height:6px;border-radius:50%;background:currentColor;}

/* Legend */
.legend{padding-top:10px;border-top:1px solid #f3f4f6;}
.legend-title{font-size:9px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;margin-bottom:7px;}
.legend-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px;}
.leg-item{display:flex;align-items:center;gap:5px;font-size:10px;color:#4b5563;}
.leg-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0;}
.leg-line{width:18px;height:3px;border-radius:2px;flex-shrink:0;}

/* ── TABLE ── */
#tbl-wrap{position:fixed;bottom:14px;left:50%;transform:translateX(-50%);width:calc(100vw - 330px);max-width:960px;min-width:440px;background:rgba(255,255,255,0.95);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.9);border-radius:18px;padding:12px 16px;box-shadow:0 8px 32px rgba(0,0,0,0.12);z-index:1000;display:none;}
#tbl-wrap h3{font-size:12px;font-weight:700;color:#374151;margin-bottom:8px;}
#rtable{width:100%;border-collapse:collapse;font-size:11px;}
#rtable th{text-align:left;padding:5px 8px;background:#f9fafb;color:#6b7280;font-weight:600;font-size:10px;text-transform:uppercase;letter-spacing:.4px;border-bottom:1px solid #e5e7eb;}
#rtable td{padding:5px 8px;border-bottom:1px solid #f3f4f6;color:#374151;vertical-align:middle;}
#rtable tr:last-child td{border-bottom:none;}
#rtable tr.optimal td{background:#f0fdf4;font-weight:600;}
#rtable tr.optimal td:first-child{border-left:3px solid #10b981;}
#rtable tr.suboptimal td{opacity:.4;}
.tbadge{display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:99px;font-size:10px;font-weight:600;}
.spill{padding:2px 7px;border-radius:99px;font-size:10px;font-weight:600;white-space:nowrap;}
.spill.idle{background:#f3f4f6;color:#9ca3af;}
.spill.fetching{background:#ede9fe;color:#7c3aed;}
.spill.searching{background:#fef3c7;color:#d97706;}
.spill.moving{background:#dbeafe;color:#2563eb;}
.spill.loading{background:#fef3c7;color:#d97706;}
.spill.arrived{background:#d1fae5;color:#059669;}
.spill.error{background:#fee2e2;color:#dc2626;}
.rnk{width:20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;}
.rnk-1{background:#fef9c3;color:#ca8a04;}.rnk-2{background:#f3f4f6;color:#6b7280;}.rnk-3{background:#fef3c7;color:#d97706;}.rnk-x{background:#f3f4f6;color:#9ca3af;}

/* Toast */
#toast{position:fixed;bottom:90px;left:50%;transform:translateX(-50%) translateY(60px);opacity:0;background:rgba(16,185,129,.95);color:#fff;padding:10px 22px;border-radius:50px;font-size:13px;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.2);transition:transform .4s cubic-bezier(.34,1.56,.64,1),opacity .3s;z-index:2000;pointer-events:none;}
</style>

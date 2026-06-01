<div id="panel">
  <div class="p-title">🗑️ Smart Waste Routing</div>
  <div class="p-sub">A* · Directions API · Multi-Truck · Surakarta</div>

  <span class="lbl">Konfigurasi Truk</span>
  <div class="truck-cfg" id="truck-cfg"></div>
  <button class="btn-add-truck" id="btn-add-truck">+ Tambah Truk</button>

  <div class="speed-wrap">
    <div class="speed-title">⚡ Kecepatan Animasi</div>
    <div class="speed-row">
      <span style="font-size:11px;color:#7dd3fc">🐢</span>
      <input type="range" id="speed-slider" min="1" max="20" value="5">
      <span style="font-size:11px;color:#7dd3fc">🐇</span>
      <span class="speed-val" id="speed-val">5×</span>
    </div>
    <div class="speed-hint">Bisa diubah saat simulasi berjalan</div>
  </div>

  <button id="btn-start">▶ Mulai Simulasi</button>
  <button id="btn-reset">↺ Reset</button>
  <button id="btn-toggle-astar-visual" class="btn-astar-toggle">🔍 Tampilkan Graph & Path A*</button>
  <div id="prog-wrap"><div id="prog-bar"></div></div>
  <div id="status-badge"><span class="dot"></span><span id="status-text">Idle</span></div>

  <div class="legend">
    <div class="legend-title">Legenda</div>
    <div class="legend-grid">
      <div class="leg-item"><div class="leg-dot" style="background:#f59e0b"></div>Open Set</div>
      <div class="leg-item"><div class="leg-dot" style="background:#ef4444"></div>Closed Set</div>
      <div class="leg-item"><div class="leg-line" style="background:#10b981"></div>Rute Optimal</div>
      <div class="leg-item"><div class="leg-line" style="background:#d1d5db"></div>Rute Lain</div>
      <div class="leg-item"><div class="leg-dot" style="background:#8b5cf6"></div>TPA (Start/End)</div>
      <div class="leg-item"><div class="leg-dot" style="background:#3b82f6"></div>TPS</div>
    </div>
  </div>
</div>

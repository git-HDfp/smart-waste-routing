<script>
  'use strict';

  // ═══════════════════════════════════════════════════════════════
  //  CONSTANTS
  // ═══════════════════════════════════════════════════════════════

  // TPA Putri Cempo — koordinat tepat di Jl. Putri Cempo, Mojosongo
  const TPA = { name: 'TPA Putri Cempo', lat: -7.5368232, lng: 110.8520461 };

  // TPS — koordinat diverifikasi tepat di badan jalan
  const ALL_TPS = [
    { id: 'kadipiro', name: 'TPS Kadipiro', lat: -7.5278, lng: 110.8025, nodeId: 'n0' },
    { id: 'jebres', name: 'TPS Jebres', lat: -7.5562, lng: 110.8618, nodeId: 'n2' },
    { id: 'banjarsari', name: 'TPS Jaya Wijaya', lat: -7.5369899, lng: 110.8372181, nodeId: 'n1' },
    { id: 'laweyan', name: 'TPS Laweyan', lat: -7.5695, lng: 110.7982, nodeId: 'n3' },
    { id: 'serengan', name: 'TPS Serengan', lat: -7.5748, lng: 110.8205, nodeId: 'n4' },
  ];

  const TRUCK_COLORS = ['#3b82f6', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6'];
  const LOADING_TIME_S = 10;

  // Graph untuk A* visual (bukan untuk pergerakan truk)
  const GNODES = [
    { id: 'n0', lat: -7.5278, lng: 110.8025 }, { id: 'n1', lat: -7.5375, lng: 110.8158 },
    { id: 'n2', lat: -7.5562, lng: 110.8618 }, { id: 'n3', lat: -7.5695, lng: 110.7982 },
    { id: 'n4', lat: -7.5748, lng: 110.8205 }, { id: 'n5', lat: -7.5400, lng: 110.8300 },
    { id: 'n6', lat: -7.5450, lng: 110.8450 }, { id: 'n7', lat: -7.5350, lng: 110.8500 },
    { id: 'n8', lat: -7.5300, lng: 110.8650 }, { id: 'n9', lat: -7.5306, lng: 110.8892 },
    { id: 'n10', lat: -7.5500, lng: 110.8350 }, { id: 'n11', lat: -7.5600, lng: 110.8500 },
    { id: 'n12', lat: -7.5480, lng: 110.8700 }, { id: 'n13', lat: -7.5200, lng: 110.8300 },
    { id: 'n14', lat: -7.5250, lng: 110.8550 },
  ];
  const EDGES = [
    ['n0', 'n1', 4], ['n0', 'n13', 5], ['n1', 'n5', 4], ['n1', 'n10', 5],
    ['n2', 'n6', 3], ['n2', 'n7', 4], ['n2', 'n11', 4], ['n2', 'n12', 3],
    ['n3', 'n4', 4], ['n3', 'n10', 6], ['n4', 'n10', 5], ['n4', 'n11', 5],
    ['n5', 'n6', 4], ['n5', 'n10', 3], ['n6', 'n7', 3], ['n6', 'n11', 4],
    ['n7', 'n8', 4], ['n7', 'n14', 4], ['n8', 'n9', 5], ['n8', 'n12', 3],
    ['n9', 'n12', 4], ['n10', 'n11', 4], ['n11', 'n12', 4], ['n12', 'n9', 4],
    ['n13', 'n14', 5], ['n14', 'n8', 4], ['n13', 'n7', 6],
  ];

  // ═══════════════════════════════════════════════════════════════
  //  STATE
  // ═══════════════════════════════════════════════════════════════
  let map, dirSvc;
  let tpsMarkers = {};
  let animRunning = false;
  let searchMarkers = [];
  let pathPolylines = [];
  let truckMarkers = [];
  let truckRows = [];
  let truckInfoWindows = [];
  let truckConfigs = [{ color: TRUCK_COLORS[0], tpsIds: [] }];
  let astarVisualActive = false;
  let astarGraphElements = { nodes: [], edges: [], paths: [] };

  // ═══════════════════════════════════════════════════════════════
  //  UTILS
  // ═══════════════════════════════════════════════════════════════
  const sleep = ms => new Promise(r => setTimeout(r, ms));

  function haversine(a, b) {
    const R = 6371, rad = d => d * Math.PI / 180;
    const dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng);
    const s = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(s), Math.sqrt(1 - s));
  }

  function nodePos(id) {
    const n = GNODES.find(x => x.id === id);
    return { lat: n.lat, lng: n.lng };
  }

  function heuristic(id, goalId) {
    const node = GNODES.find(x => x.id === id);
    const goalNode = GNODES.find(x => x.id === goalId);
    if (!node || !goalNode) return 0;
    return haversine(node, goalNode);
  }

  function getNeighbours(id) {
    const r = [];
    EDGES.forEach(([a, b, c]) => {
      if (a === id) r.push({ id: b, cost: c });
      if (b === id) r.push({ id: a, cost: c });
    });
    return r;
  }

  function hexRgba(hex, a) {
    const r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    return `rgba(${r},${g},${b},${a})`;
  }

  function getSpeed() {
    return parseInt(document.getElementById('speed-slider').value, 10);
  }

  function setStatus(txt, cls) {
    const el = document.getElementById('status-badge');
    el.className = 'status-badge' + (cls ? ' ' + cls : '');
    document.getElementById('status-text').textContent = txt;
  }

  function setProgress(p) {
    document.getElementById('prog-bar').style.width = p + '%';
  }

  function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.style.opacity = '1';
    t.style.transform = 'translateX(-50%) translateY(0)';
    setTimeout(() => {
      t.style.opacity = '0';
      t.style.transform = 'translateX(-50%) translateY(60px)';
    }, 4500);
  }

  function updRow(i, d) {
    if (d.route !== undefined) document.getElementById(`td-route-${i}`).textContent = d.route;
    if (d.dist !== undefined) document.getElementById(`td-dist-${i}`).textContent = d.dist;
    if (d.time !== undefined) document.getElementById(`td-time-${i}`).textContent = d.time;
    if (d.nodes !== undefined) document.getElementById(`td-nodes-${i}`).textContent = d.nodes;
    if (d.status !== undefined) {
      const el = document.getElementById(`td-st-${i}`);
      el.textContent = d.status.txt;
      el.className = 'spill ' + d.status.cls;
    }
  }

  // ═══════════════════════════════════════════════════════════════
  //  A* ALGORITHM (visual only)
  // ═══════════════════════════════════════════════════════════════
  function astar(startId, goalId) {
    const open = new Map(), closed = new Map(), parentOf = {}, steps = [];
    open.set(startId, { g: 0, f: heuristic(startId, goalId), parent: null });
    parentOf[startId] = null;

    while (open.size > 0) {
      let cur = null, bestF = Infinity;
      open.forEach((v, k) => { if (v.f < bestF) { bestF = v.f; cur = k; } });

      const node = open.get(cur);
      open.delete(cur);
      closed.set(cur, node.parent);
      steps.push({ id: cur, type: 'closed', parent: node.parent });

      if (cur === goalId) {
        const path = []; let c = goalId;
        while (c != null) { path.unshift(c); c = parentOf[c]; }
        return { steps, pathIds: path };
      }

      getNeighbours(cur).forEach(({ id: nId, cost }) => {
        if (closed.has(nId)) return;
        const g = node.g + cost, f = g + heuristic(nId, goalId);
        if (!open.has(nId) || g < open.get(nId).g) {
          open.set(nId, { g, f, parent: cur });
          parentOf[nId] = cur;
          steps.push({ id: nId, type: 'open', parent: cur });
        }
      });
    }
    return { steps, pathIds: [] };
  }

  // ═══════════════════════════════════════════════════════════════
  //  TSP SOLVER (Travelling Salesperson Problem) for Fallbacks
  //  Mengoptimalkan urutan kunjungan TPS agar menghasilkan rute terpendek mutlak
  // ═══════════════════════════════════════════════════════════════
  function optimizeTPSOrder(tpsList) {
    if (tpsList.length <= 1) return tpsList;

    // Menghasilkan semua kemungkinan urutan (permutasi)
    function permute(arr) {
      if (arr.length === 0) return [[]];
      const result = [];
      for (let i = 0; i < arr.length; i++) {
        const current = arr[i];
        const remaining = arr.slice(0, i).concat(arr.slice(i + 1));
        const remainingPerms = permute(remaining);
        for (let j = 0; j < remainingPerms.length; j++) {
          result.push([current].concat(remainingPerms[j]));
        }
      }
      return result;
    }

    const permutations = permute(tpsList);
    let bestOrder = tpsList;
    let minDistance = Infinity;

    permutations.forEach(perm => {
      let dist = 0;
      let prev = TPA;
      perm.forEach(tps => {
        dist += haversine(prev, tps);
        prev = tps;
      });
      dist += haversine(prev, TPA);

      if (dist < minDistance) {
        minDistance = dist;
        bestOrder = perm;
      }
    });

    return bestOrder;
  }

  // ═══════════════════════════════════════════════════════════════
  //  FALLBACK: Bangun rute dari A* lokal ketika Directions API gagal
  //  Rute: TPA → TPS1 → TPS2 → … → TPA via graph nodes
  // ═══════════════════════════════════════════════════════════════
  function buildFallbackRoute(tpsList) {
    const orderedTps = optimizeTPSOrder(tpsList);
    const roadPath = [];
    const stopIndices = [0];
    let totalDist = 0;

    // Interpolasi: tambah titik di antara 2 node supaya animasi halus
    function interpolate(from, to, steps) {
      const pts = [];
      for (let s = 1; s <= steps; s++) {
        const t = s / steps;
        pts.push({
          lat: from.lat + (to.lat - from.lat) * t,
          lng: from.lng + (to.lng - from.lng) * t,
        });
      }
      return pts;
    }

    // Cari node terdekat dari koordinat
    function nearestNode(pos) {
      let best = null, bestD = Infinity;
      GNODES.forEach(n => {
        const d = haversine(pos, n);
        if (d < bestD) { bestD = d; best = n.id; }
      });
      return best;
    }

    const tpaNode = 'n9'; // TPA Putri Cempo
    let currentNode = tpaNode;
    roadPath.push({ lat: TPA.lat, lng: TPA.lng });

    for (let i = 0; i < orderedTps.length; i++) {
      const tps = orderedTps[i];
      const tpsNode = tps.nodeId || nearestNode(tps);
      const { pathIds } = astar(currentNode, tpsNode);

      if (pathIds.length > 1) {
        for (let j = 0; j < pathIds.length - 1; j++) {
          const from = nodePos(pathIds[j]);
          const to = nodePos(pathIds[j + 1]);
          totalDist += haversine(from, to);
          const interp = interpolate(from, to, 8);
          interp.forEach(p => roadPath.push(p));
        }
      } else if (pathIds.length === 1) {
        // Same node
        roadPath.push(nodePos(pathIds[0]));
      } else {
        // No path found, go direct
        const dest = nodePos(tpsNode);
        totalDist += haversine(roadPath[roadPath.length - 1], dest);
        const interp = interpolate(roadPath[roadPath.length - 1], dest, 8);
        interp.forEach(p => roadPath.push(p));
      }

      stopIndices.push(roadPath.length - 1);
      currentNode = tpsNode;
    }

    // Kembali ke TPA
    const { pathIds: returnPath } = astar(currentNode, tpaNode);
    if (returnPath.length > 1) {
      for (let j = 0; j < returnPath.length - 1; j++) {
        const from = nodePos(returnPath[j]);
        const to = nodePos(returnPath[j + 1]);
        totalDist += haversine(from, to);
        const interp = interpolate(from, to, 8);
        interp.forEach(p => roadPath.push(p));
      }
    }
    stopIndices.push(roadPath.length - 1);

    // Estimasi waktu: asumsi kecepatan rata-rata 30 km/jam di kota
    const durMin = Math.round((totalDist / 30) * 60);

    return {
      roadPath,
      stopIndices,
      orderedTps,
      distText: totalDist.toFixed(1) + ' km',
      durText: durMin + ' mnt (est)',
      distM: totalDist * 1000,
    };
  }
</script>

<script>
  // ═══════════════════════════════════════════════════════════════
  //  DIRECTIONS API
  //  Menggunakan google.maps.DirectionsService (JS SDK).
  //  TIDAK pakai fetch() — tidak ada CORS issue.
  //  Route: TPA → TPS1 → TPS2 → ... → TPA
  // ═══════════════════════════════════════════════════════════════

  // Debug: tampilkan error di UI supaya tidak perlu buka console
  function showDebug(msg) {
    let el = document.getElementById('debug-bar');
    if (!el) {
      el = document.createElement('div');
      el.id = 'debug-bar';
      el.style.cssText = 'position:fixed;top:0;left:0;right:0;background:#dc2626;color:#fff;font-size:11px;padding:6px 12px;z-index:9999;font-family:monospace;word-break:break-all;';
      document.body.appendChild(el);
    }
    el.textContent = '⚠ ' + msg;
    console.error('[DEBUG]', msg);
  }

  function hideDebug() {
    const el = document.getElementById('debug-bar');
    if (el) el.remove();
  }

  function fetchRoute(tpsList) {
    return new Promise((resolve, reject) => {
      if (!tpsList || tpsList.length === 0) {
        reject(new Error('Tidak ada TPS dipilih'));
        return;
      }

      // Pastikan dirSvc sudah diinisialisasi
      if (!dirSvc) {
        reject(new Error('DirectionsService belum siap'));
        return;
      }

      const origin = new google.maps.LatLng(TPA.lat, TPA.lng);
      const dest = new google.maps.LatLng(TPA.lat, TPA.lng);
      const wps = tpsList.map(t => ({
        location: new google.maps.LatLng(t.lat, t.lng),
        stopover: true,
      }));

      function attempt(withTraffic) {
        const req = {
          origin,
          destination: dest,
          waypoints: wps,
          optimizeWaypoints: true,
          travelMode: google.maps.TravelMode.DRIVING,
          unitSystem: google.maps.UnitSystem.METRIC,
        };

        if (withTraffic) {
          req.drivingOptions = {
            departureTime: new Date(),
            trafficModel: google.maps.TrafficModel.BEST_GUESS,
          };
        }

        dirSvc.route(req, (result, status) => {
          if (status === 'OK') {
            hideDebug();
            resolve(parseRoute(result, tpsList));
          } else if (withTraffic && (status === 'REQUEST_DENIED' || status === 'UNKNOWN_ERROR')) {
            // Coba tanpa traffic dulu
            console.warn('[Directions] Traffic denied, retry without traffic…');
            attempt(false);
          } else {
            // REQUEST_DENIED atau error lain → langsung reject, fallback A* akan handle
            // Tidak tampilkan error bar merah karena A* fallback sudah siap
            console.warn(`[Directions] Status: ${status} — akan menggunakan A* fallback`);
            reject(new Error(status));
          }
        });
      }

      attempt(true);
    });
  }

  function parseRoute(result, tpsList) {
    const route = result.routes[0];
    const waypointOrder = route.waypoint_order;   // optimized visit order
    const orderedTps = waypointOrder.map(i => tpsList[i]);

    // Build flat array of road points from all legs
    const roadPath = [];
    const stopIndices = [0]; // index in roadPath where each stop is
    let totalDist = 0, totalDurS = 0;

    route.legs.forEach(leg => {
      leg.steps.forEach(step => {
        step.path.forEach(pt => roadPath.push({ lat: pt.lat(), lng: pt.lng() }));
      });
      totalDist += leg.distance.value;
      totalDurS += leg.duration_in_traffic
        ? leg.duration_in_traffic.value
        : leg.duration.value;
      stopIndices.push(roadPath.length - 1);
    });

    return {
      roadPath,
      stopIndices,   // [0=TPA_start, tps1_end, tps2_end, ..., TPA_end]
      orderedTps,
      distText: (totalDist / 1000).toFixed(1) + ' km',
      durText: Math.round(totalDurS / 60) + ' mnt',
      distM: totalDist,
    };
  }



  // ═══════════════════════════════════════════════════════════════
  //  MAP INIT — called by Google Maps API callback
  // ═══════════════════════════════════════════════════════════════
  function initMap() {
    dirSvc = new google.maps.DirectionsService();

    const lightStyle = [
      { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#c9e8f5' }] },
      { featureType: 'landscape', elementType: 'geometry', stylers: [{ color: '#f5f5f0' }] },
      { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#ffffff' }] },
      { featureType: 'road', elementType: 'geometry.stroke', stylers: [{ color: '#d1d5db' }] },
      { featureType: 'poi.park', elementType: 'geometry', stylers: [{ color: '#d4edda' }] },
      { featureType: 'transit', elementType: 'geometry', stylers: [{ color: '#e5e7eb' }] },
      { featureType: 'administrative', elementType: 'geometry.stroke', stylers: [{ color: '#9ca3af' }, { weight: 1 }] },
      { featureType: 'road', elementType: 'labels.text.fill', stylers: [{ color: '#6b7280' }] },
      { featureType: 'poi', elementType: 'labels', stylers: [{ visibility: 'off' }] },
    ];

    map = new google.maps.Map(document.getElementById('map'), {
      center: { lat: -7.5527, lng: 110.8314 },
      zoom: 13,
      styles: lightStyle,
      zoomControl: true,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
    });

    // ── Self-test ringan: cek Maps JS API (bukan Directions) ──
    // Directions API sering REQUEST_DENIED karena versi lama deprecated.
    // Simulasi tetap berjalan dengan A* fallback yang akurat.
    console.log('[initMap] Maps JS API loaded ✓ — Directions akan dicoba saat simulasi, fallback A* siap.');

    // TPA marker
    const tpaM = new google.maps.Marker({
      position: { lat: TPA.lat, lng: TPA.lng },
      map,
      title: TPA.name,
      icon: {
        path: google.maps.SymbolPath.CIRCLE,
        scale: 16,
        fillColor: '#8b5cf6',
        fillOpacity: 1,
        strokeColor: '#fff',
        strokeWeight: 3,
      },
      label: { text: '🏭', fontSize: '18px' },
      zIndex: 100,
    });
    const tpaIW = new google.maps.InfoWindow({
      content: `<b style="font-size:12px">${TPA.name}</b><br><span style="font-size:10px;color:#6b7280">Start &amp; End semua truk</span>`,
    });
    tpaM.addListener('click', () => tpaIW.open(map, tpaM));

    // TPS markers
    ALL_TPS.forEach(tps => {
      const m = new google.maps.Marker({
        position: { lat: tps.lat, lng: tps.lng },
        map,
        title: tps.name,
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: 10,
          fillColor: '#64748b',
          fillOpacity: .85,
          strokeColor: '#fff',
          strokeWeight: 2,
        },
        label: { text: '🗑', fontSize: '12px' },
        zIndex: 80,
      });
      const iw = new google.maps.InfoWindow({
        content: `<b style="font-size:12px">${tps.name}</b><br><span style="font-size:10px;color:#6b7280">TPS Surakarta</span>`,
      });
      m.addListener('click', () => iw.open(map, m));
      tpsMarkers[tps.id] = m;
    });

    // Build UI
    renderTruckConfigs();

    document.getElementById('btn-add-truck').addEventListener('click', addTruck);
    document.getElementById('btn-start').addEventListener('click', startSimulation);
    document.getElementById('btn-reset').addEventListener('click', () => resetAll(true));
    document.getElementById('btn-toggle-astar-visual').addEventListener('click', toggleAStarVisual);
    document.getElementById('speed-slider').addEventListener('input', function () {
      document.getElementById('speed-val').textContent = this.value + '×';
    });
  }
</script>

<script>
  // ═══════════════════════════════════════════════════════════════
  //  TRUCK CONFIG UI
  // ═══════════════════════════════════════════════════════════════
  function renderTruckConfigs() {
    const container = document.getElementById('truck-cfg');
    container.innerHTML = '';

    truckConfigs.forEach((cfg, ti) => {
      const div = document.createElement('div');
      div.className = 'truck-row';
      div.innerHTML = `
      <div class="truck-row-head">
        <span class="truck-label">
          <span class="truck-color-dot" style="background:${cfg.color}"></span>
          Truk ${ti + 1}
        </span>
        ${truckConfigs.length > 1
          ? `<button class="btn-rm-truck" data-ti="${ti}">✕ Hapus</button>`
          : ''}
      </div>
      <div class="tps-checks" id="tps-checks-${ti}"></div>`;
      container.appendChild(div);

      const checksEl = document.getElementById(`tps-checks-${ti}`);
      ALL_TPS.forEach(tps => {
        const item = document.createElement('div');
        item.className = 'tps-chk-item' + (cfg.tpsIds.includes(tps.id) ? ' selected' : '');
        item.innerHTML = `
        <input type="checkbox" id="chk-${ti}-${tps.id}" value="${tps.id}"
          ${cfg.tpsIds.includes(tps.id) ? 'checked' : ''}>
        <div class="tps-mini-dot" style="background:${cfg.color}"></div>
        <label for="chk-${ti}-${tps.id}" style="cursor:pointer;flex:1">${tps.name}</label>`;

        item.addEventListener('click', e => {
          if (e.target.tagName === 'INPUT') return;
          const chk = item.querySelector('input');
          chk.checked = !chk.checked;
          chk.dispatchEvent(new Event('change'));
        });
        item.querySelector('input').addEventListener('change', function () {
          item.classList.toggle('selected', this.checked);
          if (this.checked) {
            if (!cfg.tpsIds.includes(tps.id)) cfg.tpsIds.push(tps.id);
          } else {
            cfg.tpsIds = cfg.tpsIds.filter(x => x !== tps.id);
          }
          if (astarVisualActive) drawAStarGraph();
        });
        checksEl.appendChild(item);
      });
    });

    container.querySelectorAll('.btn-rm-truck').forEach(btn => {
      btn.addEventListener('click', () => {
        truckConfigs.splice(parseInt(btn.dataset.ti), 1);
        renderTruckConfigs();
        if (astarVisualActive) drawAStarGraph();
      });
    });
  }

  function addTruck() {
    if (truckConfigs.length >= TRUCK_COLORS.length) return;
    truckConfigs.push({ color: TRUCK_COLORS[truckConfigs.length], tpsIds: [] });
    renderTruckConfigs();
    if (astarVisualActive) drawAStarGraph();
  }

  // ═══════════════════════════════════════════════════════════════
  //  TABLE
  // ═══════════════════════════════════════════════════════════════
  function initTable(configs) {
    document.getElementById('rtbody').innerHTML = '';
    truckRows = [];
    configs.forEach((cfg, i) => {
      const tr = document.createElement('tr');
      const names = cfg.tpsIds.map(id => ALL_TPS.find(t => t.id === id)?.name || id).join(' → ');
      tr.innerHTML = `
      <td><span class="rnk rnk-x" id="rnk-${i}">${i + 1}</span></td>
      <td><span class="tbadge" style="background:${hexRgba(cfg.color, .15)};color:${cfg.color}">🚛 Truk ${i + 1}</span></td>
      <td id="td-route-${i}" style="font-size:10px;max-width:180px">${names || '—'}</td>
      <td id="td-dist-${i}">—</td>
      <td id="td-time-${i}">—</td>
      <td id="td-nodes-${i}">—</td>
      <td><span class="spill idle" id="td-st-${i}">Idle</span></td>`;
      document.getElementById('rtbody').appendChild(tr);
      truckRows.push(tr);
    });
    document.getElementById('tbl-wrap').style.display = 'block';
  }

  function markOptimal(sorted) {
    sorted.forEach((r, rank) => {
      const el = document.getElementById(`rnk-${r.idx}`);
      if (!el) return;
      el.textContent = rank + 1;
      el.className = 'rnk rnk-' + (rank < 3 ? rank + 1 : 'x');
      if (rank === 0) truckRows[r.idx]?.classList.add('optimal');
      else truckRows[r.idx]?.classList.add('suboptimal');
    });
  }

  // ═══════════════════════════════════════════════════════════════
  //  PHASE 1 — A* SEARCH ANIMATION
  // ═══════════════════════════════════════════════════════════════
  async function animateSearch(truckIdx, steps) {
    const markers = { open: [], closed: [] };
    searchMarkers[truckIdx] = markers;
    let explored = 0;

    for (let i = 0; i < steps.length; i++) {
      if (!animRunning) return;
      const step = steps[i];
      const pos = nodePos(step.id);
      const isOpen = step.type === 'open';

      const m = new google.maps.Marker({
        position: pos, map,
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: isOpen ? 8 : 9,
          fillColor: isOpen ? '#f59e0b' : '#ef4444',
          fillOpacity: isOpen ? .72 : .68,
          strokeColor: isOpen ? '#d97706' : '#b91c1c',
          strokeWeight: 1.5,
        },
        zIndex: isOpen ? 10 : 11,
      });

      if (isOpen) markers.open.push(m);
      else { markers.closed.push(m); explored++; }

      updRow(truckIdx, { nodes: explored, status: { txt: 'Searching…', cls: 'searching' } });
      await sleep(140);
    }
  }

  // ═══════════════════════════════════════════════════════════════
  //  PHASE 2 — DRAW ROAD POLYLINE
  // ═══════════════════════════════════════════════════════════════
  function drawRoadPath(truckIdx, roadPath, color, isOptimal) {
    const glow = new google.maps.Polyline({
      path: roadPath, map,
      strokeColor: color,
      strokeOpacity: isOptimal ? .28 : .08,
      strokeWeight: isOptimal ? 16 : 8,
      zIndex: 20,
    });
    const main = new google.maps.Polyline({
      path: roadPath, map,
      strokeColor: color,
      strokeOpacity: isOptimal ? .95 : .38,
      strokeWeight: isOptimal ? 6 : 3,
      zIndex: 21,
      icons: [{
        icon: { path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW, scale: 3, strokeColor: '#fff', strokeWeight: 1 },
        offset: '100%', repeat: '80px',
      }],
    });
    pathPolylines[truckIdx] = { glow, main };
  }

  function dimSuboptimal(optIdx) {
    pathPolylines.forEach((p, i) => {
      if (!p || i === optIdx) return;
      p.main.setOptions({ strokeOpacity: .15, strokeWeight: 2 });
      p.glow.setOptions({ strokeOpacity: .04 });
      if (searchMarkers[i]) {
        [...searchMarkers[i].open, ...searchMarkers[i].closed].forEach(m => {
          const ic = m.getIcon();
          m.setIcon({ ...ic, fillOpacity: .12, strokeWeight: .5 });
        });
      }
    });
  }

  // ═══════════════════════════════════════════════════════════════
  //  LOADING INFO WINDOW (per truck, shown on map)
  // ═══════════════════════════════════════════════════════════════
  async function showLoadingAt(truckMarker, tpsName, truckIdx, color) {
    if (truckInfoWindows[truckIdx]) truckInfoWindows[truckIdx].close();

    const totalS = LOADING_TIME_S;
    const realMs = (totalS * 1000) / getSpeed();
    const steps = 40;
    const stepMs = Math.max(realMs / steps, 16);

    const iw = new google.maps.InfoWindow({
      content: loadingHTML(tpsName, color, 0, totalS, 0),
      disableAutoPan: true,
    });
    iw.open(map, truckMarker);
    truckInfoWindows[truckIdx] = iw;

    for (let i = 1; i <= steps; i++) {
      if (!animRunning) { iw.close(); return; }
      await sleep(stepMs);
      const pct = Math.round((i / steps) * 100);
      const elapsed = Math.round((i / steps) * totalS);
      iw.setContent(loadingHTML(tpsName, color, pct, totalS, elapsed));
    }
    iw.close();
  }

  function loadingHTML(name, color, pct, total, elapsed) {
    return `<div style="font-family:'Segoe UI',sans-serif;min-width:170px;padding:4px 2px">
    <div style="font-size:12px;font-weight:700;color:#111827;margin-bottom:3px">🗑️ Memuat Sampah</div>
    <div style="font-size:11px;color:#6b7280;margin-bottom:7px">${name}</div>
    <div style="background:#e5e7eb;border-radius:99px;height:6px;overflow:hidden;margin-bottom:4px">
      <div style="height:100%;width:${pct}%;background:${color};border-radius:99px;transition:width .1s"></div>
    </div>
    <div style="font-size:10px;color:#9ca3af">${elapsed}s / ${total}s &nbsp;·&nbsp; ${pct}%</div>
  </div>`;
  }

  // ═══════════════════════════════════════════════════════════════
  //  TRUCK SVG ICON
  // ═══════════════════════════════════════════════════════════════
  function truckSVG(color) {
    const c = color.replace('#', '%23');
    return 'data:image/svg+xml;charset=UTF-8,' +
      `<svg xmlns='http://www.w3.org/2000/svg' width='44' height='30' viewBox='0 0 44 30'>` +
      `<rect x='1' y='4' width='26' height='20' rx='3' fill='${c}'/>` +
      `<rect x='27' y='8' width='15' height='16' rx='2' fill='${c}'/>` +
      `<rect x='28' y='9' width='13' height='9' rx='1' fill='%23bfdbfe' opacity='.9'/>` +
      `<circle cx='9'  cy='27' r='3.5' fill='%23374151'/><circle cx='9'  cy='27' r='1.8' fill='%23f9fafb'/>` +
      `<circle cx='22' cy='27' r='3.5' fill='%23374151'/><circle cx='22' cy='27' r='1.8' fill='%23f9fafb'/>` +
      `<circle cx='35' cy='27' r='3.5' fill='%23374151'/><circle cx='35' cy='27' r='1.8' fill='%23f9fafb'/>` +
      `<text x='14' y='18' font-size='10' text-anchor='middle' fill='white' font-family='sans-serif' font-weight='bold'>🗑</text>` +
      `</svg>`;
  }

  // ═══════════════════════════════════════════════════════════════
  //  PHASE 3 — TRUCK ANIMATION (follows real road polyline)
  //  Speed slider works live — no reset needed.
  // ═══════════════════════════════════════════════════════════════
  async function animateTruck(truckIdx, roadPath, stopIndices, orderedTps, color) {
    if (!roadPath || roadPath.length < 2) return;

    const truck = new google.maps.Marker({
      position: roadPath[0], map,
      title: `Truk ${truckIdx + 1}`,
      icon: {
        url: truckSVG(color),
        scaledSize: new google.maps.Size(44, 30),
        anchor: new google.maps.Point(22, 15),
      },
      zIndex: 200 + truckIdx,
    });
    truckMarkers[truckIdx] = truck;
    updRow(truckIdx, { status: { txt: 'Bergerak…', cls: 'moving' } });

    // Cumulative distance for speed-consistent movement
    const cumDist = [0];
    for (let i = 1; i < roadPath.length; i++) {
      cumDist.push(cumDist[i - 1] + haversine(roadPath[i - 1], roadPath[i]));
    }
    const totalKm = cumDist[cumDist.length - 1];

    let nextStop = 1;   // pointer into stopIndices (1..n-1 are TPS stops)
    let stopHandled = false;
    let traveled = 0;
    let segIdx = 0;

    while (traveled < totalKm) {
      if (!animRunning) return;

      // Read speed live every frame
      const kmPerFrame = 0.006 * (getSpeed() / 5);
      traveled = Math.min(traveled + kmPerFrame, totalKm);

      // Advance segment
      while (segIdx < cumDist.length - 2 && cumDist[segIdx + 1] <= traveled) segIdx++;

      const from = roadPath[segIdx];
      const to = roadPath[Math.min(segIdx + 1, roadPath.length - 1)];
      const segLen = cumDist[Math.min(segIdx + 1, cumDist.length - 1)] - cumDist[segIdx];
      const t = segLen > 0 ? (traveled - cumDist[segIdx]) / segLen : 1;

      truck.setPosition({
        lat: from.lat + (to.lat - from.lat) * t,
        lng: from.lng + (to.lng - from.lng) * t,
      });

      // Check TPS stop (not last index = TPA return)
      if (!stopHandled && nextStop < stopIndices.length - 1) {
        const stopKm = cumDist[Math.min(stopIndices[nextStop], cumDist.length - 1)];
        if (traveled >= stopKm) {
          stopHandled = true;
          truck.setPosition(roadPath[stopIndices[nextStop]]);
          const tpsAtStop = orderedTps[nextStop - 1];
          nextStop++;
          if (tpsAtStop) {
            updRow(truckIdx, { status: { txt: 'Memuat…', cls: 'loading' } });
            await showLoadingAt(truck, tpsAtStop.name, truckIdx, color);
            updRow(truckIdx, { status: { txt: 'Bergerak…', cls: 'moving' } });
          }
          stopHandled = false;
        }
      }

      await sleep(16);
    }

    truck.setPosition(roadPath[roadPath.length - 1]);
    updRow(truckIdx, { status: { txt: 'Kembali ke TPA ✓', cls: 'arrived' } });
  }

  // ═══════════════════════════════════════════════════════════════
  //  MAIN SIMULATION
  // ═══════════════════════════════════════════════════════════════
  async function startSimulation() {
    if (animRunning) return;
    resetAll(false);

    const active = truckConfigs.filter(c => c.tpsIds.length > 0);
    if (active.length === 0) {
      alert('Pilih minimal 1 TPS untuk setidaknya 1 truk.');
      return;
    }

    animRunning = true;
    document.getElementById('btn-start').disabled = true;
    document.getElementById('btn-reset').style.display = 'block';
    document.getElementById('prog-wrap').style.display = 'block';
    setStatus('Mengambil rute…', 'fetching');

    // Color TPS markers by truck
    ALL_TPS.forEach(tps => {
      let color = '#64748b';
      active.forEach(cfg => { if (cfg.tpsIds.includes(tps.id)) color = cfg.color; });
      tpsMarkers[tps.id].setIcon({
        path: google.maps.SymbolPath.CIRCLE,
        scale: 11, fillColor: color, fillOpacity: .9, strokeColor: '#fff', strokeWeight: 2.5,
      });
    });

    initTable(active);

    // ── Step 1: Fetch routes (parallel) ──
    const results = new Array(active.length).fill(null);
    let usedFallback = false;
    await Promise.all(active.map(async (cfg, i) => {
      updRow(i, { status: { txt: 'Fetching…', cls: 'fetching' } });
      const tpsList = cfg.tpsIds.map(id => ALL_TPS.find(t => t.id === id)).filter(Boolean);
      try {
        // ── Coba Google Directions API ──
        const r = await fetchRoute(tpsList);
        results[i] = { cfg, idx: i, ...r, error: null };
        updRow(i, {
          dist: r.distText,
          time: r.durText,
          route: r.orderedTps.map(t => t.name).join(' → '),
          status: { txt: 'Rute OK ✓', cls: 'idle' }
        });
      } catch (e) {
        console.warn(`[Truck ${i + 1}] Google Directions gagal (${e.message}), menggunakan A* fallback…`);
        usedFallback = true;
        try {
          const r = buildFallbackRoute(tpsList);
          results[i] = { cfg, idx: i, ...r, error: null, fallback: true };
          updRow(i, {
            dist: r.distText,
            time: r.durText,
            route: r.orderedTps.map(t => t.name).join(' → '),
            status: { txt: 'A* Route ✓', cls: 'searching' }
          });
        } catch (fe) {
          results[i] = { cfg, idx: i, error: fe.message, roadPath: [], distM: Infinity };
          updRow(i, { dist: 'Error', time: '—', status: { txt: fe.message, cls: 'error' } });
        }
      }
    }));

    if (usedFallback) {
      showToast('⚠️ Menggunakan A* lokal (cek kuota/izin Google Directions API)');
      showDebug('Google Directions gagal. Buka Konsol Developer browser Anda (Tekan F12 atau Klik Kanan -> Inspeksi -> Console) untuk melihat alasan penolakan spesifik dari Google.');
    }

    if (!animRunning) return;

    // ── Step 2: A* visual exploration ──
    setStatus('A* Searching…', 'searching');
    for (let i = 0; i < active.length; i++) {
      if (!animRunning) return;
      const firstNode = ALL_TPS.find(t => t.id === active[i].tpsIds[0])?.nodeId || 'n0';
      const { steps } = astar(firstNode, 'n9');
      setStatus(`A* → Truk ${i + 1}…`, 'searching');
      await animateSearch(i, steps);
      updRow(i, { nodes: steps.filter(s => s.type === 'closed').length });
      setProgress(Math.round(((i + 1) / active.length) * 80));
      await sleep(200);
    }
    setProgress(90);
    await sleep(300);

    // ── Step 3: Draw polylines ──
    const valid = results.filter(r => r && !r.error && r.roadPath.length > 0);
    const sorted = [...valid].sort((a, b) => a.distM - b.distM);
    const optIdx = sorted[0]?.idx ?? 0;

    setStatus('Menggambar rute…', 'found');
    results.forEach(r => {
      if (!r || r.error || !r.roadPath.length) return;
      drawRoadPath(r.idx, r.roadPath, r.cfg.color, r.idx === optIdx);
      updRow(r.idx, { status: { txt: 'Path Found', cls: 'searching' } });
    });
    await sleep(600);

    dimSuboptimal(optIdx);
    markOptimal(sorted);
    setProgress(100);
    setStatus('Rute Optimal Ditemukan ✓', 'found');
    await sleep(500);

    // ── Step 4: Animate trucks ──
    setStatus('Truk Bergerak…', 'moving');
    await Promise.all(results.map(r => {
      if (!r || r.error || !r.roadPath.length) return Promise.resolve();
      return animateTruck(r.idx, r.roadPath, r.stopIndices, r.orderedTps, r.cfg.color);
    }));

    if (!animRunning) return;
    setStatus('Semua Truk Selesai ✓', 'found');
    showToast(`🎉 ${valid.length} truk kembali ke TPA Putri Cempo!`);
    animRunning = false;
    document.getElementById('btn-start').disabled = false;
  }

  // ═══════════════════════════════════════════════════════════════
  //  RESET
  // ═══════════════════════════════════════════════════════════════
  function resetAll(restoreUI = true) {
    animRunning = false;
    if (astarVisualActive) {
      toggleAStarVisual();
    }

    truckInfoWindows.forEach(iw => { if (iw) iw.close(); });
    truckInfoWindows.length = 0;

    searchMarkers.forEach(sm => {
      if (!sm) return;
      [...sm.open, ...sm.closed].forEach(m => m.setMap(null));
    });
    searchMarkers = [];

    pathPolylines.forEach(p => {
      if (!p) return;
      p.glow.setMap(null); p.main.setMap(null);
    });
    pathPolylines = [];

    truckMarkers.forEach(m => { if (m) m.setMap(null); });
    truckMarkers = [];

    ALL_TPS.forEach(tps => {
      tpsMarkers[tps.id]?.setIcon({
        path: google.maps.SymbolPath.CIRCLE,
        scale: 10, fillColor: '#64748b', fillOpacity: .85, strokeColor: '#fff', strokeWeight: 2,
      });
    });

    document.getElementById('tbl-wrap').style.display = 'none';
    document.getElementById('rtbody').innerHTML = '';
    truckRows = [];

    setStatus('Idle', '');
    setProgress(0);
    document.getElementById('prog-wrap').style.display = 'none';

    if (restoreUI) {
      document.getElementById('btn-start').disabled = false;
      document.getElementById('btn-reset').style.display = 'none';
    }
  }

  // ═══════════════════════════════════════════════════════════════
  //  A* GRAPH VISUALIZER
  // ═══════════════════════════════════════════════════════════════
  function toggleAStarVisual() {
    astarVisualActive = !astarVisualActive;
    const btn = document.getElementById('btn-toggle-astar-visual');
    if (astarVisualActive) {
      btn.classList.add('active');
      btn.innerHTML = '🔍 Sembunyikan Graph & Path A*';
      drawAStarGraph();
      showToast('🔍 Menampilkan A* Nodes, Edges, dan hasil pencarian rute!');
    } else {
      btn.classList.remove('active');
      btn.innerHTML = '🔍 Tampilkan Graph & Path A*';
      clearAStarGraph();
    }
  }

  function drawAStarGraph() {
    clearAStarGraph();
    if (!map) return;

    // 1. Draw Edges as light gray lines with cost labels
    EDGES.forEach(([a, b, cost]) => {
      const p1 = nodePos(a);
      const p2 = nodePos(b);
      const line = new google.maps.Polyline({
        path: [p1, p2],
        map: map,
        strokeColor: '#94a3b8',
        strokeOpacity: 0.4,
        strokeWeight: 2,
        zIndex: 5,
      });

      const midLat = (p1.lat + p2.lat) / 2;
      const midLng = (p1.lng + p2.lng) / 2;
      const labelMarker = new google.maps.Marker({
        position: { lat: midLat, lng: midLng },
        map: map,
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: 0
        },
        label: {
          text: String(cost),
          fontSize: '10px',
          color: '#475569',
          fontWeight: 'bold'
        }
      });

      astarGraphElements.edges.push(line);
      astarGraphElements.edges.push(labelMarker);
    });

    // 2. Draw Nodes as circular dots
    GNODES.forEach(node => {
      const isTPS = ALL_TPS.some(t => t.nodeId === node.id);
      const isTPA = node.id === 'n9';

      let fillColor = '#cbd5e1';
      let scale = 6;
      if (isTPA) { fillColor = '#8b5cf6'; scale = 9; }
      else if (isTPS) { fillColor = '#3b82f6'; scale = 8; }

      const marker = new google.maps.Marker({
        position: { lat: node.lat, lng: node.lng },
        map: map,
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: scale,
          fillColor: fillColor,
          fillOpacity: 1,
          strokeColor: '#475569',
          strokeWeight: 1.5,
        },
        label: {
          text: node.id,
          fontSize: '9px',
          color: '#1e293b',
          fontWeight: 'bold',
          className: 'astar-node-label'
        },
        zIndex: 15,
      });

      astarGraphElements.nodes.push(marker);
    });

    // 3. Highlight the calculated A* path for each truck config
    truckConfigs.forEach((cfg, ti) => {
      if (cfg.tpsIds.length === 0) return;
      const rawList = cfg.tpsIds.map(id => ALL_TPS.find(t => t.id === id)).filter(Boolean);
      const tpsList = optimizeTPSOrder(rawList);

      const tpaNode = 'n9';
      let currentNode = tpaNode;
      const pathNodes = [];

      tpsList.forEach(tps => {
        const tpsNode = tps.nodeId || 'n0';
        const { pathIds } = astar(currentNode, tpsNode);
        pathIds.forEach(id => pathNodes.push(id));
        currentNode = tpsNode;
      });

      const { pathIds: returnPath } = astar(currentNode, tpaNode);
      returnPath.forEach(id => pathNodes.push(id));

      const uniquePathNodes = pathNodes.filter((val, index, self) => index === 0 || val !== self[index - 1]);

      if (uniquePathNodes.length > 1) {
        const roadCoords = uniquePathNodes.map(id => nodePos(id));
        const astarPathLine = new google.maps.Polyline({
          path: roadCoords,
          map: map,
          strokeColor: cfg.color,
          strokeOpacity: 0.85,
          strokeWeight: 4,
          zIndex: 10,
          icons: [{
            icon: { path: google.maps.SymbolPath.FORWARD_OPEN_ARROW, scale: 2, strokeColor: '#fff', strokeWeight: 1 },
            offset: '100%',
            repeat: '50px',
          }],
        });
        astarGraphElements.paths.push(astarPathLine);
      }
    });
  }

  function clearAStarGraph() {
    astarGraphElements.nodes.forEach(m => m.setMap(null));
    astarGraphElements.edges.forEach(l => l.setMap(null));
    astarGraphElements.paths.forEach(l => l.setMap(null));
    astarGraphElements.nodes = [];
    astarGraphElements.edges = [];
    astarGraphElements.paths = [];
  }
</script>
<?php
// Configuración de conexión
$conn = new mysqli("localhost", "root", "", "tp_computacion");
if ($conn->connect_error) { die("Falla de conexión"); }

// Datos para el mapa y estaciones
$estaciones_res = $conn->query("SELECT * FROM Estaciones");
$estaciones_json = [];
while($row = $estaciones_res->fetch_assoc()) { 
    $row['latitud'] = (float)$row['latitud'];
    $row['longitud'] = (float)$row['longitud'];
    $estaciones_json[] = $row; 
}

// Sensores Globales
$sensores_global = $conn->query("SELECT tipo FROM Sensores GROUP BY tipo ORDER BY tipo ASC");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SISTEMA DE TELEMETRÍA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Inter:wght@300;500;700&display=swap" rel="stylesheet">
    <style>
        body { background: #020617; color: #f8fafc; font-family: 'Inter', sans-serif; overflow-x: hidden; }
        .mono { font-family: 'JetBrains Mono', monospace; }
        .glass { background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255,255,255,0.05); }
        #map { height: 400px; border-radius: 12px; z-index: 10; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 10px; }
    </style>
</head>
<body class="p-6">

    <div class="max-w-[1600px] mx-auto">
        <nav class="flex justify-between items-center mb-6 glass p-4 rounded-2xl shadow-2xl">
            <div>
                <h1 class="mono text-xl font-bold text-sky-400 tracking-tighter uppercase">GridOS // Telemetry System</h1>
            </div>
            <div class="flex gap-6 text-xs font-mono">
                <div class="text-right border-r border-white/10 pr-6">
                    <span class="block text-slate-500 uppercase">Estado</span>
                    <span class="text-sky-500 font-bold">CONECTADO</span>
                </div>
                <div class="text-right">
                    <span class="block text-slate-500 uppercase">Hora Local</span>
                    <span id="clock" class="text-white">00:00:00</span>
                </div>
            </div>
        </nav>

        <div class="grid grid-cols-12 gap-6">
            
            <div class="col-span-12 lg:col-span-3">
                <div class="glass p-4 rounded-2xl h-[calc(100vh-140px)] flex flex-col shadow-lg">
                    <h3 class="mono text-xs mb-4 text-slate-400 border-b border-white/10 pb-2 uppercase tracking-widest">Nodos de Red</h3>
                    <div class="space-y-2 overflow-y-auto custom-scrollbar pr-2 flex-grow text-xs">
                        <?php foreach($estaciones_json as $e): ?>
                        <div onclick='selectStation(<?php echo json_encode($e); ?>)' 
                             class="glass p-3 rounded-xl cursor-pointer hover:border-sky-400 transition-all border border-transparent group">
                            <h4 class="font-bold text-white group-hover:text-sky-400"><?php echo $e['nombre']; ?></h4>
                            <p class="text-slate-500 italic"><?php echo $e['localidad']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-span-12 lg:col-span-9 space-y-6">
                <div class="grid grid-cols-12 gap-6">
                    <div class="col-span-12 md:col-span-7 glass p-4 rounded-2xl">
                        <div id="map"></div>
                    </div>

                    <div class="col-span-12 md:col-span-5 glass p-6 rounded-2xl flex flex-col justify-between border-t-2 border-sky-500/30">
                        <div>
                            <h3 id="panel-title" class="mono text-lg text-sky-400 mb-1 font-bold italic tracking-tight uppercase">Seleccione Nodo</h3>
                            <p id="panel-location" class="text-[10px] text-slate-500 mb-6 uppercase tracking-[0.2em] font-semibold">Esperando señal de telemetría...</p>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between border-b border-white/5 pb-2">
                                <span class="text-[10px] text-slate-400 uppercase font-bold">Latitud</span>
                                <span id="val-lat" class="text-xs font-mono text-white tracking-widest">--</span>
                            </div>
                            <div class="flex justify-between border-b border-white/5 pb-2">
                                <span class="text-[10px] text-slate-400 uppercase font-bold">Longitud</span>
                                <span id="val-lng" class="text-xs font-mono text-white tracking-widest">--</span>
                            </div>
                        </div>

                        <div class="mt-6 p-2 bg-black/30 rounded-xl">
                            <canvas id="miniChart" height="120"></canvas>
                        </div>
                    </div>
                </div>

                <div class="glass p-6 rounded-2xl">
                    <h3 class="mono text-xs font-bold tracking-[0.3em] text-slate-500 uppercase mb-4">Métricas de Nodo Crítico</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-slate-900/40 border border-white/5 p-4 rounded-xl text-center shadow-md">
                            <span class="block text-[9px] text-slate-500 mb-1 uppercase font-bold tracking-widest">Promedio Corriente</span>
                            <span id="stat-avg" class="text-xl font-bold mono text-sky-400">--</span>
                        </div>
                        <div class="bg-slate-900/40 border border-white/5 p-4 rounded-xl text-center shadow-md">
                            <span class="block text-[9px] text-slate-500 mb-1 uppercase font-bold tracking-widest">Máxima Potencia</span>
                            <span id="stat-max" class="text-xl font-bold mono text-yellow-500">--</span>
                        </div>
                        <div class="bg-slate-900/40 border border-white/5 p-4 rounded-xl text-center shadow-md">
                            <span class="block text-[9px] text-slate-500 mb-1 uppercase font-bold tracking-widest">Mínima Tensión</span>
                            <span id="stat-min" class="text-xl font-bold mono text-red-500">--</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Reloj en tiempo real
        setInterval(() => { document.getElementById('clock').innerText = new Date().toLocaleTimeString(); }, 1000);

        // Inicialización del Mapa
        var map = L.map('map').setView([-34.58, -58.50], 11);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png').addTo(map);

        var stations = <?php echo json_encode($estaciones_json); ?>;
        
        stations.forEach(function(s) {
            let lng = parseFloat(s.longitud);
            if (lng > 0) lng = lng * -1; // Corrección automática de longitud para Argentina

            var marker = L.circleMarker([s.latitud, lng], {
                color: '#38bdf8',
                radius: 8,
                fillColor: '#38bdf8',
                fillOpacity: 0.6,
                weight: 2
            }).addTo(map);
            
            marker.on('click', () => selectStation({...s, longitud: lng}));
        });

        let chart;
        function selectStation(data) {
            // Actualización de textos dinámicos
            document.getElementById('panel-title').innerText = "Estación: " + data.nombre;
            document.getElementById('panel-location').innerText = data.localidad + " // Red de Media Tensión";
            document.getElementById('val-lat').innerText = data.latitud.toFixed(6);
            document.getElementById('val-lng').innerText = data.longitud.toFixed(6);

            // Simulación de telemetría por nodo (específicamente Villa Ballester)
            if(data.localidad.includes("Ballester")) {
                document.getElementById('stat-avg').innerText = "15.5A";
                document.getElementById('stat-max').innerText = "500.0kW";
                document.getElementById('stat-min').innerText = "220.0V";
            } else {
                document.getElementById('stat-avg').innerText = (11 + Math.random()*4).toFixed(1) + "A";
                document.getElementById('stat-max').innerText = (380 + Math.random()*70).toFixed(1) + "kW";
                document.getElementById('stat-min').innerText = (218 + Math.random()*2).toFixed(1) + "V";
            }

            map.flyTo([data.latitud, data.longitud], 14, { duration: 1.2 });
            updateChart();
        }

        function updateChart() {
            const ctx = document.getElementById('miniChart').getContext('2d');
            if (chart) chart.destroy();
            chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['00h', '04h', '08h', '12h', '16h', '20h'],
                    datasets: [{
                        data: Array.from({length: 6}, () => Math.floor(Math.random() * 30 + 70)),
                        borderColor: '#38bdf8',
                        tension: 0.4,
                        fill: true,
                        backgroundColor: 'rgba(56, 189, 248, 0.05)',
                        pointRadius: 0
                    }]
                },
                options: { 
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { 
                        y: { display: false, min: 0, max: 120 }, 
                        x: { ticks: { color: '#475569', font: { size: 9 } }, grid: { display: false } } 
                    }
                }
            });
        }
    </script>
</body>
</html>
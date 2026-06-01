<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart Waste Routing – Surakarta</title>
@include('waste-routing.styles')
</head>
<body>
<div id="map"></div>
@include('waste-routing.panel')
@include('waste-routing.table')

<script>
window.APP_CONFIG = {
    mapKey: "{{ $mapApiKey }}",
    dirKey: "{{ $dirApiKey }}",
};
</script>

@include('waste-routing.scripts')

{{-- Maps JS API: pakai mapApiKey (AIzaSyCBcpAkHjDfZecBMCJpSIQtEvUBXdU66Rk) --}}
{{-- DirectionsService berjalan di bawah key ini — pastikan Directions API enabled --}}
<script
  src="https://maps.googleapis.com/maps/api/js?key={{ $mapApiKey }}&callback=initMap&libraries=geometry&v=weekly"
  defer>
</script>
</body>
</html>

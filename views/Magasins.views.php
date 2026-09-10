<?php require('partials/headers_.php'); ?>
        <!-- End of Header -->


        <!-- Start of Main -->
        <main class="main">
            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav">
                <div class="container">
                    <ul class="breadcrumb bb-no">
                        <li><a href="demo1.html">Accueil</a></li>
                        <li><a href="#">Vendeur</a></li>
                        
                        <li>Liste des magasins</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Pgae Contetn -->




  <div class="page-content mb-8">
                <div class="container">
                    <div class="vendor-wcfm-map br-sm mb-6">
                        <div class="google-map" id="googlemaps"></div>
                    </div>
                    <!-- End of Vendor Map -->

                    <div class="row gutter-lg">
                        <aside class="sidebar vendor-sidebar sticky-sidebar-wrapper left-sidebar sidebar-fixed">
                            <div class="sidebar-overlay"></div>
                            <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
                            <a href="#" class="sidebar-toggle"><i class="fas fa-chevron-right"></i></a>
                            <div class="sidebar-content">
                                <div class="sticky-sidebar">
                                     <form id="filter-form">
                                    <div class="widget widget-search-form">
                                        <div class="widget-body">
                                            
                                            
                                                 <input type="text" name="search" class="form-control mb-2" placeholder="Rechercher une boutique...">
                                           
                                        </div>
                                    </div>
                                    <!-- End of Widget -->

                                    <div class="widget widget-filter">
                                        <h4 class="widget-title">Filter By Category</h4>
                                        <div class="widget-body">
                                            
                                                <select name="type_boutique" class="form-control mb-2">
                                    <option value="">Tous les types</option>
                                    <?php
                                    $countries = $pdo->query("SELECT * FROM type_boutique ORDER BY type_boutique_nom ASC")->fetchAll();
                                    foreach ($countries as $country) {
                                        echo "<option value='{$country['id']}'>{$country['type_boutique_nom']}</option>";
                                    }
                                    ?>
                                </select>
                                          
                                        </div>
                                    </div>
                                    <!-- End of Widget -->

                                    <div class="widget widget-filter">
                                        <h4 class="widget-title">Filter By Location</h4>
                                        <div class="widget-body">
                                            
                                                  <select name="pays" class="form-control mb-2">
                                    <option value="">Tous les pays</option>
                                    <?php
                                    $countries = $pdo->query("SELECT * FROM tbl_country ORDER BY country_name ASC")->fetchAll();
                                    foreach ($countries as $country) {
                                        echo "<option value='{$country['country_id']}'>{$country['country_name']}</option>";
                                    }
                                    ?>
                                </select>
                                          
                                           
                                            
                                           
                                                <input type="text" name="ville" class="form-control mb-2" placeholder="Ville">
                                           <button type="submit" class="btn btn-primary btn-rounded w-100">Filtrer</button>
                                        </div>
                                    </div>
                                    <!-- End of Widget -->
                                 
                                </div>
                                <!-- End of Sticky Sidebar -->
                            </div>
                            <!-- End of Sidebar Content -->
                        </aside>
                        <!-- End of Sidebar -->

                        <div class="main-content">
                            <div class="toolbox wcfm-toolbox">
                                <div class="toolbox-left">
                                    
                                     <!--   <select name="orderby" class="form-control mb-2">
                                    <option value="new-old">Nouveau au plus ancien</option>
                                    <option value="old-new">Ancien au plus récent</option>
                                    <option value="a-z">A → Z</option>
                                    <option value="z-a">Z → A</option>
                                </select>-->


                                     </form>
                                </div>
                                
                            </div>
                            <!-- End of Toolbox -->

                           

<div id="boutique-container" class="row cols-sm-2"></div>

                                
                                

                                
                              






                        </div>
                        <!-- End of Main Content -->
                    </div>
                </div>
            </div>


            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Fonction pour charger les boutiques
    function loadBoutiques() {
        $.ajax({
            url: "fetch_boutiques.php",
            type: "GET",
            data: $("#filter-form").serialize(),
            beforeSend: function() {
                $("#boutique-container").html("<p>Chargement...</p>");
            },
            success: function(data) {
                $("#boutique-container").html(data);
            }
        });
    }

    // Chargement initial
    loadBoutiques();

    // Quand le formulaire change
    $("#filter-form").on("submit", function(e) {
        e.preventDefault();
        loadBoutiques();
    });

    // Filtrage instantané sur champ texte
    $("#filter-form input, #filter-form select").on("change keyup", function() {
        loadBoutiques();
    });
});
</script>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->

        <!-- Start of Footer -->
       <?php  require('partials/footer.php');?>
    <!-- End of Mobile Menu -->

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/jquery.plugin/jquery.plugin.min.js"></script>
    <script src="assets/vendor/sticky/sticky.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/jquery.gmap/jquery.gmap.min.js"></script>
    <script src="assets/vendor/nouislider/nouislider.min.js"></script>

    <!-- Main JS -->
    <script src="assets/js/main.min.js"></script>
    <!-- Switch to Leaflet (OpenStreetMap) for maps - no Google API key required -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <style>#googlemaps{height:420px;border-radius:8px;}</style>
    <script>
        <?php
        // Try to get coordinates of the connected user from session or DB (best-effort).
        $defaultLat = 40.75198;
        $defaultLng = -73.96978;
        $userLat = $defaultLat;
        $userLng = $defaultLng;
        $userLabel = 'Position par défaut';

        if (!empty($_SESSION['customer'])) {
            $sess = $_SESSION['customer'];
            if (!empty($sess['latitude']) && !empty($sess['longitude'])) {
                $userLat = $sess['latitude'];
                $userLng = $sess['longitude'];
                $userLabel = $sess['cust_name'] ?? $sess['cust_email'] ?? 'Vous';
            }
        }
        ?>

        var initLatitude = <?php echo json_encode($userLat); ?>;
        var initLongitude = <?php echo json_encode($userLng); ?>;
        var initLabel = <?php echo json_encode($userLabel); ?>;

        // initialize leaflet map
        var map = L.map('googlemaps').setView([initLatitude, initLongitude], 13);

        // OSM tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>'
        }).addTo(map);

        var userMarker = null;
        var accuracyCircle = null;

        function showUserPosition(lat, lng, accuracy, label){
            if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
            if (accuracyCircle) { map.removeLayer(accuracyCircle); accuracyCircle = null; }
            userMarker = L.marker([lat, lng]).addTo(map).bindPopup((label||'Vous êtes ici') + '<br>Lat: '+lat.toFixed(6)+', Lng: '+lng.toFixed(6)+'<br>Accuracy: '+(accuracy?accuracy.toFixed(1):'n/a')+' m');
            if (accuracy && !isNaN(accuracy)) {
                accuracyCircle = L.circle([lat, lng], { radius: accuracy, color: '#2b8cbe', opacity:0.3, fillOpacity:0.08 }).addTo(map);
            }
            userMarker.openPopup();
        }

        // --- Enhanced geolocation: sampling + retries for better precision ---
        var geoSamples = [];
        var geoWatchId = null;
        var geoMaxSamples = 6; // collect up to N samples
        var geoDesiredAccuracy = 30; // meters - you can change this
        var geoTimeoutMs = 10000; // stop after 10s if no good sample

        // debug panel
        (function(){
            var dbg = document.createElement('div');
            dbg.id = 'map-debug-panel';
            dbg.style.position = 'absolute'; dbg.style.right = '12px'; dbg.style.bottom = '12px'; dbg.style.zIndex = 1000;
            dbg.style.background = 'rgba(255,255,255,0.95)'; dbg.style.padding = '8px'; dbg.style.borderRadius = '6px'; dbg.style.boxShadow = '0 2px 8px rgba(0,0,0,0.15)';
            dbg.style.fontSize = '13px'; dbg.style.minWidth = '200px';
            dbg.innerHTML = '<div style="margin-bottom:6px;font-weight:600">Géolocalisation</div>'+
                '<div id="dbg-state">Etat: <em>initial</em></div>'+
                '<div id="dbg-pos">Pos: -</div>'+
                '<div id="dbg-acc">Accuracy: -</div>'+
                '<div id="dbg-samples">Samples: 0</div>'+
                '<div style="margin-top:6px;text-align:right"><button id="dbg-retry" class="btn">Retry</button></div>';
            document.body.appendChild(dbg);
            document.getElementById('dbg-retry').addEventListener('click', function(){ startGeoSampling(true); });
        })();

        function updateDebug(state, pos, acc){
            var s = document.getElementById('dbg-state'); if(s) s.innerHTML = 'Etat: <em>'+state+'</em>';
            var p = document.getElementById('dbg-pos'); if(p) p.innerHTML = 'Pos: ' + (pos?pos.latitude.toFixed(6)+', '+pos.longitude.toFixed(6):'-');
            var a = document.getElementById('dbg-acc'); if(a) a.innerHTML = 'Accuracy: ' + (acc?acc.toFixed(1)+' m':'-');
            var n = document.getElementById('dbg-samples'); if(n) n.innerHTML = 'Samples: ' + geoSamples.length;
        }

        function pickBestSample(){
            if (!geoSamples.length) return null;
            // pick sample with smallest accuracy
            var best = geoSamples.reduce(function(prev,curr){ return (prev.accuracy<=curr.accuracy)?prev:curr; });
            return best;
        }

        function stopGeoWatch(){
            if (geoWatchId !== null) { navigator.geolocation.clearWatch(geoWatchId); geoWatchId = null; }
        }

        function startGeoSampling(force){
            geoSamples = [];
            updateDebug('starting', null, null);
            stopGeoWatch();
            if (!navigator.geolocation) { updateDebug('unsupported', null, null); map.setView([initLatitude, initLongitude], 13); showUserPosition(initLatitude, initLongitude, null, initLabel || 'Position'); return; }

            var startedAt = Date.now();
            geoWatchId = navigator.geolocation.watchPosition(function(p){
                var sample = { latitude: p.coords.latitude, longitude: p.coords.longitude, accuracy: p.coords.accuracy, timestamp: p.timestamp };
                geoSamples.push(sample);
                updateDebug('collecting', sample, sample.accuracy);
                // if sample is good enough, stop early
                if (sample.accuracy <= geoDesiredAccuracy && geoSamples.length>=1) {
                    stopGeoWatch();
                    var best = pickBestSample();
                    map.setView([best.latitude, best.longitude], 15);
                    showUserPosition(best.latitude, best.longitude, best.accuracy, initLabel || 'Vous êtes ici');
                    updateDebug('good sample', best, best.accuracy);
                } else if (geoSamples.length >= geoMaxSamples || (Date.now()-startedAt) > geoTimeoutMs) {
                    // stop and pick best available
                    stopGeoWatch();
                    var best = pickBestSample() || { latitude: initLatitude, longitude: initLongitude, accuracy: null };
                    map.setView([best.latitude, best.longitude], (best.accuracy?15:13));
                    showUserPosition(best.latitude, best.longitude, best.accuracy, initLabel || 'Vous êtes ici');
                    updateDebug('stopped - best selected', best, best.accuracy);
                }
            }, function(err){
                console.warn('Geolocation error', err);
                updateDebug('error: '+(err.message||err.code), null, null);
                stopGeoWatch();
                map.setView([initLatitude, initLongitude], 13);
                showUserPosition(initLatitude, initLongitude, null, initLabel || 'Position');
            }, { enableHighAccuracy: true, timeout: 5000, maximumAge: 0 });
        }

        // start sampling on load
        startGeoSampling(false);

        function relocalize(){ startGeoSampling(true); }

        var locateBtn = L.control({position: 'topright'});
        locateBtn.onAdd = function(){
            var el = L.DomUtil.create('div','leaflet-bar leaflet-control');
            el.style.background = '#fff'; el.style.padding = '6px'; el.style.cursor='pointer'; el.title='Recentrer sur ma position';
            el.innerHTML = '<i class="fas fa-crosshairs"></i>';
            L.DomEvent.on(el,'click',relocalize);
            return el;
        };
        locateBtn.addTo(map);

    </script>

</body>
</html>
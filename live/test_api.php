<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>✅ Test Direct API</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #2c3e50; color: #ecf0f1; }
        .box { background: #34495e; padding: 15px; margin: 10px 0; border-radius: 8px; }
        .success { border-left: 4px solid #2ecc71; }
        .error { border-left: 4px solid #e74c3c; }
        button { padding: 10px 20px; margin: 5px; background: #3498db; color: white; border: none; cursor: pointer; border-radius: 4px; }
        button:hover { background: #2980b9; }
        pre { background: #1a1a1a; padding: 10px; overflow-x: auto; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>✅ Test Direct des API</h1>
    
    <div class="box">
        <h2>🎯 Test 1: Get Intervention Broadcast</h2>
        <button onclick="testBroadcast()">Tester</button>
        <div id="result1"></div>
    </div>
    
    <div class="box">
        <h2>🎯 Test 2: Debug Viewers</h2>
        <button onclick="testDebug()">Tester</button>
        <div id="result2"></div>
    </div>
    
    <div class="box">
        <h2>🎯 Test 3: Track View</h2>
        <button onclick="testTrack()">Tester</button>
        <div id="result3"></div>
    </div>
    
    <div class="box">
        <h2>🎯 Test 4: Active Lives</h2>
        <button onclick="testLives()">Tester</button>
        <div id="result4"></div>
    </div>
    
    <script>
        async function testBroadcast() {
            const div = document.getElementById('result1');
            div.innerHTML = '<p>⏳ Test en cours...</p>';
            
            try {
                const response = await fetch('../livekite/get_intervention_broadcast.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    div.innerHTML = `<pre>${JSON.stringify(data, null, 2)}</pre>`;
                    div.parentElement.className = data.success ? 'box success' : 'box error';
                } catch(e) {
                    div.innerHTML = `<p style="color:#e74c3c">❌ Erreur JSON</p><pre>${text}</pre>`;
                    div.parentElement.className = 'box error';
                }
            } catch(error) {
                div.innerHTML = `<p style="color:#e74c3c">❌ ${error.message}</p>`;
                div.parentElement.className = 'box error';
            }
        }
        
        async function testDebug() {
            const div = document.getElementById('result2');
            div.innerHTML = '<p>⏳ Test en cours...</p>';
            
            try {
                const response = await fetch('livekite/debug_intervention_viewers.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    div.innerHTML = `<pre>${JSON.stringify(data, null, 2)}</pre>`;
                    div.parentElement.className = data.success !== false ? 'box success' : 'box error';
                } catch(e) {
                    div.innerHTML = `<p style="color:#e74c3c">❌ Erreur JSON</p><pre>${text}</pre>`;
                    div.parentElement.className = 'box error';
                }
            } catch(error) {
                div.innerHTML = `<p style="color:#e74c3c">❌ ${error.message}</p>`;
                div.parentElement.className = 'box error';
            }
        }
        
        async function testTrack() {
            const div = document.getElementById('result3');
            div.innerHTML = '<p>⏳ Test en cours...</p>';
            
            try {
                const response = await fetch('livekite/track_intervention_view.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        session_id: 1,
                        viewer_id: 18,
                        action: 'view'
                    })
                });
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    div.innerHTML = `<pre>${JSON.stringify(data, null, 2)}</pre>`;
                    div.parentElement.className = data.success ? 'box success' : 'box error';
                } catch(e) {
                    div.innerHTML = `<p style="color:#e74c3c">❌ Erreur JSON</p><pre>${text}</pre>`;
                    div.parentElement.className = 'box error';
                }
            } catch(error) {
                div.innerHTML = `<p style="color:#e74c3c">❌ ${error.message}</p>`;
                div.parentElement.className = 'box error';
            }
        }
        
        async function testLives() {
            const div = document.getElementById('result4');
            div.innerHTML = '<p>⏳ Test en cours...</p>';
            
            try {
                const response = await fetch('../boutique/admin_fin/inc/get_active_lives.php');
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    div.innerHTML = `<pre>${JSON.stringify(data, null, 2)}</pre>`;
                    div.parentElement.className = data.success ? 'box success' : 'box error';
                    
                    if(data.lives && data.lives.length > 0) {
                        const live = data.lives[0];
                        div.innerHTML += `<p style="color:#2ecc71">✅ Live trouvé!</p>`;
                        div.innerHTML += `<a href="index.php?live_id=${live.live_id}&seller_id=${live.seller_id}" 
                                            style="display:inline-block; padding:10px 20px; background:#2ecc71; color:white; text-decoration:none; border-radius:4px; margin-top:10px;">
                                            ▶️ Ouvrir le Live
                                          </a>`;
                    }
                } catch(e) {
                    div.innerHTML = `<p style="color:#e74c3c">❌ Erreur JSON</p><pre>${text}</pre>`;
                    div.parentElement.className = 'box error';
                }
            } catch(error) {
                div.innerHTML = `<p style="color:#e74c3c">❌ ${error.message}</p>`;
                div.parentElement.className = 'box error';
            }
        }
        
        // Auto test au chargement
        window.onload = () => {
            testBroadcast();
            setTimeout(testDebug, 500);
            setTimeout(testLives, 1000);
        };
    </script>
</body>
</html>

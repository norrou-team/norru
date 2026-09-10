<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Live Commerce Test</title>
<style>
body, html { margin:0; padding:0; height:100%; font-family: Arial; background:#000; overflow:hidden; }
#liveFeed { height:100vh; overflow-y: scroll; scroll-snap-type: y mandatory; scroll-behavior: smooth; }
.live-video { position: relative; height:100vh; scroll-snap-align: start; display:flex; justify-content:flex-end; align-items:flex-end; }
.live-video video { width:100%; height:100%; object-fit:cover; flex:1; }
.overlay { position:absolute; bottom:20px; right:20px; color:#fff; background: rgba(0,0,0,0.45); padding:10px; border-radius:8px; max-width:300px; }
.overlay h3 { margin:0 0 10px; font-size:18px; }
.product { margin-bottom:8px; }
.product button { padding:6px 10px; background:#ff3b30; color:#fff; border:none; border-radius:5px; cursor:pointer; }
.pinned { border:2px solid yellow; padding:5px; border-radius:5px; }
</style>
</head>
<body>

<div id="liveFeed">Chargement des lives...</div>

<script>
const liveFeed = document.getElementById('liveFeed');

function addToCart(id){ alert('Produit ajouté: '+id); }

function handleVisibility(videos){
    videos.forEach(v=>{
        const rect=v.getBoundingClientRect();
        if(rect.top>=0 && rect.bottom<=window.innerHeight) v.play();
        else v.pause();
    });
}

// JSON récupéré
const data = [
{ "live_id": "10", "title": "Live T-Shirt", "started_at": "2026-01-16 22:12:40", "products": [ { "p_name": "Men's Ultra Cotton T-Shirt, Multipack", "live_product_id": "8", "price_live": "9.99", "stock_live": "50", "is_pinned": "1" } ], "video": "/assets/fake-live3.mp4" },
{ "live_id": "11", "title": "Live Chaussures", "started_at": "2026-01-16 22:12:40", "products": [ { "p_name": "Soft Classic Sneaker", "live_product_id": "10", "price_live": "49.99", "stock_live": "20", "is_pinned": "1" }, { "p_name": "Men's Ultra Cotton T-Shirt, Multipack", "live_product_id": "11", "price_live": "9.99", "stock_live": "50", "is_pinned": "0" } ], "video": "/assets/fake-live3.mp4" }
];

// Affichage
liveFeed.innerHTML='';
data.forEach(live=>{
    let productsHTML='';
    live.products.forEach(p=>{
        productsHTML+=`<div class="product ${p.is_pinned==1?'pinned':''}">
            <p>${p.p_name} - $${p.price_live} | Stock: ${p.stock_live}</p>
            <button onclick="addToCart(${p.live_product_id})">Ajouter</button>
        </div>`;
    });
    const div=document.createElement('div');
    div.className='live-video';
    div.innerHTML=`
        <video autoplay muted loop playsinline src="${live.video}"></video>
        <div class="overlay">
            <h3>${live.title}</h3>
            ${productsHTML}
        </div>
    `;
    liveFeed.appendChild(div);
});

const videos=document.querySelectorAll('video');
handleVisibility(videos);
window.addEventListener('scroll',()=>handleVisibility(videos));
</script>

</body>
</html>

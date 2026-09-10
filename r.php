<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Kimrah – Recherche intelligente</title>

<!-- jQuery + jQuery UI -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">

<style>
body{font-family:Arial;background:#f6f6f6;padding:20px}
.header-search{display:flex;gap:6px;align-items:center}
#q{width:420px;padding:10px;font-size:15px}
button,input[type=file]{padding:8px}
#results{background:#fff;margin-top:10px;border-radius:6px}

.result-section{border-bottom:1px solid #eee;padding:8px}
.result-item{display:flex;gap:10px;padding:6px;cursor:pointer}
.result-item:hover{background:#f1f1f1}
.result-item img{width:60px;height:60px;object-fit:cover;border-radius:4px}
.info{display:flex;flex-direction:column;font-size:13px}
.score-bar{height:6px;background:#ddd;border-radius:3px;width:100px}
.score-fill{height:6px;background:#ff9800;border-radius:3px}
.badge{font-size:10px;background:#ff5722;color:#fff;padding:2px 5px;border-radius:4px;width:max-content}
.type-badge{font-size:10px;background:#ddd;padding:2px 5px;border-radius:4px}
</style>
</head>

<body>

<h2>🔍 Recherche intelligente Kimrah</h2>

<form id="searchForm" class="header-search">
    <input type="text" id="q" placeholder="Que cherchez-vous ?" autocomplete="off">
    <button type="submit">🔍</button>
    <input type="file" id="imageInput" title="Recherche par image">
    <button type="button" id="voiceSearchBtn">🎤</button>
</form>

<div id="results"></div>

<script>
const API_URL = "http://127.0.0.1:8000/search";

/* ===========================
   AFFICHAGE DES RÉSULTATS
=========================== */
function renderResults(data){
    const box = $("#results").empty();

    if(!data.products || data.products.length===0){
        box.html("<p>Aucun résultat trouvé</p>");
        return;
    }

    const section = $('<div class="result-section"><h4>Produits</h4></div>');

    data.products.forEach(p=>{
        const html = `
        <div class="result-item" onclick="window.location='boutique/detail.php?id=${p.p_id}'">
            <img src="boutique/admin_fin/assets/uploads/${p.p_featured_photo}"
                 onerror="this.src='https://via.placeholder.com/60'">
            <div class="info">
                <strong>${p.p_name}</strong>
                <span>${p.p_current_price} FCFA</span>
                <span>Boutique : ${p.nom_boutique}</span>
                <span>Catégorie : ${p.tcat_name} › ${p.mcat_name}</span>
                <span class="badge">${p.type_boutique_nom}</span>
                <div class="score-bar">
                    <div class="score-fill" style="width:${Math.min(p.score,100)}%"></div>
                </div>
            </div>
        </div>`;
        section.append(html);
    });

    box.append(section);
}

/* ===========================
   RECHERCHE TEXTE / IMAGE
=========================== */
function search(keyword,imageBase64=null){
    const payload = {
        keyword: keyword,
        image_base64: imageBase64,
        limit: 10
    };

    $.ajax({
        url: API_URL,
        type: "POST",
        contentType: "application/json",
        data: JSON.stringify(payload),
        success: renderResults,
        error: e => console.error(e)
    });
}

/* ===========================
   SUBMIT TEXTE
=========================== */
$("#searchForm").on("submit",function(e){
    e.preventDefault();
    search($("#q").val());
});

/* ===========================
   IMAGE SEARCH
=========================== */
$("#imageInput").on("change",function(){
    const file = this.files[0];
    if(!file) return;
    const reader = new FileReader();
    reader.onload = e => search($("#q").val(), e.target.result);
    reader.readAsDataURL(file);
});

/* ===========================
   AUTOCOMPLETE
=========================== */
$("#q").autocomplete({
    minLength:1,
    source:function(req,res){
        $.ajax({
            url: API_URL,
            type:"POST",
            contentType:"application/json",
            data: JSON.stringify({keyword:req.term,limit:6}),
            success:function(data){
                const items = [];
                data.products?.forEach(p=>{
                    items.push({
                        label:p.p_name,
                        value:p.p_name,
                        id:p.p_id
                    });
                });
                res(items);
            }
        });
    },
    select:function(e,ui){
        window.location="boutique/detail.php?id="+ui.item.id;
    }
});

/* ===========================
   RECHERCHE VOCALE
=========================== */
if('webkitSpeechRecognition' in window){
    const rec = new webkitSpeechRecognition();
    rec.lang="fr-FR";
    rec.onresult=e=>{
        $("#q").val(e.results[0][0].transcript);
        search($("#q").val());
    };
    $("#voiceSearchBtn").click(()=>rec.start());
}
</script>

</body>
</html>

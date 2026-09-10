<?php
// index.php
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Kimrah - Recherche intelligente</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f5f7fa;padding:40px 20px;}

.header-search{
    display:flex;
    gap:10px;
    align-items:center;
    background:#fff;
    padding:15px 20px;
    border-radius:50px;
    box-shadow:0 4px 20px rgba(0,0,0,0.08);
    max-width:800px;
    margin:0 auto 30px;
    transition:box-shadow 0.3s;
}
.header-search:focus-within{box-shadow:0 6px 30px rgba(0,0,0,0.15);}

#q{
    flex:1;
    border:none;
    outline:none;
    padding:10px 15px;
    font-size:16px;
    color:#333;
}
#q::placeholder{color:#aaa;}

.btn-search{
    background:#ff5a00;
    border:none;
    border-radius:50%;
    width:45px;
    height:45px;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    transition:all 0.3s;
    color:#fff;
    font-size:18px;
}
.btn-search:hover{background:#ff7a20;transform:scale(1.05);}

#imageInput{
    display:none;
}
.btn-image{
    background:#4a90e2;
    border:none;
    border-radius:50%;
    width:45px;
    height:45px;
    cursor:pointer;
    transition:all 0.3s;
    font-size:20px;
}
.btn-image:hover{background:#357abd;transform:scale(1.05);}

#voiceSearchBtn{
    background:#34c759;
    border:none;
    border-radius:50%;
    width:45px;
    height:45px;
    cursor:pointer;
    transition:all 0.3s;
    font-size:22px;
}
#voiceSearchBtn:hover{background:#28a745;transform:scale(1.05);}
#voiceSearchBtn.listening{animation:pulse 1.5s infinite;}

@keyframes pulse{
    0%,100%{transform:scale(1);box-shadow:0 0 0 0 rgba(52,199,89,0.7);}
    50%{transform:scale(1.05);box-shadow:0 0 0 10px rgba(52,199,89,0);}
}

#autocomplete-results{
    max-width:800px;
    margin:0 auto;
    background:#fff;
    border-radius:12px;
    box-shadow:0 4px 20px rgba(0,0,0,0.08);
    overflow:hidden;
}

.auto-section{
    border-bottom:1px solid #e8ecef;
    padding:10px;
}
.auto-section h4{
    color:#333;
    font-size:14px;
    font-weight:600;
    margin-bottom:10px;
    padding:5px 10px;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.auto-item{
    display:flex;
    padding:12px;
    border-radius:8px;
    cursor:pointer;
    transition:all 0.2s;
    background:#fff;
    margin:5px 0;
}
.auto-item:hover{background:#f8f9fa;transform:translateX(5px);}

.auto-item img{
    width:70px;
    height:70px;
    object-fit:cover;
    border-radius:8px;
    margin-right:15px;
    box-shadow:0 2px 8px rgba(0,0,0,0.1);
}

.auto-info{
    display:flex;
    flex-direction:column;
    gap:4px;
    flex:1;
}
.auto-info strong{
    color:#222;
    font-size:15px;
    font-weight:600;
}
.auto-info span{
    color:#666;
    font-size:13px;
}

.type-badge{
    font-size:10px;
    background:#e8ecef;
    color:#666;
    padding:3px 8px;
    border-radius:12px;
    margin-left:8px;
    font-weight:500;
}

.badge{
    background:linear-gradient(135deg,#ff5a00,#ff7a20);
    color:#fff;
    font-size:11px;
    padding:4px 10px;
    border-radius:12px;
    width:max-content;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:0.5px;
}

.score-bar{
    height:8px;
    background:#e8ecef;
    border-radius:10px;
    width:120px;
    overflow:hidden;
}
.score-fill{
    height:100%;
    background:linear-gradient(90deg,#ffbb00,#ff5a00);
    border-radius:10px;
    transition:width 0.3s;
}

.loading{
    text-align:center;
    padding:40px;
    color:#666;
    font-size:14px;
}
.loading::after{
    content:'⏳';
    animation:spin 1s linear infinite;
    display:inline-block;
    margin-left:10px;
}
@keyframes spin{
    to{transform:rotate(360deg);}
}

.no-results{
    text-align:center;
    padding:60px 20px;
    color:#999;
    font-size:16px;
}
</style>
</head>
<body>

 

<form id="searchForm" action="#" method="GET" class="header-search">
    <input type="text" id="q" name="keyword" placeholder="Recherchez un produit, une boutique, une catégorie..." autocomplete="off">
    <button class="btn btn-search" type="submit" title="Rechercher">🔍</button>
    <input type="file" id="imageInput" accept="image/*">
    <button type="button" class="btn-image" onclick="document.getElementById('imageInput').click()" title="Recherche par image">📷</button>
    <button type="button" id="voiceSearchBtn" title="Recherche vocale">🎤</button>
</form>

<div id="loading" class="loading" style="display:none;">Recherche en cours...</div>
<div id="autocomplete-results"></div>
<div id="no-results" class="no-results" style="display:none;">Aucun résultat trouvé 😔</div>

<script>
$(function(){

    const MAX_HISTORY = 8;
    const HISTORY_KEY = 'search_history_kimrah';

    function getHistory(){ 
        return JSON.parse(localStorage.getItem(HISTORY_KEY)||'[]'); 
    }
    function addHistory(term){
        if(!term || term.length<2) return;
        let h = getHistory();
        h = h.filter(x=>x!==term);
        h.unshift(term);
        localStorage.setItem(HISTORY_KEY, JSON.stringify(h.slice(0,MAX_HISTORY)));
    }

    function renderResults(resp){
        const container = $('#autocomplete-results').empty();

        // PRODUITS
        if(resp.products && resp.products.length){
            const prodContainer = $('<div class="auto-section"><h4>Produits</h4></div>');
            resp.products.forEach(p=>{
                const discount = p.old_price ? Math.round((p.old_price-p.p_current_price)/p.old_price*100) : 0;
                const badgeText = p.isNew ? 'Nouveau' : (p.onSale ? 'Promo' : (p.isHot?'Populaire':'')); 
                const html = `
                <a href="boutique/detail.php?id=${p.p_id}" style="text-decoration:none;color:inherit;" class="auto-item">
                    <img src="boutique/admin_fin/assets/uploads/${p.p_featured_photo}" onerror="this.src='https://via.placeholder.com/70x70?text=Image'">
                    <div class="auto-info">
                        <strong>${p.p_name}</strong>
                        <span><strong style="color:#ff5a00;">${p.p_current_price} FCFA</strong> ${discount>0?`<del style="color:#999;">${p.p_old_price} FCFA</del> <span style="color:#34c759;font-weight:600;">-${discount}%</span>`:""}</span>
                        <span>📦 Stock: ${p.p_qty>10?'<span style="color:#34c759;">✅ Disponible</span>':'<span style="color:#ff3b30;">⚠️ Limité ('+p.p_qty+')</span>'}</span>
                        ${badgeText?`<span class="badge">${badgeText}</span>`:''}
                        <span>🎯 Pertinence: <div class="score-bar"><div class="score-fill" style="width:${p.score||80}%"></div></div></span>
                        <span>🏪 ${p.nom_boutique||'Boutique'}</span>
                    </div>
                </a>`;
                prodContainer.append(html);
            });
            container.append(prodContainer);
        }

        // BOUTIQUES
        if(resp.boutiques && resp.boutiques.length){
            const shopContainer = $('<div class="auto-section"><h4>🏪 Boutiques</h4></div>');
            resp.boutiques.forEach(b=>{
                shopContainer.append(`
                <a href="boutique-details.php?id=${b.boutique_id}" style="text-decoration:none;color:inherit;" class="auto-item">
                    <div class="auto-info">
                        <strong>${b.nom_boutique}</strong>
                        <span>📂 ${b.type_boutique||'Boutique'}</span>
                        <span>📦 ${b.product_count} produits disponibles</span>
                    </div>
                </a>`);
            });
            container.append(shopContainer);
        }

        // CATÉGORIES
        if(resp.categories && resp.categories.length){
            const catContainer = $('<div class="auto-section"><h4>📁 Catégories</h4></div>');
            resp.categories.forEach(c=>{
                catContainer.append(`
                <a href="category-details.php?id=${c.tcat_id}" style="text-decoration:none;color:inherit;" class="auto-item">
                    <div class="auto-info">
                        <strong>${c.icon?c.icon+' ':''} ${c.name}</strong>
                        <span>📦 ${c.count} produits</span>
                    </div>
                </a>`);
            });
            container.append(catContainer);
        }
    }

    function performSearch(keyword, imageBase64=null){
        console.log('Recherche:', keyword, imageBase64 ? 'avec image' : 'sans image');
        
        $('#loading').show();
        $('#autocomplete-results').hide();
        $('#no-results').hide();
        
        $.ajax({
            url:'search-engine-complet.php',
            type: 'POST',
            data: {
                keyword: keyword || '',
                image_base64: imageBase64 || ''
            },
            dataType:'json',
            timeout:30000,
            success:function(resp){
                console.log('Réponse reçue:', resp);
                $('#loading').hide();
                if(keyword) addHistory(keyword);
                
                const hasResults = (resp.products && resp.products.length > 0) || 
                                  (resp.boutiques && resp.boutiques.length > 0) || 
                                  (resp.categories && resp.categories.length > 0);
                
                if(!hasResults){
                    $('#no-results').show();
                } else {
                    $('#autocomplete-results').show();
                    renderResults(resp);
                }
            },
            error:function(xhr, status, error){
                console.error('Erreur AJAX:', status, error, xhr.responseText);
                $('#loading').hide();
                $('#no-results').html('❌ Erreur: ' + (error || 'Connexion impossible')).show();
            }
        });
    }

    // Recherche en temps réel
    let searchTimeout;
    $('#q').on('input', function(){
        const keyword = $(this).val().trim();
        clearTimeout(searchTimeout);
        
        if(keyword.length >= 2){
            searchTimeout = setTimeout(function(){
                performSearch(keyword);
            }, 500);
        } else {
            $('#autocomplete-results').hide();
            $('#no-results').hide();
        }
    });

    $('#searchForm').on('submit', function(e){
        e.preventDefault();
        performSearch($('#q').val());
    });

    $('#imageInput').on('change', function(){
        const file = this.files[0];
        if(file){
            const reader = new FileReader();
            reader.onload = function(e){
                performSearch($('#q').val(), e.target.result);
            }
            reader.readAsDataURL(file);
        }
    });

    $('#q').autocomplete({
        minLength:1,
        source:function(request,response){
            $.ajax({
                url:'search-engine-complet.php',
                data:{keyword:request.term},
                dataType:'json',
                success:function(data){
                    let items = [];
                    if(data.products) items.push(...data.products.map(p=>({label:p.p_name, type:'product', id:p.p_id})));
                    if(data.boutiques) items.push(...data.boutiques.map(b=>({label:b.nom_boutique, type:'boutique', id:b.boutique_id})));
                    if(data.categories) items.push(...data.categories.map(c=>({label:c.name, type:'category', id:c.tcat_id})));
                    response(items);
                }
            });
        },
        select:function(event,ui){
            if(ui.item.type==='product') window.location.href='boutique/detail.php?id='+ui.item.id;
            else if(ui.item.type==='boutique') window.location.href='boutique-details.php?id='+ui.item.id;
            else if(ui.item.type==='category') window.location.href='category-details.php?id='+ui.item.id;
        }
    }).autocomplete("instance")._renderItem = function(ul,item){
        return $("<li>").append(`<div>${item.label} <span class="type-badge">${item.type}</span></div>`).appendTo(ul);
    }

    if('webkitSpeechRecognition' in window || 'SpeechRecognition' in window){
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const recognition = new SpeechRecognition();
        recognition.lang='fr-FR';
        recognition.interimResults=false;
        recognition.continuous=false;
        $('#voiceSearchBtn').on('click',function(){ recognition.start(); });
        recognition.onresult = function(event){ $('#q').val(event.results[0][0].transcript); performSearch($('#q').val()); }
    }

});
</script>

</body>
</html>

<div style="background-color: #183544;" class="header-bottom sticky-content fix-top sticky-header has-dropdown">
                <div class="container">
                    
                    <div class="inner-wrap" >
                         <ul class="menu horizontal-menu category-menu" style="background-color: #183544;">
                           
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-electronics"></i>Computers 
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-tshirt"></i>Clothings
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-sofa"></i>Furniture
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-bridge-lamp"></i>Electrolier
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-headphone"></i>Headphone
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-bag"></i>Office
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-camera"></i>Electronics
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-android"></i>Smartphone
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-rice-cooker"></i>Cooker
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-return"></i>Accessories
                            </a>
                        </li>
                        <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-furniture"></i>Freezer
                            </a>
                        </li>
                         <li>
                            <a href="demo9-shop.html">
                                <i class="w-icon-dots-circle"></i>All Categories
                            </a>
                        </li>
                    </ul>



                       


                        </div>
                       
                    </div>
                </div>
            </div>
            </header>
<!-- Megamenu : reste visible tant que la souris est sur la catégorie ou le sous-menu, sélection possible -->
<div id="all-mega-menus"></div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.createElement('div');
    overlay.className = 'mega-lux-overlay';
    document.body.appendChild(overlay);

    const container = document.getElementById('all-mega-menus');
    let closeTimer; 

    // Vos 12 catégories (assurez-vous que l'ordre correspond à vos <li>)
    const categories = [
        {name:'Computers', tags:['Elite','Pro'], cols:[['Laptops','Mac Pro','Air','Razer'],['Desktop','iMac','Gaming','Tower'],['Storage','SSD','NAS','Cloud'],['Monitors','4K','Curve','Pro'],['Acc.','Mouse','Key','Pad']]},
        {name:'Clothings', tags:['Winter','Silk'], cols:[['Women','Dresses','Bags','Tops'],['Men','Suits','Jeans','Shirts'],['Kids','Baby','Toys','School'],['Shoes','Heels','Boots','Sport'],['Jewels','Gold','Watch','Silver']]},
        {name:'Furniture', tags:['Nordic','Wood'], cols:[['Living','Sofas','Tables','TV'],['Bedroom','Beds','Closet','Night'],['Office','Chairs','Desks','Lamp'],['Dining','Table','Chairs','Bar'],['Decor','Vase','Rug','Art']]},
        {name:'Electrolier', tags:['Gold','Lux'], cols:[['Lustres','Crystal','LED','Pro'],['Wall','Sconces','Art','Lux'],['Floor','Lamps','Study','Read'],['Outdoor','Path','Solar','Wall'],['Smart','Hue','App','Voice']]},
        {name:'Headphone', tags:['Hi-Fi','Noise'], cols:[['Over-Ear','Wireless','Studio','Pro'],['Earbuds','Sport','Daily','Mini'],['Audio','Amps','DAC','Tube'],['Cases','Leather','Silic','Hard'],['Cables','Gold','Optical','USB']]},
        {name:'Office', tags:['Pro','Executive'], cols:[['Seating','Pro','Ergo','Classic'],['Desks','Solid','Glass','Stand'],['Paper','Pens','Notes','Ink'],['Storage','Files','Safe','Box'],['Tech','Hubs','Print','Scan']]},
        {name:'Electronics', tags:['Next','Smart'], cols:[['TV','OLED','8K','Sound'],['Photo','Sony','Canon','Lens'],['Drones','DJI','FPV','Acc.'],['Home','Smart','Lock','Cam'],['Gaming','PS5','Xbox','Deck']]},
        {name:'Smartphone', tags:['Titan','Pro'], cols:[['Apple','iPhone','iPad','Watch'],['Android','Samsung','Pixel','Fold'],['Power','Magsafe','Fast','Bank'],['Cases','Leather','Glass','Silic'],['Audio','Buds','Cables','DAC']]},
        {name:'Cooker', tags:['Chef','Elite'], cols:[['Appliances','Mixers','Airfry','Sous'],['Knives','Steel','Japan','Block'],['Cookware','Copper','Inox','Pan'],['Storage','Jars','Vacuum','Box'],['Service','Plate','Glass','Wood']]},
        {name:'Accessories', tags:['Style','Lux'], cols:[['Leather','Bags','Wallet','Belt'],['Watches','Swiss','Smart','Auto'],['Jewelry','Gold','Silver','Gem'],['Eyewear','Sun','Optic','Case'],['Travel','Suitcase','Tag','Set']]},
        {name:'Freezer', tags:['Sommelier','Pro'], cols:[['Cooling','Fridge','Side','French'],['Cellar','Wine','Pro','Elite'],['Freezer','Chest','Mini','Box'],['Ice','Maker','Crush','Clear'],['Parts','Filter','Tech','Smart']]},
        {name:'All Categories', tags:['VIP','Sale'], cols:[['Deals','Flash','Top','Week'],['Trends','Luxury','Web','Edit'],['Brands','Legacy','New','Icon'],['Gifts','Card','Set','Box'],['Club','VIP','Point','Help']]}
    ];

    const categoryItems = document.querySelectorAll('.category-menu > li');

    categoryItems.forEach((li, idx) => {
        const menu = document.createElement('div');
        menu.className = 'mega-lux-menu';
        const data = categories[idx] || categories[0];
        
       // Dans votre boucle .forEach, modifiez la partie lux-main-grid :
// Modifiez la structure interne dans votre boucle .forEach :
menu.innerHTML = `
    <div class="lux-wrapper">
        <div class="lux-brand-side">
            <div class="lux-brand-content">
                <span class="lux-sup">EXPLORER</span>
                <h2 class="lux-title">${data.name}</h2>
                <p class="lux-desc">Découvrez nos sélections exclusives et les dernières tendances du moment.</p>
                <div class="lux-tags">
                    ${data.tags.map(t => `<span class="lux-tag-pill">${t}</span>`).join('')}
                </div>
            </div>
            <div class="lux-brand-footer">
                <a href="#" class="lux-all-link">Voir toute la collection <i class="w-icon-long-arrow-right"></i></a>
            </div>
        </div>

        <div class="lux-main-grid">
            ${data.cols.map((col, cIdx) => `
                <div class="lux-column" style="--delay: ${cIdx * 0.05}s">
                    <div class="lux-col-header">
                        <span class="lux-col-num">0${cIdx + 1}</span>
                        <h4>${col[0]}</h4>
                    </div>
                    <ul class="lux-list">
                        ${col.slice(1).map(item => `
                            <li>
                                <a href="#" class="lux-item-link">
                                    <span class="lux-link-text">${item}</span>
                                    <span class="lux-link-line"></span>
                                </a>
                            </li>
                        `).join('')}
                    </ul>
                </div>
            `).join('')}
        </div>

        <div class="lux-promo-side">
            <div class="lux-card">
                <div class="lux-card-img">
                    <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=400" alt="Promo">
                    <div class="lux-badge">PROMO</div>
                </div>
                <div class="lux-card-info">
                    <h5>Offre Privilège</h5>
                    <p>Jusqu'à -30% sur la sélection</p>
                </div>
            </div>
        </div>
    </div>`;
        container.appendChild(menu);

        const openMenu = () => {
            clearTimeout(closeTimer);
            
            // 1. Fermer les autres menus SANS délai
            document.querySelectorAll('.mega-lux-menu').forEach(m => {
                if(m !== menu) m.classList.remove('active');
            });
            categoryItems.forEach(item => item.classList.remove('active-icon'));

            // 2. Activer l'élément actuel
            const headerRect = li.closest('.header-bottom').getBoundingClientRect();
            menu.style.top = (headerRect.bottom - 1) + 'px'; 
            menu.classList.add('active');
            li.classList.add('active-icon');
            overlay.classList.add('active');
        };

        const closeMenu = () => {
            closeTimer = setTimeout(() => {
                menu.classList.remove('active');
                li.classList.remove('active-icon');
                overlay.classList.remove('active');
            }, 200);
        };

        li.addEventListener('mouseenter', openMenu);
        li.addEventListener('mouseleave', closeMenu);
        menu.addEventListener('mouseenter', () => clearTimeout(closeTimer));
        menu.addEventListener('mouseleave', closeMenu);
    });
});
</script>
<style>
:root {
    --accent: #f3652f;
    --text-dark: #111;
    --text-light: #777;
    --bg-soft: #f9f9f9;
}

/* --- EFFET DE CASCADE AU CHARGEMENT --- */
.mega-lux-menu.active .lux-column {
    animation: luxFadeUp 0.5s ease forwards;
    animation-delay: var(--delay);
    opacity: 0;
}

@keyframes luxFadeUp {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
}

/* --- SECTION BRANDING (GAUCHE) --- */
.lux-brand-side {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding-right: 30px;
    border-right: 1px solid #eee;
}

.lux-sup { color: var(--accent); font-weight: 700; font-size: 11px; letter-spacing: 3px; }
.lux-title { font-size: 38px; font-weight: 200; margin: 10px 0; color: var(--text-dark); }
.lux-desc { color: var(--text-light); font-size: 13px; line-height: 1.6; margin-bottom: 20px; }

.lux-tag-pill {
    display: inline-block;
    padding: 4px 12px;
    background: var(--bg-soft);
    border-radius: 50px;
    font-size: 10px;
    font-weight: 600;
    margin: 0 5px 5px 0;
    color: var(--text-dark);
    transition: 0.3s;
}

.lux-tag-pill:hover { background: var(--accent); color: #fff; }

/* --- SECTION GRILLE (MILIEU) --- */
.lux-main-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 30px;
    padding: 0 20px;
}

.lux-col-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.lux-col-num {
    font-size: 10px;
    font-family: serif;
    font-style: italic;
    color: var(--accent);
    opacity: 0.6;
}

.lux-column h4 {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text-dark);
}

/* --- LIENS STYLISÉS --- */
.lux-list { list-style: none; padding: 0; }
.lux-list li { margin-bottom: 12px; }

.lux-item-link {
    text-decoration: none;
    color: var(--text-light);
    font-size: 14.5px;
    display: inline-block;
    position: relative;
    transition: 0.3s;
}

.lux-link-line {
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 0;
    height: 1px;
    background: var(--accent);
    transition: width 0.3s ease;
}

.lux-item-link:hover { color: var(--text-dark); transform: translateX(3px); }
.lux-item-link:hover .lux-link-line { width: 100%; }

/* --- CARTE PROMO (DROITE) --- */
.lux-card {
    background: var(--bg-soft);
    border-radius: 12px;
    overflow: hidden;
    transition: 0.4s;
}

.lux-card-img { position: relative; height: 200px; overflow: hidden; }
.lux-card-img img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s; }
.lux-card:hover img { transform: scale(1.1); }

.lux-badge {
    position: absolute; top: 15px; left: 15px;
    background: var(--accent); color: #fff;
    font-size: 9px; font-weight: 800; padding: 4px 8px; border-radius: 4px;
}

.lux-card-info { padding: 20px; }
.lux-card-info h5 { margin: 0 0 5px 0; font-size: 16px; color: var(--text-dark); }
.lux-card-info p { margin: 0; font-size: 13px; color: var(--text-light); }

/* WRAPPER GLOBAL */
.lux-wrapper {
    max-width: 1600px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 280px 1fr 280px;
    gap: 40px;
    padding: 60px 40px;
}
</style>
<style>
/* --- LA BARRE D'ICONOES (LE SOMMET) --- */
.category-menu {
    position: relative;
    z-index: 10001; /* Doit être le plus haut pour ne jamais être bloqué */
}

.category-menu > li {
    cursor: pointer;
}

/* Effet sur l'icône active */
.category-menu > li.active-icon i,
.category-menu > li:hover i {
    color: #ed4723 !important;
    transform: scale(1.1);
}

/* --- LE MENU (JUSTE EN DESSOUS DES ICONES) --- */
.mega-lux-menu {
    position: fixed;
    left: 0; width: 100%;
    background: #fff;
    z-index: 10000; /* Juste sous les icônes */
    visibility: hidden;
    opacity: 0;
    transform: translateY(10px);
    transition: opacity 0.2s ease, transform 0.25s ease;
    box-shadow: 0 40px 100px rgba(0,0,0,0.1);
    border-bottom: 4px solid #ed4723;
}

.mega-lux-menu.active {
    visibility: visible;
    opacity: 1;
    transform: translateY(0);
}

/* LE PONT INVISIBLE (Plus bas pour ne pas masquer les icônes voisines) */
.mega-lux-menu::after {
    content: "";
    position: absolute;
    top: -50px; 
    left: 0; width: 100%; height: 50px;
    background: transparent;
    z-index: -1;
}

/* --- L'OVERLAY DE FLOU (TOUT EN BAS) --- */
.mega-lux-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.1);
    backdrop-filter: blur(10px);
    z-index: 9999; /* Sous le menu et sous les icônes */
    visibility: hidden;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none; /* Crucial : ignore les clics pour ne pas bloquer */
}
.mega-lux-overlay.active { visibility: visible; opacity: 1; }

/* MISE EN PAGE INTERNE */
.lux-wrapper {
    max-width: 1550px; margin: 0 auto;
    display: grid; grid-template-columns: 240px 1fr 300px;
    gap: 40px; padding: 50px 40px;
}
.lux-main-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 20px; }
.lux-column h4 { font-size: 11px; font-weight: 900; border-bottom: 1px solid #eee; padding-bottom: 8px; margin-bottom: 15px; text-transform: uppercase; }
.lux-column a { color: #666; text-decoration: none; font-size: 14.5px; display: block; margin-bottom: 8px; transition: 0.2s; }
.lux-column a:hover { color: #ed4723; padding-left: 5px; }
.menu li i:hover { color: #ed4723; padding-left: 5px; }
</style>
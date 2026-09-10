

<body class="about-us">
    <div class="page-wrapper">
   


































































<?php require('partials/headers_.php'); ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interface de Messagerie Professionnelle (Soft UI)</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="chat-app" id="chatApp">
        
        <aside class="sidebar">
           <div class="sidebar-header">
    <div class="sidebar-top-bar">
        <i class="fa-solid fa-user-circle profile-icon"></i>
        <i class="fa-solid fa-cog settings-icon"></i>
    </div>
    <input type="text" placeholder="🔎 Search">
</div>
            <div class="chat-list">
                <div class="chat-item active">
                    <div class="avatar es">ES</div>
                    <div class="chat-info">
                        <div class="name">Eva Summer</div>
                        <div class="last-message">Reminds me of a Chinese proverb...</div>
                    </div>
                    <div class="chat-meta">
                        <div class="time">11:00</div>
                        <span class="badge launch-icon"><i class="fa-solid fa-rocket"></i></span>
                    </div>
                </div>

                <div class="chat-item">
                    <div class="avatar as">AS</div>
                    <div class="chat-info">
                        <div class="name">Alexandra Smith</div>
                        <div class="last-message">This is amazing!</div>
                    </div>
                    <div class="chat-meta">
                        <div class="time">10:00</div>
                        <span class="unread-count">2</span>
                    </div>
                </div>

                <div class="chat-item">
                    <div class="avatar ma">MA</div>
                    <div class="chat-info">
                        <div class="name">Mike Apple</div>
                        <div class="last-message">Sticker</div>
                    </div>
                    <div class="chat-meta">
                        <div class="time">9:00</div>
                        <span class="unread-count">2</span>
                    </div>
                </div>

                <div class="chat-item">
                    <div class="avatar ec">EC</div>
                    <div class="chat-info">
                        <div class="name">Evening Club</div>
                        <div class="last-message">Eva: Photo</div>
                    </div>
                    <div class="chat-meta">
                        <div class="time">8:00</div>
                    </div>
                </div>

                <div class="chat-item">
                    <div class="avatar mb">MB</div>
                    <div class="chat-info">
                        <div class="name">Max Bright</div>
                        <div class="last-message">How about some coffee?</div>
                    </div>
                    <div class="chat-meta">
                        <div class="time">6:00</div>
                        <span class="read-icon double-check"><i class="fa-solid fa-check-double"></i></span>
                    </div>
                </div>
            </div>
        </aside>

        <main class="conversation">
           <header class="conversation-header">
    <div>
        <div class="name">Eva Summer</div>
        <div class="status">online</div>
    </div>
    <div class="header-menu">
        <i class="fa-solid fa-phone" title="Appel audio"></i>
        <i class="fa-solid fa-video" title="Appel vidéo"></i>
        <i class="fa-solid fa-ellipsis-vertical"></i>
    </div>
</header>

            <div class="messages-container">
                <div class="message incoming image-message">
                    <div class="bubble">
                        <img src="https://via.placeholder.com/400x200/5F9EA0/FFFFFF?text=Nearly+missed+this+sunrise" alt="Sunrise">
                        <div class="time-meta">7:00</div>
                    </div>
                </div>

                <div class="message outgoing video-message">
                    <div class="bubble">
                        <div class="video-preview">
                            <img src="https://via.placeholder.com/300x150/f0f8ff/333333?text=Video.mp4" alt="Video Preview">
                            <i class="fa-solid fa-circle-play video-play-icon"></i>
                        </div>
                        <div class="file-name">Project presentation.mp4</div>
                        <div class="time-meta">10:00 <span class="read-icon double-check"><i class="fa-solid fa-check-double"></i></span></div>
                    </div>
                </div>
                
                <div class="message incoming audio-track-message">
                    <div class="bubble">
                        <div class="audio-player">
                            <i class="fa-solid fa-play"></i>
                            <div class="waveform longer"></div>
                            <span class="duration">3:45</span>
                        </div>
                        <div class="time-meta">10:05</div>
                    </div>
                </div>

                <div class="message incoming audio-message">
                    <div class="bubble">
                        <div class="audio-player">
                            <i class="fa-solid fa-play"></i>
                            <div class="waveform"></div>
                            <span class="duration">0:07</span>
                        </div>
                        <div class="time-meta">8:00 <span class="read-icon double-check"><i class="fa-solid fa-check-double"></i></span></div>
                    </div>
                </div>

                <div class="date-separator">December 26</div>

                <div class="message outgoing text-message emoji-message">
                    <div class="bubble">
                        J'adore cette idée ! C'est génial ! 🥳👏🎉
                        <div class="time-meta">10:10 <span class="read-icon double-check"><i class="fa-solid fa-check-double"></i></span></div>
                    </div>
                </div>

                <div class="message outgoing text-message">
                    <div class="bubble">
                        Twenty years from now you will be more disappointed by the things that you didn’t do than by the ones you did do.
                        <div class="time-meta">9:00 <span class="read-icon double-check"><i class="fa-solid fa-check-double"></i></span></div>
                    </div>
                </div>
            </div>

            <footer class="input-area">
                <i class="fa-solid fa-paperclip" title="Joindre un fichier"></i>
                <i class="fa-solid fa-camera" title="Envoyer une photo/vidéo"></i>
                <i class="fa-solid fa-microphone" title="Envoyer un message vocal"></i>
                
                <input type="text" placeholder="Write a message...">
                
                <i class="fa-regular fa-face-smile" title="Emojis"></i>
                <i class="fa-solid fa-paper-plane send-icon" title="Envoyer"></i>
            </footer>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chatApp = document.getElementById('chatApp');
            const chatItems = document.querySelectorAll('.chat-item');
            const conversation = document.querySelector('.conversation');
            const header = conversation.querySelector('.conversation-header');

            // 1. Création du bouton de retour (masqué par défaut en desktop)
            const backButton = document.createElement('i');
            backButton.className = 'fa-solid fa-arrow-left mobile-back-button';
            header.prepend(backButton); 

            // 2. Ouvrir la conversation au clic sur un élément de la liste
            chatItems.forEach(item => {
                item.addEventListener('click', () => {
                    // Vérifie si la taille de l'écran correspond à la taille mobile
                    if (window.matchMedia("(max-width: 768px)").matches) {
                        chatApp.classList.add('conversation-open'); 

                        // Mise à jour du nom de l'interlocuteur
                        const name = item.querySelector('.name').textContent;
                        conversation.querySelector('.conversation-header .name').textContent = name;
                        conversation.querySelector('.conversation-header .status').textContent = 'online';
                    }
                });
            });

            // 3. Gérer le clic sur le bouton de retour (fermer la conversation)
            backButton.addEventListener('click', () => {
                if (window.matchMedia("(max-width: 768px)").matches) {
                    chatApp.classList.remove('conversation-open');
                }
            });
        });
    </script>
</body>
</html>

<style>
/* ========================================= */
/* === 1. VARIABLES ET THÈME DARK MODE === */
/* ========================================= */

:root {
    /* Couleurs de base Dark Mode */
    --background-dark: #1f1f2e; /* Fond principal profond */
    --surface-dark: #2a2a3f;    /* Surface des éléments (Sidebar, Input) */
    --text-light: #e0e0e0;      /* Texte principal clair */
    --meta-text: #a0a0b5;       /* Texte secondaire (Heures, statut) */

    /* Couleurs d'accentuation (Bleu Cobalt et Vert) */
    --accent-color: #007bff;     /* Bleu Cobalt / Élément actif */
    --success-color: #28a745;    /* Vert pour statut Lu */

    /* Effets Glassmorphism */
    --glass-opacity: 0.15;
    --border-glass: rgba(255, 255, 255, 0.1);
    --shadow-dark: rgba(0, 0, 0, 0.4);

    /* Couleurs des bulles de messages */
    --bubble-in: #34344a; /* Bulle entrante (sombre) */
    --bubble-out: #007bff; /* Bulle sortante (accent) */
}

/* Base et conteneur principal */
body {
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: var(--background-dark);
    color: var(--text-light);
}

.chat-app {
    display: flex;
    height: 100vh;
    max-width: 1400px; /* Élargir un peu pour le haut de gamme */
    margin: 0 auto;
    background-color: var(--background-dark);
    box-shadow: 0 10px 30px var(--shadow-dark);
    border-radius: 15px; 
    overflow: hidden;
}

/* --- BARRE LATÉRALE (SIDEBAR) - GLASSMORHPISM --- */
.sidebar {
    width: 380px; /* Plus large */
    background: rgba(42, 42, 63, 0.8); /* Fond sombre semi-transparent */
    border-right: 1px solid var(--border-glass);
    backdrop-filter: blur(10px); /* Effet de flou de verre */
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 20px 20px 10px;
    background: transparent;
    border-bottom: 1px solid var(--border-glass);
    display: flex;
    flex-direction: column;
}

/* Profil/Menu ajouté pour le haut de gamme */
.sidebar-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.sidebar-top-bar .profile-icon {
    font-size: 24px;
    color: var(--accent-color);
    cursor: pointer;
}
.sidebar-top-bar .settings-icon {
    font-size: 18px;
    color: var(--meta-text);
    cursor: pointer;
}


/* Champ de recherche stylisé */
.sidebar-header input {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid var(--border-glass);
    border-radius: 25px;
    background-color: var(--surface-dark);
    color: var(--text-light);
    outline: none;
    font-size: 15px;
    transition: all 0.3s;
}
.sidebar-header input:focus {
    border-color: var(--accent-color);
    box-shadow: 0 0 5px var(--accent-color);
}

/* Liste des Chats */
.chat-list {
    overflow-y: auto;
}
/* Scrollbar customisée pour le Dark Mode */
.chat-list::-webkit-scrollbar {
    width: 8px;
}
.chat-list::-webkit-scrollbar-thumb {
    background-color: var(--surface-dark);
    border-radius: 10px;
}
.chat-list::-webkit-scrollbar-track {
    background: transparent;
}


.chat-item {
    padding: 15px 20px;
    cursor: pointer;
    border-bottom: 1px solid var(--surface-dark); /* Séparateur subtil */
    transition: background-color 0.2s;
    opacity: 0.8; /* Les inactifs sont légèrement atténués */
}

.chat-item:hover {
    background-color: rgba(0, 123, 255, 0.1);
    opacity: 1;
}

/* Chat ACTIF */
.chat-item.active {
    background-color: var(--surface-dark);
    border-left: 4px solid var(--accent-color);
    padding-left: 16px; 
    opacity: 1;
}

/* Avatars */
.avatar {
    width: 50px; /* Plus grand */
    height: 50px;
    border-radius: 50%;
    /* Mettre une bordure fine pour le haut de gamme */
    border: 2px solid var(--accent-color); 
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
    font-size: 18px;
}

.chat-info .name {
    font-weight: 600;
    color: var(--text-light);
}

.chat-info .last-message {
    color: var(--meta-text);
    font-size: 14px;
}

.chat-meta .time {
    color: var(--meta-text);
}

.unread-count {
    background-color: var(--accent-color);
    width: 20px; 
    height: 20px;
    font-size: 12px;
}

.read-icon.double-check {
    color: var(--success-color); /* Vert pour Lu */
}
.badge.launch-icon {
    color: var(--accent-color); 
}


/* --- ZONE DE CONVERSATION (MAIN) --- */
.conversation {
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    /* Fond dégradé subtil pour le Dark Mode */
    background: linear-gradient(135deg, #181825 0%, #202030 100%);
}

/* En-tête de conversation (Avec plus d'actions) */
.conversation-header {
    background: var(--surface-dark); 
    padding: 15px 25px;
    border-bottom: 1px solid var(--border-glass);
    color: var(--text-light);
    justify-content: flex-start; /* Aligner à gauche */
    gap: 15px;
    box-shadow: 0 2px 5px var(--shadow-dark);
}

.conversation-header .name {
    font-size: 18px;
    font-weight: 600;
    margin-right: auto; /* Pousser les icônes à droite */
}

.conversation-header .status {
    font-size: 12px;
    color: var(--meta-text);
}

.header-menu {
    display: flex;
    gap: 20px; /* Espace entre les icônes d'action */
    margin-left: 20px;
}

.header-menu i {
    font-size: 20px;
    color: var(--meta-text);
    transition: color 0.2s;
}
.header-menu i:hover {
    color: var(--accent-color);
}

.messages-container {
    padding: 20px 30px;
}

/* Séparateur de Date stylisé */
.date-separator {
    background-color: rgba(255, 255, 255, 0.1);
    color: var(--meta-text);
    padding: 8px 18px;
    border-radius: 20px;
    font-size: 13px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

/* --- MESSAGES ET BULLES --- */

.message .bubble {
    padding: 10px 15px; /* Plus d'espace */
    border-radius: 15px;
    font-size: 16px;
    max-width: 65%; /* Augmenter la largeur max */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.time-meta {
    font-size: 11px;
    opacity: 0.8;
    margin-top: 5px;
}

/* Messages ENTRANTS (Gauche) */
.message.incoming .bubble {
    background-color: var(--bubble-in); 
    color: var(--text-light);
    border-bottom-left-radius: 5px;
}

/* Messages SORTANTS (Droite - Accent) */
.message.outgoing .bubble {
    background-color: var(--bubble-out); 
    color: #fff;
    border-bottom-right-radius: 5px;
    box-shadow: 0 4px 8px rgba(0, 123, 255, 0.4);
}

.message.outgoing .time-meta {
    color: rgba(255, 255, 255, 0.8);
    right: 5px;
}

.message.outgoing .time-meta .double-check i {
    color: var(--success-color); 
}

/* Styles Média (Images, Vidéo, Audio) */
.message.image-message .bubble, 
.message.video-message .bubble {
    background: none; 
    box-shadow: none;
}
.video-play-icon {
    font-size: 50px;
    color: rgba(255, 255, 255, 0.9);
}

.audio-player {
    background-color: var(--background-dark);
}
.audio-player .fa-play {
    color: var(--accent-color);
}
.waveform {
    background: repeating-linear-gradient(90deg, var(--meta-text) 0, var(--meta-text) 2px, transparent 2px, transparent 4px);
}
.audio-message .duration {
    color: var(--meta-text);
}

/* Bulle Emoji */
.message.text-message.emoji-message .bubble {
    font-size: 38px; /* Très grand pour l'effet */
    background: none; 
    box-shadow: none;
}


/* --- ZONE DE SAISIE (FOOTER) - GLASSMORHPISM --- */
.input-area {
    padding: 15px 25px;
    background: rgba(42, 42, 63, 0.8); /* Fond sombre semi-transparent */
    border-top: 1px solid var(--border-glass);
    backdrop-filter: blur(10px); /* Effet de flou de verre */
    gap: 15px; 
}

.input-area input {
    padding: 12px 20px;
    border: none;
    border-radius: 25px;
    background-color: var(--surface-dark);
    color: var(--text-light);
    outline: none;
    font-size: 16px;
    transition: all 0.3s;
    box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.3);
}

.input-area input:focus {
    background-color: #34344a;
}

.input-area i {
    color: var(--meta-text);
    font-size: 20px;
}

.input-area i:hover {
    color: var(--accent-color);
}

.input-area .send-icon {
    color: var(--accent-color);
    font-size: 26px;
    margin-left: 5px; 
}


/* ========================================= */
/* === AJUSTEMENTS RESPONSIVES (MOBILE) === */
/* ========================================= */

.mobile-back-button {
    display: none;
}

@media (max-width: 768px) {
    /* Le mobile utilise un fond sombre simple sans Glassmorphism */
    .sidebar, .input-area {
        background: var(--surface-dark);
        backdrop-filter: none;
    }
    
    .chat-app {
        max-width: 100%;
        box-shadow: none;
        border-radius: 0;
    }

    .sidebar {
        width: 100%; 
        border-right: none;
        height: 100vh;
    }

    .conversation {
        display: none; 
        background: var(--background-dark);
    }

    .chat-app.conversation-open .sidebar {
        display: none;
    }

    .chat-app.conversation-open .conversation {
        display: flex;
        width: 100%;
        height: 100vh;
    }
    
    /* Bouton de retour dans l'en-tête */
    .chat-app.conversation-open .conversation .mobile-back-button {
        display: inline-block;
        margin-right: 15px;
        font-size: 20px;
        color: var(--text-light);
    }
    
    .chat-app.conversation-open .conversation-header {
        justify-content: flex-start;
    }
    
    /* Masquer les icônes d'appel/vidéo en mobile pour simplifier l'en-tête */
    .header-menu i:nth-child(1), /* Masque l'icône de premier élément (Appel) */
    .header-menu i:nth-child(2) { /* Masque l'icône de deuxième élément (Vidéo) */
        display: none;
    }
}
</style>





        

        <!-- Start of Main -->
        <main class="main">
            <!-- Start of Page Header -->
            <div class="page-header">
                <div class="container">
                    <h1 class="page-title mb-0">About Us</h1>
                </div>
            </div>
            <!-- End of Page Header -->

            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav mb-10 pb-8">
                <div class="container">
                    <ul class="breadcrumb">
                        <li><a href="demo1.html">Home</a></li>
                        <li>About Us</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->
            
            <!-- Start of Page Content -->
            <div class="page-content">
                <div class="container">
                    <section class="introduce mb-10 pb-10">
                        <h2 class="title title-center">
                            We’re Devoted Marketing<br>Consultants Helping Your Business Grow
                        </h2>
                        <p class=" mx-auto text-center">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor
                            labore et dolore magna aliqua. Venenatis tellu metus</p>
                        <figure class="br-lg">
                            <img src="assets/images/pages/about_us/1.jpg" alt="Banner" 
                                width="1240" height="540" style="background-color: #D0C1AE;" />
                        </figure>
                    </section>

                    <section class="customer-service mb-7">
                        <div class="row align-items-center">
                            <div class="col-md-6 pr-lg-8 mb-8">
                                <h2 class="title text-left">We Provide Continuous &amp; Kind Service for Customers</h2>
                                <div class="accordion accordion-simple accordion-plus">
                                    <div class="card border-no">
                                        <div class="card-header">
                                            <a href="#collapse3-1" class="collapse">Customer Service</a>
                                        </div>
                                        <div class="card-body expanded" id="collapse3-1">
                                            <p class="mb-0">
                                                Lorem ipsum dolor sit eiusamet, consectetur adipiscing elit,
                                                sed do eius mod tempor incididunt ut labore
                                                et dolore magna aliqua. Venenatis tell
                                                us in metus vulputate eu scelerisque felis. Vel pretium vulp.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="card">
                                        <div class="card-header">
                                            <a href="#collapse3-2" class="expand">Online Consultation</a>
                                        </div>
                                        <div class="card-body collapsed" id="collapse3-2">
                                            <p class="mb-0">
                                                Lorem ipsum dolor sit eiusamet, consectetur adipiscing elit,
                                                sed do eius mod tempor incididunt ut labore
                                                et dolore magna aliqua. Venenatis tell
                                                us in metus vulputate eu scelerisque felis. Vel pretium vulp.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="card">
                                        <div class="card-header">
                                            <a href="#collapse3-3" class="expand">Sales Management</a>
                                        </div>
                                        <div class="card-body collapsed" id="collapse3-3">
                                            <p class="mb-0">
                                                Lorem ipsum dolor sit eiusamet, consectetur adipiscing elit,
                                                sed do eius mod tempor incididunt ut labore
                                                et dolore magna aliqua. Venenatis tell
                                                us in metus vulputate eu scelerisque felis. Vel pretium vulp.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-8">
                                <figure class="br-lg">
                                    <img src="assets/images/pages/about_us/2.jpg" alt="Banner"
                                        width="610" height="500" style="background-color: #CECECC;" />
                                </figure>
                            </div>
                        </div>
                    </section>

                    <section class="count-section mb-10 pb-5">
                        <div class="swiper-container swiper-theme" data-swiper-options="{
                            'slidesPerView': 1,
                            'breakpoints': {
                                '768': {
                                    'slidesPerView': 2
                                },
                                '992': {
                                    'slidesPerView': 3
                                }
                            }
                        }">
                            <div class="swiper-wrapper row cols-lg-3 cols-md-2 cols-1">
                                <div class="swiper-slide counter-wrap">
                                    <div class="counter text-center">
                                        <span class="count-to" data-to="15">0</span>
                                        <span>M+</span>
                                        <h4 class="title title-center">Products For Sale</h4>
                                        <p>Diam maecenas ultricies mi eget mauris<br>
                                            Nibh tellus molestie nunc non</p>
                                    </div>
                                </div>
                                <div class="swiper-slide counter-wrap">
                                    <div class="counter text-center">
                                        <span>$</span>
                                        <span class="count-to" data-to="25">0</span>
                                        <span>B+</span>
                                        <h4 class="title title-center">Community Earnings</h4>
                                        <p>Diam maecenas ultricies mi eget mauris<br>
                                            Nibh tellus molestie nunc non</p>
                                    </div>
                                </div>
                                <div class="swiper-slide counter-wrap">
                                    <div class="counter text-center">
                                        <span class="count-to" data-to="100">0</span>
                                        <span>M+</span>
                                        <h4 class="title title-center">Growing Buyers</h4>
                                        <p>Diam maecenas ultricies mi eget mauris<br>
                                            Nibh tellus molestie nunc non</p>
                                    </div>
                                </div>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </section>
                </div>

                <section class="boost-section pt-10 pb-10">
                    <div class="container mt-10 mb-9">
                        <div class="row align-items-center mb-10">
                            <div class="col-md-6 mb-8">
                                <figure class="br-lg">
                                    <img src="assets/images/pages/about_us/3.jpg" alt="Banner"
                                        width="610" height="450" style="background-color: #9E9DA2;" />
                                </figure>
                            </div>
                            <div class="col-md-6 pl-lg-8 mb-8">
                                <h4 class="title text-left">We Boost Our Clients’ Bottom
                                    Line by Optimizing Their Growth Potential</h4>
                                <p class="mb-6">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor 
                                    incididunt ut labore et dolore magna aliqua. Venenatis tellus in.
                                    metus vulputate eu scelerisque felis. Vel pretium lectus qua .
                                    Arpis massa. Nunc id cursus metus ididunt ut labore metus vulputate episcing.</p>
                                <a href="#" class="btn btn-dark btn-rounded">Visit Our Store</a>
                            </div>
                        </div>

                        <div class="awards-wrapper">
                            <h4 class="title title-center font-weight-bold mb-10 pb-1 ls-25">Awards</h4>
                            <div class="swiper-container swiper-theme" data-swiper-options="{
                                'spaceBetween': 20,
                                'slidesPerView': 1,
                                'breakpoints': {
                                    '768': {
                                        'slidesPerView': 2
                                    },
                                    '992': {
                                        'slidesPerView': 3
                                    },
                                    '1200': {
                                        'slidesPerView': 4
                                    }
                                }
                            }">
                                <div class="swiper-wrapper row cols-xl-4 cols-lg-3 cols-md-2 cols-1">
                                    <div class="swiper-slide image-box-wrapper">
                                        <div class="image-box text-center">
                                            <figure>
                                                <img src="assets/images/pages/about_us/1.png" alt="Award Image" width="109" height="105" />
                                            </figure>
                                            <p>Winner Seo Master MAGT<br>
                                                Smart Start Award 2018</p>
                                        </div>
                                    </div>
                                    <div class="swiper-slide image-box-wrapper">
                                        <div class="image-box text-center">
                                            <figure>
                                                <img src="assets/images/pages/about_us/2.png" alt="Award Image" width="109" height="105" />
                                            </figure>
                                            <p>Top Social Media Agencies<br>
                                                Next Partner 2019</p>
                                        </div>
                                    </div>
                                    <div class="swiper-slide image-box-wrapper mt-3">
                                        <div class="image-box text-center">
                                            <figure>
                                                <img src="assets/images/pages/about_us/3.png" alt="Award Image" width="109" height="105" />
                                            </figure>
                                            <p>5 Fastest Growing Abstract<br>
                                                Solution Providers 2020</p>
                                        </div>
                                    </div>
                                    <div class="swiper-slide image-box-wrapper">
                                        <div class="image-box text-center">
                                            <figure>
                                                <img src="assets/images/pages/about_us/4.png" alt="Award Image" width="109" height="105" />
                                            </figure>
                                            <p>National Excellence Agencie<br>
                                                Award Winner 2021</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="member-section mt-10 pt-9 mb-10 pb-4">
                    <div class="container">
                        <h4 class="title title-center mb-3">Meet Our Leaders</h4>
                        <p class="text-center mb-8">Nunc id cursus metus aliquam. Libero id faucibus nisl tincidunt eget. Aliquam<br>
                            maecenas ultricies mi eget mauris. Volutpat ac</p>
                        <div class="swiper-container swiper-theme" data-swiper-options="{
                            'spaceBetween': 20,
                            'slidesPerView': 1,
                            'breakpoints': {
                                '576': {
                                    'slidesPerView': 2
                                },
                                '768': {
                                    'slidesPerView': 3
                                },
                                '992': {
                                    'slidesPerView': 4
                                }
                            }
                        }">
                            <div class="swiper-wrapper row cols-xl-4 cols-lg-3 cols-sm-2 cols-1">
                                <div class="swiper-slide member-wrap">
                                    <figure class="br-lg">
                                        <img src="assets/images/pages/about_us/4.jpg" alt="Member" width="295" height="332" />
                                        <div class="overlay">
                                            <div class="social-icons">
                                                <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                                <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                                <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                            </div>
                                        </div>
                                    </figure>
                                    <div class="member-info text-center">
                                        <h4 class="member-name">John Doe</h4>
                                        <p class="text-uppercase">Founder &amp; CEO</p>
                                    </div>
                                </div>
                                <div class="swiper-slide member-wrap">
                                    <figure class="br-lg">
                                        <img src="assets/images/pages/about_us/5.jpg" alt="Member" width="295" height="332" />
                                        <div class="overlay">
                                            <div class="social-icons">
                                                <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                                <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                                <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                            </div>
                                        </div>
                                    </figure>
                                    <div class="member-info text-center">
                                        <h4 class="member-name">Jessica Doe</h4>
                                        <p class="text-uppercase">Marketing</p>
                                    </div>
                                </div>
                                <div class="swiper-slide member-wrap">
                                    <figure class="br-lg">
                                        <img src="assets/images/pages/about_us/6.jpg" alt="Member" width="295" height="332" />
                                        <div class="overlay">
                                            <div class="social-icons">
                                                <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                                <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                                <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                            </div>
                                        </div>
                                    </figure>
                                    <div class="member-info text-center">
                                        <h4 class="member-name">Rick Edward Doe</h4>
                                        <p class="text-uppercase">Developer</p>
                                    </div>
                                </div>
                                <div class="swiper-slide member-wrap">
                                    <figure class="br-lg">
                                        <img src="assets/images/pages/about_us/7.jpg" alt="Member" width="295" height="332" />
                                        <div class="overlay">
                                            <div class="social-icons">
                                                <a href="#" class="social-icon social-facebook w-icon-facebook"></a>
                                                <a href="#" class="social-icon social-twitter w-icon-twitter"></a>
                                                <a href="#" class="social-icon social-instagram w-icon-instagram"></a>
                                            </div>
                                        </div>
                                    </figure>
                                    <div class="member-info text-center">
                                        <h4 class="member-name">Melinda Wolosky</h4>
                                        <p class="text-uppercase">Design</p>
                                    </div>
                                </div>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
        <!-- End of Main -->

       <?php  require('partials/footer.php');?>
    

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/jquery.count-to/jquery.count-to.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>
</html>
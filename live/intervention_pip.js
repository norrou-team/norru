/**
 * SYSTÈME PICTURE IN PICTURE POUR INTERVENTION
 * Affiche la vidéo du client en miniature chez le fournisseur et les spectateurs
 */

class InterventionPiP {
    constructor() {
        this.pipContainer = null;
        this.clientVideo = null;
        this.isConnected = false;
    }

    /**
     * Créer le conteneur PiP
     */
    createPiPContainer() {
        if (this.pipContainer) return;

        this.pipContainer = document.createElement('div');
        this.pipContainer.id = 'intervention-pip-container';
        this.pipContainer.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 280px;
            height: 380px;
            background: #000;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.6);
            border: 3px solid rgba(255,255,255,0.1);
            z-index: 999998;
            display: none;
            transition: all 0.3s ease;
        `;

        // Conteneur vidéo
        const videoWrapper = document.createElement('div');
        videoWrapper.style.cssText = `
            position: relative;
            width: 100%;
            height: 100%;
            background: #000;
        `;

        // Vidéo du client
        this.clientVideo = document.createElement('video');
        this.clientVideo.id = 'intervention-pip-video';
        this.clientVideo.autoplay = true;
        this.clientVideo.playsInline = true;
        this.clientVideo.style.cssText = `
            width: 100%;
            height: 100%;
            object-fit: cover;
        `;
        videoWrapper.appendChild(this.clientVideo);

        // Badge "CLIENT INTERVENANT"
        const badge = document.createElement('div');
        badge.style.cssText = `
            position: absolute;
            top: 8px;
            left: 8px;
            background: rgba(16, 185, 129, 0.9);
            color: #fff;
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 6px;
        `;
        badge.innerHTML = '<span style="display:inline-block;width:6px;height:6px;background:#fff;border-radius:50%;animation:pulse 1.5s infinite;"></span>CLIENT';
        videoWrapper.appendChild(badge);

        // Bouton fermer
        const closeBtn = document.createElement('button');
        closeBtn.innerHTML = '✕';
        closeBtn.style.cssText = `
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(0,0,0,0.6);
            color: #fff;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            font-weight: bold;
            transition: all 0.2s ease;
            backdrop-filter: blur(10px);
        `;
        closeBtn.onmouseover = () => closeBtn.style.background = 'rgba(255,0,0,0.8)';
        closeBtn.onmouseout = () => closeBtn.style.background = 'rgba(0,0,0,0.6)';
        closeBtn.onclick = () => this.hide();
        videoWrapper.appendChild(closeBtn);

        // Bouton agrandir
        const expandBtn = document.createElement('button');
        expandBtn.innerHTML = '⛶';
        expandBtn.style.cssText = `
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(0,0,0,0.6);
            color: #fff;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.2s ease;
            backdrop-filter: blur(10px);
        `;
        expandBtn.onmouseover = () => expandBtn.style.background = 'rgba(59, 130, 246, 0.8)';
        expandBtn.onmouseout = () => expandBtn.style.background = 'rgba(0,0,0,0.6)';
        expandBtn.onclick = () => this.toggleFullscreen();
        videoWrapper.appendChild(expandBtn);

        this.pipContainer.appendChild(videoWrapper);
        document.body.appendChild(this.pipContainer);

        // Ajouter animations CSS
        this.addAnimationStyles();
    }

    /**
     * Afficher le PiP
     */
    show() {
        if (!this.pipContainer) this.createPiPContainer();
        this.pipContainer.style.display = 'block';
        
        // Animation d'entrée
        setTimeout(() => {
            this.pipContainer.style.transform = 'scale(1)';
            this.pipContainer.style.opacity = '1';
        }, 10);
    }

    /**
     * Masquer le PiP
     */
    hide() {
        if (this.pipContainer) {
            this.pipContainer.style.display = 'none';
        }
    }

    /**
     * Attacher un stream à la vidéo ET diffuser aux spectateurs
     */
    async setStream(stream) {
        if (!this.clientVideo) {
            this.createPiPContainer();
        }
        this.clientVideo.srcObject = stream;
        this.isConnected = true;
        this.show();

        // Diffuser l'info du PiP via localStorage pour que les autres onglets le voient
        try {
            const pipEvent = new CustomEvent('intervention-started', {
                detail: {
                    timestamp: Date.now(),
                    pip_visible: true
                }
            });
            window.dispatchEvent(pipEvent);
        } catch(e) {
            console.warn('⚠️ Impossible de diffuser l\'événement PiP');
        }
    }

    /**
     * Basculer plein écran
     */
    toggleFullscreen() {
        if (this.clientVideo.requestFullscreen) {
            this.clientVideo.requestFullscreen();
        } else if (this.clientVideo.webkitRequestFullscreen) {
            this.clientVideo.webkitRequestFullscreen();
        }
    }

    /**
     * Ajouter les styles d'animation CSS
     */
    addAnimationStyles() {
        if (document.getElementById('intervention-pip-styles')) return;

        const style = document.createElement('style');
        style.id = 'intervention-pip-styles';
        style.textContent = `
            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.5; }
            }

            @keyframes slideIn {
                from {
                    transform: translate(100%, 0);
                    opacity: 0;
                }
                to {
                    transform: translate(0, 0);
                    opacity: 1;
                }
            }

            #intervention-pip-container {
                animation: slideIn 0.4s ease-out;
            }

            #intervention-pip-container:hover {
                box-shadow: 0 8px 32px rgba(16, 185, 129, 0.4);
                border-color: rgba(16, 185, 129, 0.3);
            }
        `;
        document.head.appendChild(style);
    }

    /**
     * Supprimer le PiP
     */
    destroy() {
        if (this.pipContainer) {
            this.pipContainer.remove();
            this.pipContainer = null;
            this.clientVideo = null;
        }
    }
}

// Instance globale
window.InterventionPiP = new InterventionPiP();

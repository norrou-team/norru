@echo off
echo ========================================
echo  INSTALLATION MOTEUR DE RECHERCHE COMPLET
echo  Texte + Image + Voix
echo ========================================
echo.

echo [1/4] Installation de CLIP pour recherche par image...
pip install sentence-transformers --upgrade
pip install clip-by-openai
pip install torch torchvision --index-url https://download.pytorch.org/whl/cpu

echo.
echo [2/4] Installation des dependances supplementaires...
pip install pillow --upgrade
pip install numpy --upgrade
pip install scikit-learn --upgrade

echo.
echo [3/4] Verification des installations...
python -c "from sentence_transformers import SentenceTransformer; print('✅ SentenceTransformers OK')"
python -c "import torch; print('✅ PyTorch OK')"
python -c "from PIL import Image; print('✅ Pillow OK')"

echo.
echo [4/4] Telechargement du modele CLIP (première fois seulement, ~350 MB)...
python -c "from sentence_transformers import SentenceTransformer; model = SentenceTransformer('clip-ViT-B-32'); print('✅ Modele CLIP telecharge')"

echo.
echo ========================================
echo  INSTALLATION TERMINEE!
echo ========================================
echo.
echo Votre moteur de recherche est maintenant ULTRA-COMPLET:
echo   ✅ Recherche textuelle (1,455+ points de scoring)
echo   ✅ Recherche par image (CLIP - OpenAI)
echo   ✅ Recherche vocale (Web Speech API)
echo   ✅ IA contextuelle avancee
echo   ✅ Multi-modal (Image + Texte + Voix)
echo.
echo Pour lancer le serveur:
echo   python api_search_v2.py
echo.
echo Pour tester:
echo   Ouvrir diagnostic_complet.html dans Chrome/Edge
echo.
pause

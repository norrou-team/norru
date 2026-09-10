@echo off
echo ========================================
echo Installation des dependances Python IA
echo ========================================
echo.

REM Verifier si Python est installe
python --version >nul 2>&1
if errorlevel 1 (
    echo [ERREUR] Python n'est pas installe ou pas dans le PATH
    echo Telechargez Python depuis: https://www.python.org/downloads/
    pause
    exit /b 1
)

echo [OK] Python detecte
echo.

REM Mise a jour de pip
echo [1/7] Mise a jour de pip...
python -m pip install --upgrade pip

echo.
echo [2/7] Installation de NumPy...
pip install numpy

echo.
echo [3/7] Installation de Pillow...
pip install Pillow

echo.
echo [4/7] Installation d'OpenCV...
pip install opencv-python

echo.
echo [5/7] Installation de TensorFlow (peut prendre quelques minutes)...
pip install tensorflow

echo.
echo [6/7] Installation de spaCy...
pip install spacy

echo.
echo [7/7] Telechargement du modele francais spaCy...
python -m spacy download fr_core_news_sm

echo.
echo ========================================
echo Installation terminee !
echo ========================================
echo.
echo Modules installes:
echo - NumPy (calculs mathematiques)
echo - Pillow (traitement images)
echo - OpenCV (vision par ordinateur)
echo - TensorFlow (deep learning)
echo - spaCy (NLP francais)
echo.
echo Vous pouvez maintenant utiliser l'IA Python !
echo.
pause

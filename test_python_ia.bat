@echo off
echo ==========================================
echo TEST SYSTEME IA - KIMRAH
echo ==========================================
echo.

REM Test 1: Python
echo [TEST 1/7] Verification Python...
python --version
if errorlevel 1 (
    echo [ERREUR] Python non installe
    pause
    exit /b 1
)
echo [OK] Python detecte
echo.

REM Test 2: NumPy
echo [TEST 2/7] Test NumPy...
python -c "import numpy; print('[OK] NumPy version:', numpy.__version__)" 2>nul
if errorlevel 1 (
    echo [ERREUR] NumPy non installe
    echo Executez: pip install numpy
)
echo.

REM Test 3: Pillow
echo [TEST 3/7] Test Pillow...
python -c "import PIL; print('[OK] Pillow version:', PIL.__version__)" 2>nul
if errorlevel 1 (
    echo [ERREUR] Pillow non installe
    echo Executez: pip install Pillow
)
echo.

REM Test 4: OpenCV
echo [TEST 4/7] Test OpenCV...
python -c "import cv2; print('[OK] OpenCV version:', cv2.__version__)" 2>nul
if errorlevel 1 (
    echo [ERREUR] OpenCV non installe
    echo Executez: pip install opencv-python
)
echo.

REM Test 5: TensorFlow
echo [TEST 5/7] Test TensorFlow (peut prendre quelques secondes)...
python -c "import tensorflow as tf; print('[OK] TensorFlow version:', tf.__version__)" 2>nul
if errorlevel 1 (
    echo [AVERTISSEMENT] TensorFlow non installe
    echo Le systeme fonctionnera mais sans reconnaissance d'objets avancee
    echo Pour installer: pip install tensorflow
)
echo.

REM Test 6: spaCy
echo [TEST 6/7] Test spaCy...
python -c "import spacy; print('[OK] spaCy version:', spacy.__version__)" 2>nul
if errorlevel 1 (
    echo [AVERTISSEMENT] spaCy non installe
    echo Le systeme fonctionnera mais avec NLP basique
    echo Pour installer: pip install spacy
)
echo.

REM Test 7: Scripts Python
echo [TEST 7/7] Test scripts IA...
if exist "ai_image_analyzer.py" (
    echo [OK] ai_image_analyzer.py present
) else (
    echo [ERREUR] ai_image_analyzer.py manquant
)

if exist "ai_text_analyzer.py" (
    echo [OK] ai_text_analyzer.py present
) else (
    echo [ERREUR] ai_text_analyzer.py manquant
)

if exist "search_by_image_ai.php" (
    echo [OK] search_by_image_ai.php present
) else (
    echo [ERREUR] search_by_image_ai.php manquant
)
echo.

REM Test d'analyse de texte
echo ==========================================
echo TEST ANALYSE TEXTE
echo ==========================================
echo.
echo Analyse: "telephone Samsung noir"
python ai_text_analyzer.py "telephone Samsung noir"
echo.

echo ==========================================
echo TESTS TERMINES
echo ==========================================
echo.
echo Si vous voyez des [ERREUR], executez:
echo   install_python_dependencies.bat
echo.
pause

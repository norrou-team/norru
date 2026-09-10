from docx import Document
from docx.enum.section import WD_SECTION_START
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


OUT = "docs/Plan_detaille_memoire_NOURU.docx"


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for m, v in [("top", top), ("start", start), ("bottom", bottom), ("end", end)]:
        node = tc_mar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def set_table_width(table, widths):
    table.allow_autofit = False
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    for row in table.rows:
        for idx, width in enumerate(widths):
            cell = row.cells[idx]
            cell.width = Inches(width)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            set_cell_margins(cell)
            tc_pr = cell._tc.get_or_add_tcPr()
            tc_w = tc_pr.find(qn("w:tcW"))
            if tc_w is None:
                tc_w = OxmlElement("w:tcW")
                tc_pr.append(tc_w)
            tc_w.set(qn("w:w"), str(int(width * 1440)))
            tc_w.set(qn("w:type"), "dxa")


def add_field(paragraph, instr):
    run = paragraph.add_run()
    fld_begin = OxmlElement("w:fldChar")
    fld_begin.set(qn("w:fldCharType"), "begin")
    instr_text = OxmlElement("w:instrText")
    instr_text.set(qn("xml:space"), "preserve")
    instr_text.text = instr
    fld_sep = OxmlElement("w:fldChar")
    fld_sep.set(qn("w:fldCharType"), "separate")
    fld_end = OxmlElement("w:fldChar")
    fld_end.set(qn("w:fldCharType"), "end")
    run._r.extend([fld_begin, instr_text, fld_sep, fld_end])


def add_toc(doc):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    add_field(p, 'TOC \\o "1-3" \\h \\z \\u')
    p.add_run("La table des matières sera mise à jour automatiquement dans Word.")


def add_para(doc, text="", style=None, bold_lead=None):
    p = doc.add_paragraph(style=style) if style else doc.add_paragraph()
    if bold_lead and text.startswith(bold_lead):
        r = p.add_run(bold_lead)
        r.bold = True
        p.add_run(text[len(bold_lead):])
    else:
        p.add_run(text)
    return p


def add_bullets(doc, items, level=0):
    style = "List Bullet" if level == 0 else "List Bullet 2"
    for item in items:
        add_para(doc, item, style=style)


def add_numbered(doc, items):
    for item in items:
        add_para(doc, item, style="List Number")


def style_doc(doc):
    section = doc.sections[0]
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.paragraph_format.space_after = Pt(8)
    normal.paragraph_format.line_spacing = 1.333

    for name, size, color, before, after in [
        ("Heading 1", 16, "2E74B5", 18, 10),
        ("Heading 2", 13, "2E74B5", 12, 6),
        ("Heading 3", 12, "1F4D78", 8, 4),
    ]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(size)
        style.font.color.rgb = RGBColor.from_string(color)
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.keep_with_next = True

    for name in ["List Bullet", "List Bullet 2", "List Number"]:
        style = styles[name]
        style.font.name = "Calibri"
        style.font.size = Pt(11)
        style.paragraph_format.space_after = Pt(4)
        style.paragraph_format.line_spacing = 1.208


def add_footer(doc):
    section = doc.sections[0]
    footer = section.footer
    p = footer.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.add_run("Plan détaillé du mémoire - NOURU | Page ")
    add_field(p, "PAGE")


def add_cover(doc):
    for _ in range(3):
        doc.add_paragraph()
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run("PROJET DE MÉMOIRE DE DEA / MASTER RECHERCHE")
    r.bold = True
    r.font.size = Pt(14)

    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    r = p.add_run(
        "Conception, implémentation et évaluation d'un système hybride de recommandation "
        "basé sur l'intelligence artificielle pour la personnalisation des plateformes de "
        "commerce électronique : étude de cas de la marketplace NOURU en République "
        "Démocratique du Congo"
    )
    r.bold = True
    r.font.size = Pt(18)
    r.font.color.rgb = RGBColor(11, 37, 69)

    doc.add_paragraph()
    meta = [
        ("Domaine", "Informatique, Intelligence artificielle et systèmes de recommandation"),
        ("Niveau", "DEA / Master Recherche"),
        ("Nature du document", "Plan détaillé à valider avant rédaction intégrale"),
        ("Terrain d'étude", "Marketplace NOURU / KIMRAH, République Démocratique du Congo"),
        ("Version", "Version de cadrage académique"),
    ]
    table = doc.add_table(rows=len(meta), cols=2)
    table.style = "Table Grid"
    set_table_width(table, [1.8, 4.7])
    for i, (k, v) in enumerate(meta):
        table.cell(i, 0).text = k
        table.cell(i, 1).text = v
        set_cell_shading(table.cell(i, 0), "E8EEF5")
        for run in table.cell(i, 0).paragraphs[0].runs:
            run.bold = True
    doc.add_page_break()


def add_preliminaries(doc):
    doc.add_heading("Pages préliminaires prévues", level=1)
    add_para(
        doc,
        "Cette première version constitue le plan directeur du mémoire. Les pages préliminaires "
        "ci-dessous seront rédigées et finalisées après validation du plan, stabilisation des "
        "résultats expérimentaux et harmonisation de la bibliographie."
    )
    rows = [
        ("Page de garde", "Titre, institution, auteur, directeur, année académique."),
        ("Dédicace", "Texte bref et personnel, rédigé après validation finale."),
        ("Remerciements", "Remerciements institutionnels, scientifiques et professionnels."),
        ("Résumé", "Synthèse en français : contexte, objectif, méthode, résultats et apports."),
        ("Abstract", "Version anglaise du résumé."),
        ("Sigles et abréviations", "IA, ML, DL, API, SQL, NDCG, MAP, RDC, etc."),
        ("Listes", "Figures, tableaux et annexes générés après insertion des éléments définitifs."),
        ("Table des matières", "Générée automatiquement à partir des titres Word."),
    ]
    table = doc.add_table(rows=1, cols=2)
    table.style = "Table Grid"
    set_table_width(table, [2.2, 4.3])
    table.rows[0].cells[0].text = "Élément"
    table.rows[0].cells[1].text = "Contenu attendu"
    for cell in table.rows[0].cells:
        set_cell_shading(cell, "F2F4F7")
        for r in cell.paragraphs[0].runs:
            r.bold = True
    for item, detail in rows:
        cells = table.add_row().cells
        cells[0].text = item
        cells[1].text = detail
        set_table_width(table, [2.2, 4.3])


def add_intro(doc):
    doc.add_heading("Introduction générale", level=1)
    sections = [
        ("Contexte",
         "Situer la transformation numérique du commerce en RDC, l'émergence des marketplaces, "
         "la croissance de l'usage mobile et la nécessité de personnaliser l'accès aux produits "
         "dans un environnement où les catalogues deviennent plus volumineux."),
        ("Problématique",
         "Montrer que les plateformes de commerce électronique locales peuvent souffrir d'une "
         "faible personnalisation, d'une recherche produit parfois approximative, d'une exploitation "
         "limitée des traces comportementales et d'une difficulté à rapprocher efficacement clients, "
         "produits et boutiques."),
        ("Questions de recherche",
         "Formuler une question générale portant sur la conception d'un système hybride de "
         "recommandation pour NOURU, puis des questions spécifiques sur les données exploitables, "
         "les algorithmes, l'intégration technique et l'évaluation expérimentale."),
        ("Hypothèses",
         "Énoncer qu'une approche hybride combinant signaux comportementaux, contenu produit, "
         "popularité, contexte utilisateur et éventuellement embeddings peut améliorer la pertinence "
         "des recommandations par rapport à une approche simple fondée sur la popularité ou la "
         "recherche par mots-clés."),
        ("Objectifs",
         "Décliner l'objectif général en objectifs spécifiques : analyser l'existant, modéliser les "
         "besoins, concevoir l'architecture, implémenter un prototype, intégrer l'API au système "
         "NOURU, mesurer les performances et discuter les limites."),
        ("Choix et intérêt du sujet",
         "Justifier l'intérêt scientifique par la combinaison IA, systèmes hybrides et contexte africain "
         "sous-documenté; justifier l'intérêt pratique par l'amélioration de l'expérience client, de la "
         "visibilité des vendeurs et de la conversion commerciale."),
        ("Délimitation",
         "Limiter l'étude à la recommandation produit/boutique dans NOURU, à partir des données "
         "disponibles ou simulées de manière contrôlée, sans prétendre généraliser à tout le commerce "
         "électronique congolais."),
        ("Méthodologie",
         "Adopter une démarche mixte : revue de littérature, analyse du système existant, modélisation "
         "UML, conception logicielle, développement expérimental, évaluation hors ligne et interprétation "
         "critique des résultats."),
        ("Difficultés anticipées",
         "Mentionner la disponibilité des données réelles, la sparsité des interactions, la qualité des "
         "descriptions produits, le multilinguisme, les contraintes de connectivité et les limites de "
         "puissance serveur."),
        ("Structure du mémoire",
         "Présenter la logique des quatre chapitres : fondements, conception, implémentation, "
         "évaluation.")
    ]
    for title, body in sections:
        doc.add_heading(title, level=2)
        add_para(doc, body)


def add_chapter(doc, title, objective, parts):
    doc.add_heading(title, level=1)
    add_para(doc, "Objectif du chapitre : " + objective, bold_lead="Objectif du chapitre :")
    for heading, bullets in parts:
        doc.add_heading(heading, level=2)
        add_bullets(doc, bullets)
    add_para(
        doc,
        "Transition attendue : la synthèse devra préparer le chapitre suivant en montrant ce qui est "
        "acquis, ce qui reste à concevoir et les choix qui doivent être justifiés."
    )


def add_method_tables(doc):
    doc.add_heading("Méthodologie de validation scientifique", level=1)
    add_para(
        doc,
        "La rédaction finale devra distinguer les résultats observés dans NOURU, les résultats "
        "issus d'un jeu de données expérimental et les hypothèses formulées pour compléter les "
        "parties non encore mesurées."
    )
    table = doc.add_table(rows=1, cols=4)
    table.style = "Table Grid"
    set_table_width(table, [1.35, 1.65, 1.85, 1.65])
    headers = ["Axe", "Données", "Méthode", "Résultat attendu"]
    for i, h in enumerate(headers):
        table.rows[0].cells[i].text = h
        set_cell_shading(table.rows[0].cells[i], "F2F4F7")
        for r in table.rows[0].cells[i].paragraphs[0].runs:
            r.bold = True
    rows = [
        ("Pertinence", "clics, vues, achats, favoris", "train/test, top-N", "Precision, Recall, MAP, NDCG"),
        ("Performance", "logs applicatifs, API", "mesures chronométrées", "temps de réponse et charge"),
        ("Robustesse", "catalogue sparse", "tests par scénarios", "comportement en cold start"),
        ("Acceptabilité", "retours utilisateurs", "questionnaire court", "perception de personnalisation"),
    ]
    for row in rows:
        cells = table.add_row().cells
        for i, text in enumerate(row):
            cells[i].text = text
        set_table_width(table, [1.35, 1.65, 1.85, 1.65])


def add_bibliography(doc):
    doc.add_heading("Bibliographie indicative à consolider", level=1)
    add_para(
        doc,
        "Les références ci-dessous sont réelles et vérifiables. La rédaction finale devra citer "
        "uniquement les références effectivement mobilisées dans le texte, selon APA 7e édition."
    )
    refs = [
        "Adomavicius, G., & Tuzhilin, A. (2005). Toward the next generation of recommender systems: A survey of the state-of-the-art and possible extensions. IEEE Transactions on Knowledge and Data Engineering, 17(6), 734-749. https://doi.org/10.1109/TKDE.2005.99",
        "Aggarwal, C. C. (2016). Recommender systems: The textbook. Springer. https://doi.org/10.1007/978-3-319-29659-3",
        "Bobadilla, J., Ortega, F., Hernando, A., & Gutiérrez, A. (2013). Recommender systems survey. Knowledge-Based Systems, 46, 109-132. https://doi.org/10.1016/j.knosys.2013.03.012",
        "Burke, R. (2002). Hybrid recommender systems: Survey and experiments. User Modeling and User-Adapted Interaction, 12(4), 331-370. https://doi.org/10.1023/A:1021240730564",
        "Covington, P., Adams, J., & Sargin, E. (2016). Deep neural networks for YouTube recommendations. Proceedings of the 10th ACM Conference on Recommender Systems, 191-198. https://doi.org/10.1145/2959100.2959190",
        "DataReportal. (2025). Digital 2026: The Democratic Republic of the Congo. https://datareportal.com/reports/digital-2026-democratic-republic-of-the-congo",
        "Gómez-Uribe, C. A., & Hunt, N. (2015). The Netflix recommender system: Algorithms, business value, and innovation. ACM Transactions on Management Information Systems, 6(4), Article 13. https://doi.org/10.1145/2843948",
        "Gunawardana, A., & Shani, G. (2015). Evaluating recommender systems. In F. Ricci, L. Rokach, & B. Shapira (Eds.), Recommender systems handbook (2nd ed., pp. 265-308). Springer. https://doi.org/10.1007/978-1-4899-7637-6_8",
        "He, X., Liao, L., Zhang, H., Nie, L., Hu, X., & Chua, T. S. (2017). Neural collaborative filtering. Proceedings of the 26th International World Wide Web Conference, 173-182. https://doi.org/10.1145/3038912.3052569",
        "Jannach, D., Zanker, M., Felfernig, A., & Friedrich, G. (2010). Recommender systems: An introduction. Cambridge University Press.",
        "Koren, Y., Bell, R., & Volinsky, C. (2009). Matrix factorization techniques for recommender systems. Computer, 42(8), 30-37. https://doi.org/10.1109/MC.2009.263",
        "Lops, P., de Gemmis, M., & Semeraro, G. (2011). Content-based recommender systems: State of the art and trends. In F. Ricci, L. Rokach, B. Shapira, & P. B. Kantor (Eds.), Recommender systems handbook (pp. 73-105). Springer. https://doi.org/10.1007/978-0-387-85820-3_3",
        "Rendle, S. (2010). Factorization machines. 2010 IEEE International Conference on Data Mining, 995-1000. https://doi.org/10.1109/ICDM.2010.127",
        "Ricci, F., Rokach, L., & Shapira, B. (Eds.). (2015). Recommender systems handbook (2nd ed.). Springer. https://doi.org/10.1007/978-1-4899-7637-6",
        "Schafer, J. B., Konstan, J. A., & Riedl, J. (2001). E-commerce recommendation applications. Data Mining and Knowledge Discovery, 5, 115-153. https://doi.org/10.1023/A:1009804230409",
        "UNCTAD. (2025). Fast-tracking implementation of reforms enabling e-commerce and digital trade. United Nations.",
        "World Bank. (2023). From connectivity to services: Digital transformation in Africa. World Bank.",
    ]
    for ref in refs:
        p = add_para(doc, ref)
        p.paragraph_format.left_indent = Inches(0.35)
        p.paragraph_format.first_line_indent = Inches(-0.35)


def build():
    doc = Document()
    style_doc(doc)
    add_footer(doc)
    add_cover(doc)

    doc.add_heading("Table des matières", level=1)
    add_toc(doc)
    doc.add_page_break()

    add_preliminaries(doc)
    doc.add_page_break()
    add_intro(doc)

    add_chapter(
        doc,
        "Chapitre I - Fondements théoriques et revue de la littérature",
        "Établir le socle conceptuel des systèmes de recommandation fondés sur l'IA et identifier les lacunes auxquelles le cas NOURU peut répondre.",
        [
            ("Concepts fondamentaux", [
                "Définir l'intelligence artificielle, le Machine Learning, le Deep Learning et l'IA générative.",
                "Distinguer recommandation, recherche d'information, personnalisation et segmentation marketing.",
                "Expliquer les notions d'utilisateur, item, interaction, feedback explicite et feedback implicite.",
            ]),
            ("Familles de systèmes de recommandation", [
                "Présenter le filtrage collaboratif mémoire-based et model-based.",
                "Présenter le filtrage basé sur le contenu à partir des attributs produits, descriptions et images.",
                "Présenter les modèles hybrides : pondération, cascade, switching, feature augmentation et méta-niveau.",
                "Discuter les approches neuronales : embeddings, neural collaborative filtering et architectures two-tower.",
            ]),
            ("Commerce électronique et marketplaces", [
                "Analyser le rôle de la personnalisation dans la découverte produit, la conversion et la fidélisation.",
                "Identifier les contraintes spécifiques des marketplaces : multi-vendeurs, catalogues hétérogènes, confiance et qualité des données.",
                "Adapter l'analyse au contexte congolais : adoption mobile, connectivité, paiement, logistique et inclusion numérique.",
            ]),
            ("Travaux connexes et analyse critique", [
                "Comparer les contributions majeures de la littérature sur la précision, la diversité, le cold start et l'explicabilité.",
                "Identifier les limites des approches classiques en contexte de données rares.",
                "Formuler l'écart de recherche : hybridation contextualisée pour une marketplace locale en RDC.",
            ]),
        ],
    )

    add_chapter(
        doc,
        "Chapitre II - Analyse des besoins, modélisation et conception du système",
        "Transformer le problème scientifique en architecture fonctionnelle, modèle de données et choix de conception pour NOURU.",
        [
            ("Présentation et diagnostic de NOURU", [
                "Décrire la plateforme comme marketplace orientée produits, boutiques et interactions clients.",
                "Recenser les modules existants observables : produits, catégories, boutiques, panier, favoris, comparaison, avis, analytics et recherche IA.",
                "Analyser les limites actuelles : recommandation principalement heuristique, données comportementales dispersées, cold start et absence de protocole d'évaluation systématique.",
            ]),
            ("Besoins fonctionnels", [
                "Recommander des produits personnalisés sur la page d'accueil, les fiches produit, le panier et les pages boutique.",
                "Exploiter les vues, clics, recherches, paniers, achats, favoris, avis et catégories consultées.",
                "Gérer les nouveaux utilisateurs, les nouveaux produits et les produits peu consultés.",
                "Fournir une API de recommandation intégrable au PHP existant.",
            ]),
            ("Besoins non fonctionnels", [
                "Garantir temps de réponse court, robustesse, sécurité, traçabilité, confidentialité et évolutivité.",
                "Prévoir un fonctionnement acceptable lorsque les données sont incomplètes ou bruitées.",
                "Limiter la dépendance à des services externes coûteux dans un contexte de ressources serveur contraintes.",
            ]),
            ("Modélisation", [
                "Définir les acteurs : client, visiteur, vendeur, administrateur, moteur IA et base de données.",
                "Prévoir les diagrammes UML : cas d'utilisation, classes, séquences et activités.",
                "Modéliser les entités : User, Product, Category, Boutique, Interaction, Recommendation, SearchQuery et EvaluationMetric.",
                "Élaborer le modèle conceptuel et logique de données avec tables d'interactions et journal d'expérimentation.",
            ]),
            ("Architecture cible", [
                "Proposer une architecture PHP/MySQL existante connectée à un service Python de recommandation via API REST.",
                "Combiner trois sous-modèles : contenu produit, comportement utilisateur et popularité/contextualisation.",
                "Définir une stratégie de fusion des scores et un mécanisme de fallback.",
            ]),
        ],
    )

    add_chapter(
        doc,
        "Chapitre III - Implémentation et intégration dans NOURU",
        "Décrire la réalisation technique du prototype et son intégration progressive dans l'écosystème applicatif existant.",
        [
            ("Environnements et technologies", [
                "Présenter l'environnement matériel et logiciel : serveur local, PHP, MySQL, Python, JavaScript, API REST et librairies IA.",
                "Justifier les choix technologiques au regard de la maintenabilité, du coût et des compétences disponibles.",
                "Décrire les dépendances potentielles : scikit-learn, pandas, NumPy, FastAPI ou Flask selon l'implémentation retenue.",
            ]),
            ("Prétraitement et ingénierie des données", [
                "Nettoyer les textes produits, normaliser les catégories, gérer les prix, disponibilités et doublons.",
                "Construire une matrice utilisateur-produit à partir des interactions implicites.",
                "Créer des représentations de contenu à partir des titres, descriptions, catégories, marques, couleurs et tags.",
            ]),
            ("Moteur hybride de recommandation", [
                "Implémenter un score de contenu fondé sur similarité textuelle ou embeddings.",
                "Implémenter un score collaboratif lorsque les données utilisateur le permettent.",
                "Ajouter un score de popularité contrôlé pour les nouveaux utilisateurs.",
                "Fusionner les scores par pondération et tester plusieurs combinaisons.",
            ]),
            ("Intégration applicative", [
                "Créer les endpoints côté PHP et/ou Python pour demander des recommandations.",
                "Afficher les recommandations sur les interfaces pertinentes sans perturber le parcours d'achat.",
                "Prévoir la journalisation des impressions, clics et conversions pour l'évaluation.",
            ]),
            ("Sécurité et performance", [
                "Sécuriser les appels API, filtrer les entrées, contrôler les accès aux données utilisateur.",
                "Optimiser les requêtes SQL, créer des index et mettre en cache les recommandations non sensibles.",
                "Documenter les limites de charge et le plan de déploiement.",
            ]),
        ],
    )

    add_chapter(
        doc,
        "Chapitre IV - Évaluation expérimentale et perspectives",
        "Mesurer la performance scientifique et technique du système, interpréter les résultats et dégager les perspectives.",
        [
            ("Protocole expérimental", [
                "Décrire les jeux de données : données réelles anonymisées si disponibles, données historiques NOURU ou jeu simulé documenté.",
                "Définir les scénarios : nouvel utilisateur, utilisateur actif, nouveau produit, catalogue populaire et requêtes hybrides.",
                "Séparer entraînement, validation et test afin d'éviter les conclusions biaisées.",
            ]),
            ("Métriques", [
                "Mesurer Accuracy, Precision, Recall et F1-score lorsque le problème est formulé comme classification.",
                "Mesurer MAP et NDCG pour l'évaluation top-N des listes recommandées.",
                "Mesurer temps de réponse, temps d'entraînement et coût mémoire.",
            ]),
            ("Comparaison", [
                "Comparer le modèle hybride à des baselines : popularité, contenu seul et collaboratif seul.",
                "Analyser les écarts par type d'utilisateur, catégorie produit et densité de données.",
                "Étudier le compromis entre précision, diversité, fraîcheur et explicabilité.",
            ]),
            ("Discussion critique", [
                "Interpréter les résultats dans le contexte de la RDC et de NOURU.",
                "Identifier les limites : volume de données, biais de popularité, qualité des descriptions, confidentialité et généralisation.",
                "Proposer des perspectives : apprentissage en ligne, recommandation multimodale, A/B testing et tableaux de bord vendeurs.",
            ]),
        ],
    )

    doc.add_heading("Conclusion générale prévue", level=1)
    add_bullets(doc, [
        "Rappeler le problème initial et la contribution du système hybride proposé.",
        "Répondre explicitement à la question de recherche générale et aux questions spécifiques.",
        "Discuter la validation ou la non-validation des hypothèses à partir des résultats.",
        "Présenter les apports scientifiques, techniques et pratiques pour NOURU.",
        "Reconnaître les limites et ouvrir les perspectives de recherche.",
    ])

    add_method_tables(doc)

    doc.add_heading("Annexes prévues", level=1)
    add_bullets(doc, [
        "Annexe A : diagramme de cas d'utilisation.",
        "Annexe B : diagramme de classes.",
        "Annexe C : diagrammes de séquences et d'activités.",
        "Annexe D : modèle logique de données et scripts SQL.",
        "Annexe E : extraits de code essentiels du moteur de recommandation.",
        "Annexe F : captures d'écran de NOURU à insérer ultérieurement.",
        "Annexe G : tableaux détaillés des résultats expérimentaux.",
        "Annexe H : questionnaire éventuel d'évaluation utilisateur.",
    ])

    add_bibliography(doc)
    doc.save(OUT)


if __name__ == "__main__":
    build()

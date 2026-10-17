/**
 * Textes de l'interface, une ligne par texte avec ses 5 langues côte à côte (plus simple à relire et à compléter).
 * Fusionnés dans `translations` au chargement : `t("auth.tabLogin")` fonctionne comme les autres clés.
 * Ordre : [français, anglais, lingala, swahili, chinois]. Une langue absente retombe sur l'anglais puis le français.
 * Lingala, swahili et chinois : à faire relire par un locuteur natif avant une large diffusion.
 */
type Row = [fr: string, en: string, ln: string, sw: string, zh: string];

export const UI_STRINGS: Record<string, Row> = {
  // ── Connexion / inscription ──
  "auth.tabLogin": ["Connexion", "Log in", "Kokota", "Ingia", "登录"],
  "auth.tabSignup": ["Inscription", "Sign up", "Komikomisa", "Jisajili", "注册"],
  "auth.heroTitle": ["Le shopping en direct, en toute confiance", "Live shopping you can trust", "Kosomba na live, na kondima", "Ununuzi wa moja kwa moja, kwa uhakika", "值得信赖的直播购物"],
  "auth.perkShops": ["Boutiques vérifiées", "Verified shops", "Butiki oyo etalelami", "Maduka yaliyothibitishwa", "认证店铺"],
  "auth.perkPay": ["Paiement sécurisé", "Secure payment", "Kofuta na kimia", "Malipo salama", "安全支付"],
  "auth.perkLive": ["Achats en live", "Live shopping", "Kosomba na live", "Ununuzi mubashara", "直播购物"],
  "auth.titleLogin": ["Bon retour parmi nous", "Welcome back", "Boyei malamu lisusu", "Karibu tena", "欢迎回来"],
  "auth.titleSignup": ["Créer votre compte", "Create your account", "Salá compte na yo", "Fungua akaunti yako", "创建您的账户"],
  "auth.subLogin": ["Suivez vos commandes et achetez en toute sécurité.", "Track your orders and shop safely.", "Landa ba commande na yo mpe somba na kimia.", "Fuatilia oda zako na ununue kwa usalama.", "跟踪订单，安全购物。"],
  "auth.subSignup": ["Achetez auprès de boutiques vérifiées, ou ouvrez la vôtre.", "Buy from verified shops, or open your own.", "Somba epai ya ba butiki oyo etalelami, to fungola oyo na yo.", "Nunua kutoka maduka yaliyothibitishwa, au fungua lako.", "从认证店铺购买，或开设您自己的店铺。"],
  "auth.google": ["Continuer avec Google", "Continue with Google", "Kokoba na Google", "Endelea na Google", "使用 Google 继续"],
  "auth.fingerprint": ["Se connecter avec l'empreinte", "Log in with fingerprint", "Kokota na elembo ya mosapi", "Ingia kwa alama ya kidole", "使用指纹登录"],
  "auth.or": ["ou", "or", "to", "au", "或"],
  "auth.methodPassword": ["Mot de passe", "Password", "Liloba ya kobombama", "Nenosiri", "密码"],
  "auth.methodEmailCode": ["Code e-mail", "Email code", "Code ya e-mail", "Msimbo wa barua pepe", "邮箱验证码"],
  "auth.methodPhone": ["Téléphone", "Phone", "Telefone", "Simu", "手机"],
  "auth.emailLabel": ["E-mail", "Email", "E-mail", "Barua pepe", "邮箱"],
  "auth.passwordLabel": ["Mot de passe", "Password", "Liloba ya kobombama", "Nenosiri", "密码"],
  "auth.passwordPh": ["Votre mot de passe", "Your password", "Liloba na yo ya kobombama", "Nenosiri lako", "您的密码"],
  "auth.show": ["Afficher", "Show", "Lakisa", "Onyesha", "显示"],
  "auth.hide": ["Masquer", "Hide", "Bomba", "Ficha", "隐藏"],
  "auth.phoneLabel": ["Numéro de téléphone", "Phone number", "Nimero ya telefone", "Nambari ya simu", "手机号码"],
  "auth.codeEmail": ["Code reçu par e-mail", "Code received by email", "Code oyo ozwi na e-mail", "Msimbo uliopokelewa kwa barua pepe", "邮箱收到的验证码"],
  "auth.codeSms": ["Code reçu par SMS", "Code received by SMS", "Code oyo ozwi na SMS", "Msimbo uliopokelewa kwa SMS", "短信收到的验证码"],
  "auth.sixDigits": ["6 chiffres", "6 digits", "Mituya 6", "Tarakimu 6", "6位数字"],
  "auth.resend": ["Renvoyer le code", "Resend code", "Tinda code lisusu", "Tuma msimbo tena", "重新发送验证码"],
  "auth.resendIn": ["Renvoyer dans {s} s", "Resend in {s} s", "Tinda lisusu na {s} s", "Tuma tena baada ya sekunde {s}", "{s} 秒后重新发送"],
  "auth.remember": ["Rester connecté", "Stay signed in", "Tikala okotami", "Endelea kuingia", "保持登录"],
  "auth.forgot": ["Mot de passe oublié ?", "Forgot password?", "Obosani liloba ya kobombama?", "Umesahau nenosiri?", "忘记密码？"],
  "auth.client": ["Je suis client", "I'm a customer", "Nazali mosombi", "Mimi ni mteja", "我是买家"],
  "auth.vendor": ["Je suis vendeur", "I'm a seller", "Nazali moteki", "Mimi ni muuzaji", "我是卖家"],
  "auth.fullName": ["Nom complet", "Full name", "Nkombo mobimba", "Jina kamili", "全名"],
  "auth.fullNamePh": ["Prénom et nom", "First and last name", "Nkombo na post-nom", "Jina la kwanza na la mwisho", "名和姓"],
  "auth.phone": ["Téléphone", "Phone", "Telefone", "Simu", "手机"],
  "auth.yourShop": ["Votre boutique", "Your shop", "Butiki na yo", "Duka lako", "您的店铺"],
  "auth.shopName": ["Nom de la boutique", "Shop name", "Nkombo ya butiki", "Jina la duka", "店铺名称"],
  "auth.categories": ["Catégories", "Categories", "Ba catégorie", "Aina", "类别"],
  "auth.chooseCategories": ["Choisir une ou plusieurs catégories", "Choose one or more categories", "Pona catégorie moko to mingi", "Chagua aina moja au zaidi", "选择一个或多个类别"],
  "auth.city": ["Ville", "City", "Engumba", "Mji", "城市"],
  "auth.physicalShop": ["Boutique physique", "Physical shop", "Butiki ya solo", "Duka halisi", "实体店"],
  "auth.physicalHint": ["Les clients peuvent venir sur place (retrait en boutique).", "Customers can come in person (in-store pickup).", "Basombi bakoki koya kuna (kozwa na butiki).", "Wateja wanaweza kuja dukani (kuchukua dukani).", "顾客可到店（到店自提）。"],
  "auth.shopAddress": ["Adresse de la boutique", "Shop address", "Adresi ya butiki", "Anwani ya duka", "店铺地址"],
  "auth.idDoc": ["Pièce d'identité", "ID document", "Mokanda ya identité", "Kitambulisho", "身份证件"],
  "auth.idRequired": ["Requise pour vérifier votre boutique", "Required to verify your shop", "Esengeli mpo na kotalela butiki na yo", "Inahitajika kuthibitisha duka lako", "用于验证您的店铺"],
  "auth.idAdded": ["Document ajouté", "Document added", "Mokanda ebakisami", "Hati imeongezwa", "已添加文件"],
  "auth.add": ["Ajouter", "Add", "Bakisa", "Ongeza", "添加"],
  "auth.newPasswordPh": ["8 caractères minimum", "At least 8 characters", "Ba lettre 8 to koleka", "Angalau herufi 8", "至少8个字符"],
  "auth.confirmPassword": ["Confirmer le mot de passe", "Confirm password", "Ndimisa liloba ya kobombama", "Thibitisha nenosiri", "确认密码"],
  "auth.retype": ["Saisir à nouveau", "Type again", "Koma lisusu", "Andika tena", "再次输入"],
  "auth.mismatch": ["Les mots de passe ne correspondent pas.", "Passwords don't match.", "Ba liloba ya kobombama ekokani te.", "Nenosiri hazilingani.", "两次密码不一致。"],
  "auth.acceptTerms": ["J'accepte les conditions d'utilisation et la politique de confidentialité.", "I accept the terms of use and the privacy policy.", "Nandimi mibeko ya kosalela mpe politiki ya sekele.", "Ninakubali masharti ya matumizi na sera ya faragha.", "我接受使用条款和隐私政策。"],
  "auth.noAccount": ["Pas encore de compte ?", "No account yet?", "Ozali naino na compte te?", "Huna akaunti bado?", "还没有账户？"],
  "auth.hasAccount": ["Déjà inscrit ?", "Already registered?", "Osili komikomisa?", "Tayari umesajiliwa?", "已注册？"],
  "auth.secureFooter": ["Connexion chiffrée · Paiements sécurisés", "Encrypted connection · Secure payments", "Boyokani ya sekele · Kofuta na kimia", "Muunganisho uliosimbwa · Malipo salama", "加密连接 · 安全支付"],
  "auth.sendEmailCode": ["Envoyer le code e-mail", "Send email code", "Tinda code ya e-mail", "Tuma msimbo wa barua pepe", "发送邮箱验证码"],
  "auth.verifyEmailCode": ["Vérifier le code e-mail", "Verify email code", "Talela code ya e-mail", "Thibitisha msimbo wa barua pepe", "验证邮箱验证码"],

  // ── Tableau de bord vendeur (menu) ──
  "vendor.overview": ["Vue d'ensemble", "Overview", "Botali ya mobimba", "Muhtasari", "概览"],
  "vendor.orders": ["Commandes", "Orders", "Ba commande", "Oda", "订单"],
  "vendor.myShop": ["Ma boutique en ligne", "My online shop", "Butiki na ngai na internet", "Duka langu mtandaoni", "我的网店"],
  "vendor.products": ["Produits", "Products", "Biloko", "Bidhaa", "商品"],
  "vendor.promos": ["Promotions", "Promotions", "Ba promotion", "Ofa", "促销"],
  "vendor.live": ["Live shopping", "Live shopping", "Kosomba na live", "Ununuzi mubashara", "直播购物"],
  "vendor.marketing": ["Marketing", "Marketing", "Marketing", "Masoko", "营销"],
  "vendor.delivery": ["Livraison", "Delivery", "Kotinda", "Usafirishaji", "配送"],
  "vendor.reports": ["Rapports", "Reports", "Ba rapport", "Ripoti", "报表"],
  "vendor.config": ["Configuration", "Settings", "Bobongisi", "Mipangilio", "设置"],
  "vendor.secPilot": ["PILOTAGE", "MANAGE", "BOKAMBI", "USIMAMIZI", "管理"],
  "vendor.secSales": ["CATALOGUE & VENTES", "CATALOG & SALES", "BILOKO & BOTEKI", "BIDHAA NA MAUZO", "商品与销售"],
  "vendor.secClients": ["CLIENTS & LIVRAISON", "CUSTOMERS & DELIVERY", "BASOMBI & KOTINDA", "WATEJA NA USAFIRISHAJI", "客户与配送"],
  "vendor.secAnalytics": ["ANALYSES & RÉGLAGES", "ANALYTICS & SETTINGS", "BOTALI & BOBONGISI", "UCHAMBUZI NA MIPANGILIO", "分析与设置"],
  "vendor.space": ["Espace vendeur", "Seller space", "Esika ya moteki", "Eneo la muuzaji", "卖家中心"],

  // ── Panier ──
  "cart.title": ["Panier", "Cart", "Panier", "Kikapu", "购物车"],
  "cart.empty": ["Votre panier est vide", "Your cart is empty", "Panier na yo ezali mpamba", "Kikapu chako ni tupu", "您的购物车是空的"],
  "cart.emptyHint": ["Parcourez les boutiques et ajoutez vos articles ici.", "Browse shops and add your items here.", "Tala ba butiki mpe bakisa biloko na yo awa.", "Tembelea maduka na uongeze bidhaa hapa.", "浏览店铺并在此添加商品。"],
  "cart.summary": ["Récapitulatif", "Summary", "Bokuse", "Muhtasari", "订单摘要"],
  "cart.subtotal": ["Sous-total", "Subtotal", "Ndambo ya motuya", "Jumla ndogo", "小计"],
  "cart.total": ["Total à payer", "Total to pay", "Motuya mobimba ya kofuta", "Jumla ya kulipa", "应付总额"],
  "cart.promoCode": ["Code promo", "Promo code", "Code ya promotion", "Msimbo wa ofa", "优惠码"],
  "cart.apply": ["Appliquer", "Apply", "Salela", "Tumia", "使用"],
  "cart.note": ["Note pour la boutique (optionnel)", "Note for the shop (optional)", "Maloba mpo na butiki (soki olingi)", "Ujumbe kwa duka (hiari)", "给店铺的备注（可选）"],
};

const ORDER = ["fr", "en", "ln", "sw", "zh"] as const;

/** Ajoute les textes ci-dessus aux dictionnaires (sans écraser une clé déjà traduite ailleurs). */
export function mergeUiStrings(target: Record<string, Record<string, string>>) {
  for (const [key, row] of Object.entries(UI_STRINGS)) {
    ORDER.forEach((lang, i) => {
      const dict = (target[lang] = target[lang] || {});
      if (row[i] && dict[key] === undefined) dict[key] = row[i];
    });
  }
}

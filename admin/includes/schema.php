<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

/**
 * Détection adaptative des tables Nouru.
 * Retourne un tableau des noms de tables réels de la base.
 */
function nouru_schema(PDO $pdo): array {
    static $s = null;
    if ($s !== null) return $s;
    $s = [
        'users'          => detect_table($pdo, ['tbl_customer', 'customer', 'customers', 'user', 'users', 'client', 'clients']),
        'products'       => detect_table($pdo, ['tbl_product', 'product', 'products', 'produit', 'produits']),
        'categories'     => detect_table($pdo, ['tbl_top_category', 'category', 'categories', 'categorie', 'categories_tree']),
        'orders'         => detect_table($pdo, ['tbl_payment', 'tbl_payment_boutique', 'order', 'orders', 'commande', 'commandes', 'order_header']),
        'order_items'    => detect_table($pdo, ['tbl_order', 'order_item', 'order_items', 'order_line', 'commande_items']),
        'boutiques'      => detect_table($pdo, ['tbl_boutiques', 'tbl_boutique', 'boutique', 'boutiques', 'shop', 'shops', 'store', 'stores']),
        'payments'       => detect_table($pdo, ['tbl_payment', 'tbl_payment_boutique', 'payment', 'payments', 'paiement', 'paiements', 'transaction', 'transactions']),
        'messages'       => detect_table($pdo, ['tbl_messages', 'message', 'messages', 'chat_message', 'chat_messages']),
        'conversations'  => detect_table($pdo, ['tbl_conversations', 'conversation', 'conversations', 'chat_thread', 'chat_threads']),
        'notifications'  => detect_table($pdo, ['tbl_notifications', 'notification', 'notifications']),
        'reviews'        => detect_table($pdo, ['tbl_boutique_reviews', 'review', 'reviews', 'avis', 'rating', 'ratings']),
        'coupons'        => detect_table($pdo, ['tbl_coupons', 'coupon', 'coupons', 'promo_code', 'promo_codes']),
        'follows'        => detect_table($pdo, ['follow', 'follows', 'follower', 'followers']),
        'cart'           => detect_table($pdo, ['cart', 'carts', 'cart_item', 'panier']),
        'wishlist'       => detect_table($pdo, ['wishlist', 'favorite', 'favorites']),
        'lives'          => detect_table($pdo, ['tbl_lives', 'live_session', 'live_sessions', 'live_room', 'live_rooms', 'lives', 'live']),
        'deliveries'     => detect_table($pdo, ['delivery', 'deliveries', 'livraison', 'livraisons', 'shipment']),
        'active_users'   => detect_table($pdo, ['tbl_active_users', 'active_users', 'active_user', 'online_users']),
    ];
    return $s;
}

/**
 * Détermine la colonne principale (id, name, status, created_at) pour une table.
 */
function nouru_columns(PDO $pdo, string $table): array {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `$table`");
        $cols = array_column($st->fetchAll(), 'Field');
    } catch (Throwable $e) { $cols = []; }
    $pick = function (array $candidates) use ($cols) {
        foreach ($candidates as $c) if (in_array($c, $cols, true)) return $c;
        return null;
    };
    return $cache[$table] = [
        'all'     => $cols,
        'id'      => $pick(['id','ID','pk','p_id','cust_id','payment_id','order_id','product_id','boutique_id','conv_id','msg_id','review_id','live_id','cat_id','tcat_id','mcat_id']),
        'name'    => $pick(['name','title','p_name','product_name','customer_name','cust_name','full_name','display_name','nom_boutique','boutique_name','tcat_name','mcat_name','label']),
        'email'   => $pick(['email','customer_email','cust_email','user_email']),
        'phone'   => $pick(['phone','customer_phone','cust_phone','mobile','telephone']),
        'status'  => $pick(['status','payment_status','shipping_status','account_status','cust_status','state','etat','p_is_active','is_active','actif','active','verified']),
        'created' => $pick(['created_at','payment_date','order_date','date_creation','cust_datetime','cust_timestamp','last_update','created','date_added','date_create','dateCreated','addedon','date','timestamp']),
        'activity' => $pick(['last_activity','last_seen','last_update','updated_at','created_at']),
        'price'   => $pick(['price','paid_amount','p_current_price','unit_price','amount','total','montant','prix']),
        'image'   => $pick(['image','p_featured_photo','photo','photo_profil','picture','thumb','thumbnail','avatar']),
        'stock'   => $pick(['stock','p_qty','quantity','qty','inventory']),
        'user_fk' => $pick(['customer_id','user_id','cust_id','client_id','sender_id']),
        'boutique_fk' => $pick(['boutique_id','shop_id','store_id','vendor_id']),
    ];
}

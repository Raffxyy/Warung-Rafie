<?php
// includes/migrations.php
// Auto-migration system: Menambahkan kolom/tabel baru secara aman tanpa perlu re-import SQL.
// Setiap perintah dibungkus try-catch independen agar tidak saling menggagalkan.

function runMigrations($pdo) {
    // Flag session agar migration tidak dijalankan berulang kali dalam 1 request
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['_migrations_done'])) return;

    $migrations = [
        // === USERS TABLE ===
        "ALTER TABLE users MODIFY COLUMN role enum('user','admin','kasir') NOT NULL DEFAULT 'user'",
        "ALTER TABLE users ADD COLUMN patokan text DEFAULT NULL",
        "ALTER TABLE users ADD COLUMN loyalty_points int(11) NOT NULL DEFAULT 0",

        // === PRODUCTS TABLE ===
        "ALTER TABLE products ADD COLUMN satuan enum('pcs','kg') NOT NULL DEFAULT 'pcs'",
        "ALTER TABLE products MODIFY COLUMN stok decimal(10,2) NOT NULL DEFAULT 0.00",

        // === CART TABLE ===
        "ALTER TABLE cart MODIFY COLUMN jumlah decimal(10,2) NOT NULL DEFAULT 1.00",

        // === ORDER_DETAILS TABLE ===
        "ALTER TABLE order_details MODIFY COLUMN jumlah decimal(10,2) NOT NULL",

        // === ORDERS TABLE ===
        "ALTER TABLE orders MODIFY COLUMN user_id int(11) NULL DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN alamat_user text DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN patokan text DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN catatan text DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN latitude_user varchar(50) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN longitude_user varchar(50) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN jarak decimal(10,2) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN jarak_jalan decimal(10,2) DEFAULT NULL",
        "ALTER TABLE orders ADD COLUMN poin_didapat int(11) NOT NULL DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN poin_digunakan int(11) NOT NULL DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN potongan_poin decimal(12,2) NOT NULL DEFAULT 0.00",
        "ALTER TABLE orders ADD COLUMN tipe_order enum('online','offline') NOT NULL DEFAULT 'online'",
        "ALTER TABLE orders MODIFY COLUMN metode_pembayaran enum('transfer_bank','qris','tunai') NOT NULL",

        // === NEW TABLES ===
        "CREATE TABLE IF NOT EXISTS notifications (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) DEFAULT NULL,
            target_role enum('user','admin','kasir') DEFAULT NULL,
            judul varchar(200) NOT NULL,
            pesan text NOT NULL,
            tipe enum('order_baru','status_update','payment','system') NOT NULL DEFAULT 'system',
            link varchar(255) DEFAULT NULL,
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY idx_notif_read (user_id, is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS wishlist (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            product_id int(11) NOT NULL,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            UNIQUE KEY unique_wishlist (user_id, product_id),
            KEY product_id (product_id),
            CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS loyalty_log (
            id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            order_id int(11) DEFAULT NULL,
            poin int(11) NOT NULL,
            tipe enum('earned','used') NOT NULL,
            keterangan varchar(255) DEFAULT NULL,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY order_id (order_id),
            CONSTRAINT fk_loyalty_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_loyalty_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS settings (
            id int(11) NOT NULL AUTO_INCREMENT,
            setting_key varchar(100) NOT NULL,
            setting_value text DEFAULT NULL,
            updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (id),
            UNIQUE KEY setting_key (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS shipping_rules (
            id int(11) NOT NULL AUTO_INCREMENT,
            min_km decimal(5,2) NOT NULL DEFAULT 0.00,
            max_km decimal(5,2) NOT NULL DEFAULT 0.00,
            ongkir int(11) NOT NULL DEFAULT 0,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    // Default settings (INSERT IGNORE — hanya dimasukkan jika belum ada)
    $defaultSettings = [
        // Operasional
        ['jam_buka', '05:30'],
        ['jam_tutup', '21:00'],
        // Informasi Toko
        ['nama_toko', 'Warung Rafie'],
        ['deskripsi_toko', 'Toko kelontong modern yang menyediakan berbagai kebutuhan pokok sehari-hari dengan harga terjangkau dan pelayanan ramah.'],
        ['alamat_toko', 'Perumahan puri cendana Blok F 18 No 30 Rt 001 Rw 048'],
        // Kontak
        ['whatsapp_toko', '6281234567890'],
        ['instagram_toko', ''],
        ['facebook_toko', ''],
        // Pengantaran
        ['min_belanja_antar', '20000'],
        ['max_jarak_antar', '5'],
        // Pembayaran
        ['rek_bca_no', '1234567890'],
        ['rek_bca_nama', 'Warung Rafie'],
        ['rek_mandiri_no', '0987654321'],
        ['rek_mandiri_nama', 'Warung Rafie'],
        ['rek_bni_no', '1122334455'],
        ['rek_bni_nama', 'Warung Rafie'],
        ['qris_image', ''],
        // ORS API
        ['ors_api_key', 'eyJvcmciOiI1YjNjZTM1OTc4NTExMTAwMDFjZjYyNDgiLCJpZCI6IjMyNzMzNWUxYmVkYzRhZDU5OGMxNjk2M2RlY2ZiMzRjIiwiaCI6Im11cm11cjY0In0='],
        // Loyalitas
        ['loyalty_per_rupiah', '30000'],
        ['loyalty_potongan_per_10', '5000'],
        // Lokasi Toko
        ['warung_lat', '-6.23068101993119'],
        ['warung_lon', '107.06912066931423'],
        // Ongkir
        ['ongkir_per_km', ''],  // Jika diisi, override shipping_rules
        ['max_jarak_antar', '5'],
        // Telegram Bot
        ['telegram_bot_token', ''],
        ['telegram_chat_id', ''],
    ];

    // Run all schema migrations
    foreach ($migrations as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Exception $e) {
            // Silently ignore — kolom/tabel mungkin sudah ada
        }
    }

    // Insert default settings
    foreach ($defaultSettings as $setting) {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute($setting);
        } catch (Exception $e) {}
    }

    // Insert default shipping rules jika tabel kosong
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM shipping_rules")->fetchColumn();
        if ($count == 0) {
            $defaultRules = [
                [0.00, 2.00, 1000],
                [2.01, 3.10, 2000],
                [3.11, 5.00, 3000],
            ];
            $stmtRule = $pdo->prepare("INSERT INTO shipping_rules (min_km, max_km, ongkir) VALUES (?, ?, ?)");
            foreach ($defaultRules as $rule) {
                $stmtRule->execute($rule);
            }
        }
    } catch (Exception $e) {}

    // Insert default kasir account (password: kasir123)
    try {
        $kasirHash = password_hash('kasir123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (nama, email, password, phone, alamat, role) VALUES (?, ?, ?, ?, ?, 'kasir')");
        $stmt->execute(['Kasir Warung', 'kasir@warungrafie.com', $kasirHash, '081234567891', 'Toko Warung Rafie']);
    } catch (Exception $e) {}

    // Force update ORS API Key just in case it was already inserted as empty
    setSetting($pdo, 'ors_api_key', 'eyJvcmciOiI1YjNjZTM1OTc4NTExMTAwMDFjZjYyNDgiLCJpZCI6IjMyNzMzNWUxYmVkYzRhZDU5OGMxNjk2M2RlY2ZiMzRjIiwiaCI6Im11cm11cjY0In0=');

    $_SESSION['_migrations_done'] = true;
}

// Helper function untuk mengambil setting dari database
function getSetting($pdo, $key, $default = '') {
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Helper function untuk menyimpan setting ke database
function setSetting($pdo, $key, $value) {
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([$key, $value]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>

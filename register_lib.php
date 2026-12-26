<?php
/**
 * Daftar sendiri. Daftar guna borang masuk senarai permohonan sehingga admin luluskan;
 * daftar guna Google (email sudah disahkan) terus jadi akaun Pelajar.
 * Permohonan disimpan berasingan daripada `akaun`, jadi ia tidak boleh digunakan untuk log masuk.
 */
function register_setup($db)
{
    site_setup($db);
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS akaun_mohon (
        id INT AUTO_INCREMENT PRIMARY KEY,
        level CHAR(1) NOT NULL,
        username VARCHAR(50) NOT NULL,
        password VARCHAR(255) NOT NULL,
        fullname VARCHAR(100) NOT NULL,
        nomatrik VARCHAR(30) NOT NULL DEFAULT '',
        sesi VARCHAR(20) NOT NULL DEFAULT '',
        email VARCHAR(100) NOT NULL,
        site_id INT NOT NULL DEFAULT 1,
        requested_at INT NOT NULL,
        ip VARCHAR(45) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Rekod survey dikaitkan ikut nama penuh, jadi nama yang sudah ada rekod tidak boleh diambil orang baharu
function register_name_taken($db, $name)
{
    return (bool) rbac_query($db, 'SELECT 1 FROM akaun WHERE fullname = ?', 's', $name)
        || (bool) rbac_query($db, 'SELECT 1 FROM entrance WHERE fullname = ?', 's', $name)
        || (bool) rbac_query($db, 'SELECT 1 FROM ext WHERE fullname = ?', 's', $name);
}

// Mesej ralat jika maklumat bertembung dengan akaun sedia ada, atau null
function register_conflict($db, $username, $email, $name)
{
    if (rbac_query($db, 'SELECT 1 FROM akaun WHERE username = ?', 's', $username)) {
        return 'Username sudah digunakan.';
    }
    if (rbac_query($db, 'SELECT 1 FROM akaun WHERE LOWER(TRIM(email)) = LOWER(?)', 's', $email)) {
        return 'Email ini sudah ada akaun. Sila log masuk atau guna "Lupa kata laluan".';
    }
    if (register_name_taken($db, $name)) {
        return 'Nama penuh ini sudah ada dalam sistem. Sila hubungi admin.';
    }
    return null;
}

function register_create($db, $level, $username, $hash, $name, $matric, $sesi, $email, $site)
{
    rbac_query($db, "INSERT INTO akaun (username, password, level, fullname, nomatrik, email, sesi, status, site_id) VALUES (?, ?, ?, ?, ?, ?, ?, '2', ?)", 'sssssssi', $username, $hash, (string) $level, $name, $matric, $email, $sesi, (int) $site);
    $label = (int) $level === 1 ? 'Pelajar' : 'Pensyarah';
    rbac_query($db, 'INSERT INTO activity_history (activity, created_date, site_id) VALUES (?, NOW(), ?)', 'si', "$label baru telah mendaftar $name", (int) $site);
    return (int) (rbac_query($db, 'SELECT id FROM akaun WHERE username = ? AND level IN (1,2)', 's', $username)[0]['id'] ?? 0);
}

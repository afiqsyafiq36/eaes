<?php
/**
 * CHIP Collect (https://docs.chip-in.asia): setiap akaun guna Brand ID dan secret key sendiri.
 * Hosting percuma menyekat webhook, jadi status disemak dengan GET /purchases/{id}/ bila page dibuka.
 * Secret key disimpan tersulit; kunci sulit ada dalam secret_key.php di server (tidak masuk git).
 */
require_once __DIR__ . '/collect_lib.php';

function chip_setup($db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_payment_chip (owner_id INT PRIMARY KEY, brand_id CHAR(36) NOT NULL, secret TEXT NOT NULL) $options");
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS cost_chip_purchases (purchase_id VARCHAR(64) PRIMARY KEY, collection_id INT NOT NULL, owner_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL, email VARCHAR(120) NOT NULL, url VARCHAR(255) NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'created', created_at INT NOT NULL, KEY (collection_id)) $options");
}

// Kunci sulit server; dijana sekali. null jika folder tidak boleh ditulis
function chip_master_key()
{
    $file = __DIR__ . '/secret_key.php';
    if (!is_file($file)) {
        $handle = @fopen($file, 'x');
        if ($handle) {
            fwrite($handle, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
            fclose($handle);
        }
    }
    $hex = is_file($file) ? require $file : '';
    return is_string($hex) && strlen($hex) === 64 ? hex2bin($hex) : null;
}

function chip_encrypt($text, $key)
{
    $iv = random_bytes(12);
    $data = openssl_encrypt($text, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $data);
}

// Akaun CHIP pemilik dengan secret yang sudah dinyahsulit, atau null
function chip_account($db, $owner)
{
    chip_setup($db);
    $row = rbac_query($db, 'SELECT * FROM cost_payment_chip WHERE owner_id = ?', 'i', (int) $owner)[0] ?? null;
    $key = $row ? chip_master_key() : null;
    if (!$key) {
        return null;
    }
    $raw = base64_decode($row['secret']);
    $secret = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $secret === false ? null : ['brand_id' => $row['brand_id'], 'secret' => $secret];
}

function chip_base()
{
    // EAES_CHIP_API hanya untuk ujian local
    return defined('EAES_CHIP_API') ? EAES_CHIP_API : 'https://gate.chip-in.asia/api/v1/';
}

// Pulangkan [kod HTTP, data]; kod 0 bermaksud CHIP tidak dapat dihubungi
function chip_request($secret, $method, $path, $body = null)
{
    $curl = curl_init(chip_base() . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $secret, 'Content-Type: application/json'],
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($curl);
    $code = $response === false ? 0 : (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $data = json_decode((string) $response, true);
    return [$code, is_array($data) ? $data : []];
}

// Cipta (atau guna semula) bil CHIP untuk satu kutipan; pulangkan checkout URL atau null
function chip_checkout($db, $account, $row, $email)
{
    $old = rbac_query($db, 'SELECT url FROM cost_chip_purchases WHERE collection_id = ? AND amount = ? AND email = ? AND status = ? AND created_at > ? ORDER BY created_at DESC LIMIT 1', 'isssi', (int) $row['id'], $row['amount'], $email, 'created', time() - 1800);
    if ($old) {
        return $old[0]['url'];
    }
    if (rbac_query($db, 'SELECT COUNT(*) AS n FROM cost_chip_purchases WHERE collection_id = ? AND created_at > ?', 'ii', (int) $row['id'], time() - 86400)[0]['n'] >= 10) {
        return null;
    }
    $back = collect_pay_url($row['token']) . '&chip=back';
    [$code, $data] = chip_request($account['secret'], 'POST', 'purchases/', [
        'brand_id' => $account['brand_id'],
        'client' => ['email' => $email, 'full_name' => mb_substr($row['customer'], 0, 100)],
        'purchase' => ['currency' => 'MYR', 'products' => [['name' => mb_substr($row['title'], 0, 100), 'price' => (int) round($row['amount'] * 100)]]],
        'reference' => 'EAES-' . (int) $row['id'],
        'success_redirect' => $back,
        'failure_redirect' => $back,
    ]);
    $url = (string) ($data['checkout_url'] ?? '');
    $id = (string) ($data['id'] ?? '');
    if ($code !== 201 || $id === '' || parse_url($url, PHP_URL_HOST) !== parse_url(chip_base(), PHP_URL_HOST)) {
        return null;
    }
    rbac_query($db, 'INSERT INTO cost_chip_purchases (purchase_id, collection_id, owner_id, amount, email, url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', 'siisssi', $id, (int) $row['id'], (int) $row['owner_id'], $row['amount'], $email, $url, time());
    collect_event($db, $row['id'], 'Pembayar buka CHIP');
    return $url;
}

// Semak bil CHIP bagi satu kutipan yang belum dibayar; true jika baru disahkan dibayar
function chip_sync($db, $id)
{
    chip_setup($db);
    $row = rbac_query($db, "SELECT * FROM cost_collections WHERE id = ? AND status = 'pending'", 'i', (int) $id)[0] ?? null;
    $account = $row ? chip_account($db, $row['owner_id']) : null;
    if (!$account) {
        return false;
    }
    $purchases = rbac_query($db, "SELECT * FROM cost_chip_purchases WHERE collection_id = ? AND status NOT IN ('paid', 'mismatch') ORDER BY created_at DESC LIMIT 3", 'i', (int) $id);
    foreach ($purchases as $purchase) {
        [$code, $data] = chip_request($account['secret'], 'GET', 'purchases/' . rawurlencode($purchase['purchase_id']) . '/');
        if ($code !== 200 || ($data['status'] ?? '') !== 'paid') {
            continue;
        }
        // Jumlah mesti sama dengan kutipan semasa (jumlah mungkin diubah selepas bil dibuat)
        if ((int) ($data['purchase']['total'] ?? 0) !== (int) round($row['amount'] * 100) || ($data['brand_id'] ?? '') !== $account['brand_id'] || ($data['purchase']['currency'] ?? '') !== 'MYR') {
            rbac_query($db, "UPDATE cost_chip_purchases SET status = 'mismatch' WHERE purchase_id = ?", 's', $purchase['purchase_id']);
            collect_event($db, $id, 'CHIP: bayaran tidak sepadan dengan jumlah, semak di portal CHIP');
            continue;
        }
        rbac_query($db, "UPDATE cost_chip_purchases SET status = 'paid' WHERE purchase_id = ?", 's', $purchase['purchase_id']);
        rbac_query($db, "UPDATE cost_collections SET status = 'paid', paid_on = ? WHERE id = ? AND status = 'pending'", 'si', date('Y-m-d'), (int) $id);
        $test = empty($data['is_test']) ? '' : ' (mod ujian)';
        collect_event($db, $id, 'Dibayar melalui CHIP' . $test);
        cost_log($db, (int) $row['owner_id'], 'Bayaran CHIP' . $test, $row['title'] . ' ' . cost_money($row['amount']));
        return true;
    }
    return false;
}

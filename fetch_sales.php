<?php
/**
 * Machine Test - Fetch & Store Sales Data
 * Author: Your Name
 * Description: Fetches sales data from API and stores in SQLite database
 */

// ============================================================
// CONFIGURATION - API credentials
// ============================================================
$app_key      = 'srd2neaq1xg7bzc6uyk5jmwv98o4tpfh';
$app_secret   = 'fd08934c5224af4c975015e599d60a74bf857b4a';
$access_token = '0442e1ee9899bc3806f1a40be490af4ec5c6602a';
$rest_id      = '51wok2zxnsad';
$from_date    = urlencode('2025-01-20 00:00:00');
$to_date      = urlencode('2025-01-20 23:59:59');

// Build the full API URL
$apiUrl = "http://api.petpooja.com/V1/orders/get_sales_data/"
        . "?app_key=$app_key"
        . "&app_secret=$app_secret"
        . "&access_token=$access_token"
        . "&restID=$rest_id"
        . "&from_date=$from_date"
        . "&to_date=$to_date";

// ============================================================
// STEP 1 - FETCH DATA FROM API (with retry if it fails)
// ============================================================
echo "========================================\n";
echo " Sales Data Fetcher - Starting...\n";
echo "========================================\n\n";

echo "Connecting to API...\n";

$maxRetries = 3;  // will try 3 times if it fails
$apiData    = null;

for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {

    echo "Attempt $attempt of $maxRetries...\n";

    // Use cURL to call the API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    // Check if we got a good response
    if ($httpCode == 200 && $response) {
        $apiData = json_decode($response, true);
        echo "SUCCESS! Data received from API.\n\n";
        break; // stop trying, we got the data
    } else {
        echo "Failed! HTTP Code: $httpCode\n";
        if ($curlErr) {
            echo "Error: $curlErr\n";
        }
        if ($attempt < $maxRetries) {
            echo "Waiting 3 seconds before retry...\n";
            sleep(3);
        }
    }
}

// If still no data after 3 tries, stop the script
if (!$apiData) {
    die("ERROR: Could not get data from API after $maxRetries attempts. Stopping.\n");
}

// ============================================================
// SHOW THE RAW RESPONSE - so you can see what came from API
// ============================================================
echo "--- RAW API RESPONSE (check this!) ---\n";
print_r($apiData);
echo "---------------------------------------\n\n";

// ============================================================
// STEP 2 - CREATE SQLITE DATABASE AND TABLE
// ============================================================
echo "Setting up SQLite database...\n";

try {
    // This creates sales_data.db file in your project folder
    $db = new PDO('sqlite:' . __DIR__ . '/sales_data.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create the table (if it doesn't already exist)
    $db->exec("CREATE TABLE IF NOT EXISTS sales_data (
        id                 INTEGER PRIMARY KEY AUTOINCREMENT,
        receipt_number     TEXT,
        sale_date          TEXT,
        transaction_time   TEXT,
        sale_amount        REAL,
        tax_amount         REAL,
        discount_amount    REAL,
        round_off          REAL,
        net_sale           REAL,
        payment_mode       TEXT,
        order_type         TEXT,
        transaction_status TEXT
    )");

    echo "Database created successfully!\n\n";

} catch (PDOException $e) {
    die("DATABASE ERROR: " . $e->getMessage() . "\n");
}

// ============================================================
// STEP 3 - INSERT DATA INTO DATABASE
// ============================================================

// Get the list of records from API response
// NOTE: if this doesn't work, check the RAW RESPONSE
// printed above and tell me what key the data is under
$records = $apiData['data'] ?? $apiData['orders'] ?? [];

// Check if we have any records
if (empty($records)) {
    echo "WARNING: No records found in API response!\n";
    echo "Look at the RAW RESPONSE above to find the correct key.\n";
    exit;
}

echo "Found " . count($records) . " records. Saving to database...\n";

// Prepare the insert query
$sql = "INSERT INTO sales_data (
            receipt_number,
            sale_date,
            transaction_time,
            sale_amount,
            tax_amount,
            discount_amount,
            round_off,
            net_sale,
            payment_mode,
            order_type,
            transaction_status
        ) VALUES (
            :receipt_number,
            :sale_date,
            :transaction_time,
            :sale_amount,
            :tax_amount,
            :discount_amount,
            :round_off,
            :net_sale,
            :payment_mode,
            :order_type,
            :transaction_status
        )";

$stmt  = $db->prepare($sql);
$count = 0;

// Loop through each record and insert into database
foreach ($records as $row) {
    try {
        $stmt->execute([
            ':receipt_number'     => $row['receipt_number']     ?? '',
            ':sale_date'          => $row['sale_date']          ?? '',
            ':transaction_time'   => $row['transaction_time']   ?? '',
            ':sale_amount'        => $row['invoice_amount']     ?? 0,
            ':tax_amount'         => $row['tax_amount']         ?? 0,
            ':discount_amount'    => $row['discount_amount']    ?? 0,
            ':round_off'          => $row['round_off']          ?? 0,
            ':net_sale'           => $row['net_sale']           ?? 0,
            ':payment_mode'       => $row['payment_mode']       ?? '',
            ':order_type'         => $row['order_type']         ?? '',
            ':transaction_status' => $row['transaction_status'] ?? '',
        ]);
        $count++;
    } catch (PDOException $e) {
        echo "Error inserting record: " . $e->getMessage() . "\n";
    }
}

// ============================================================
// DONE!
// ============================================================
echo "\n========================================\n";
echo " FINISHED! $count records saved.\n";
echo " Check your folder for sales_data.db\n";
echo "========================================\n";
?>
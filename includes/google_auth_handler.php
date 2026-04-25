<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'msg' => 'Invalid request method.']);
    exit;
}

$id_token = $_POST['id_token'] ?? '';

if (empty($id_token)) {
    echo json_encode(['success' => false, 'msg' => 'No ID token provided.']);
    exit;
}

// Verify token with Google
// In a real production environment with Composer, use: $payload = $client->verifyIdToken($id_token);
// For Vanilla PHP without Composer, we use Google's tokeninfo endpoint.
$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;
$response = file_get_contents($url);
$data = json_decode($response, true);

if (!$data || isset($data['error'])) {
    echo json_encode(['success' => false, 'msg' => 'Invalid Google token.']);
    exit;
}

// Validate audience (important for security)
if ($data['aud'] !== GOOGLE_CLIENT_ID) {
    echo json_encode(['success' => false, 'msg' => 'Audience mismatch.']);
    exit;
}

$google_id = $data['sub'];
$email = $data['email'];
$name = $data['name'];
$picture = $data['picture'] ?? null;

try {
    // 1. Check if user exists with this Google ID
    $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE google_id = ?");
    $stmt->execute([$google_id]);
    $user = $stmt->fetch();

    if (!$user) {
        // 2. Check if user exists with the same email
        $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Link existing account to Google
            $pdo->prepare("UPDATE dg_users SET google_id = ?, profile_photo = COALESCE(profile_photo, ?) WHERE id = ?")
                ->execute([$google_id, $picture, $user['id']]);
        } else {
            // 3. Create new user
            $token = bin2hex(random_bytes(32));
            $new_ref_code = 'DG' . strtoupper(substr(uniqid(), -6));
            
            $stmt = $pdo->prepare("INSERT INTO dg_users (name, email, google_id, profile_photo, session_token, referral_code, is_verified, password_hash) VALUES (?, ?, ?, ?, ?, ?, 1, '')");
            $stmt->execute([$name, $email, $google_id, $picture, $token, $new_ref_code]);
            
            $stmt = $pdo->prepare("SELECT * FROM dg_users WHERE id = ?");
            $stmt->execute([$pdo->lastInsertId()]);
            $user = $stmt->fetch();
        }
    }

    // Login the user
    unset($user['password_hash']);
    
    // Refresh session token
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE dg_users SET session_token = ? WHERE id = ?")->execute([$token, $user['id']]);
    $user['session_token'] = $token;
    
    $_SESSION['user'] = $user;
    
    // Set remember cookie
    setcookie('dg_user_email', $user['email'], time() + (86400 * 365 * 10), "/");

    echo json_encode(['success' => true, 'msg' => 'Logged in with Google!', 'user' => $user]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'msg' => 'Database error: ' . $e->getMessage()]);
}

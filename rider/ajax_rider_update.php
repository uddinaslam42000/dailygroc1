<?php
require_once __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['rider'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['rider']['id'];
$action = $_REQUEST['action'] ?? '';

header('Content-Type: application/json');

switch ($action) {
    case 'toggle_online':
        $status = $_POST['status'] ?? 0;
        $stmt = $pdo->prepare("UPDATE dg_riders SET is_online = ? WHERE id = ?");
        $stmt->execute([$status, $rider_id]);
        echo json_encode(['success' => true]);
        break;

    case 'update_location':
        $lat = $_POST['lat'] ?? null;
        $lng = $_POST['lng'] ?? null;
        if ($lat && $lng) {
            $stmt = $pdo->prepare("UPDATE dg_riders SET current_lat = ?, current_lng = ? WHERE id = ?");
            $stmt->execute([$lat, $lng, $rider_id]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'get_order_items':
        $order_id = $_GET['order_id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM dg_order_items WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll();
        echo json_encode(['items' => $items]);
        break;

    case 'check_orders':
        // 1. Garage Collection: Cleanup expired offers (>60 seconds)
        $pdo->exec("UPDATE dg_orders SET rider_id = NULL, rider_assigned_at = NULL 
                    WHERE status = 'placed' AND rider_id IS NOT NULL AND rider_assigned_at < NOW() - INTERVAL 60 SECOND");

        // 2. Assignment Engine: Find unassigned orders and assign to nearest available rider
        $stmt = $pdo->query("SELECT id FROM dg_orders WHERE status = 'placed' AND rider_id IS NULL");
        $unassignedOrders = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($unassignedOrders as $oid) {
            // Find an online and available rider who hasn't declined this order yet
            // Order by distance (if lat/lng existed on order, we'd use ST_Distance_Sphere. Since order doesn't have lat/lng directly in schema, we just pick earliest available for now.)
            $stmtRider = $pdo->prepare("SELECT id FROM dg_riders 
                WHERE is_online = 1 AND is_available = 1 AND last_poll_at > NOW() - INTERVAL 5 MINUTE
                AND id NOT IN (SELECT entity_id FROM dg_order_assignment_log WHERE order_id = ? AND entity_type = 'rider' AND action IN ('declined', 'timeout'))
                ORDER BY RAND() LIMIT 1"); // Ideally ordered by distance
            $stmtRider->execute([$oid]);
            $candidate = $stmtRider->fetchColumn();
            
            if ($candidate) {
                // Offer it to this rider
                $pdo->prepare("UPDATE dg_orders SET rider_id = ?, rider_assigned_at = NOW() WHERE id = ?")->execute([$candidate, $oid]);
                // Log notification
                $pdo->prepare("INSERT INTO dg_order_assignment_log (order_id, entity_type, entity_id, action) VALUES (?, 'rider', ?, 'notified')")->execute([$oid, $candidate]);
            }
        }

        // 3. Return the order currently offered or assigned to this rider
        // We return an order if it's placed+offered OR assigned.
        $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone 
                              FROM dg_orders o 
                              JOIN dg_users u ON o.user_id = u.id 
                              WHERE o.rider_id = ? AND (o.status = 'assigned' OR (o.status = 'placed' AND o.rider_assigned_at >= NOW() - INTERVAL 60 SECOND))
                              ORDER BY o.created_at DESC LIMIT 1");
        $stmt->execute([$rider_id]);
        $order = $stmt->fetch();
        
        echo json_encode(['order' => $order]);
        break;

    case 'accept_order':
        $order_id = $_POST['order_id'] ?? 0;
        // Check if still offered to this rider
        $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone 
                              FROM dg_orders o 
                              JOIN dg_users u ON o.user_id = u.id 
                              WHERE o.id = ? AND o.rider_id = ? AND o.status IN ('placed', 'assigned')");
        $stmt->execute([$order_id, $rider_id]);
        $order = $stmt->fetch();

        if ($order && $order['status'] !== 'assigned') {
            $stmt = $pdo->prepare("UPDATE dg_orders SET status = 'assigned', rider_accepted_at = NOW() WHERE id = ?");
            $stmt->execute([$order_id]);
            
            // Log acceptance
            $pdo->prepare("INSERT INTO dg_order_assignment_log (order_id, entity_type, entity_id, action) VALUES (?, 'rider', ?, 'accepted')")->execute([$order_id, $rider_id]);
            // Add to history
            $pdo->prepare("INSERT IGNORE INTO dg_order_status_history (order_id, status) VALUES (?, 'assigned')")->execute([$order_id]);
        }

        if ($order) {
            $order['status'] = 'assigned'; // Force to assigned for frontend
            echo json_encode(['success' => true, 'order' => $order]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Order no longer available']);
        }
        break;

    case 'decline_order':
        $order_id = $_POST['order_id'] ?? 0;
        
        // Clear order so another rider can get it immediately
        $stmt = $pdo->prepare("UPDATE dg_orders SET rider_id = NULL, rider_assigned_at = NULL WHERE id = ? AND rider_id = ? AND status = 'placed'");
        $stmt->execute([$order_id, $rider_id]);
        
        // Log declining to avoid reoffering
        $pdo->prepare("INSERT INTO dg_order_assignment_log (order_id, entity_type, entity_id, action) VALUES (?, 'rider', ?, 'declined')")->execute([$order_id, $rider_id]);
        
        echo json_encode(['success' => true]);
        break;

    case 'update_status':
        $order_id = $_POST['order_id'] ?? 0;
        $status = $_POST['status'] ?? '';
        
        $valid_statuses = ['assigned', 'packed', 'picked_up', 'on_way', 'arrived', 'delivered'];
        if (in_array($status, $valid_statuses)) {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE dg_orders SET status = ? WHERE id = ? AND rider_id = ?");
            $stmt->execute([$status, $order_id, $rider_id]);

            // Add to history
            $stmt = $pdo->prepare("INSERT INTO dg_order_status_history (order_id, status) VALUES (?, ?)");
            $stmt->execute([$order_id, $status]);

            if ($status === 'delivered') {
                require_once __DIR__ . '/../includes/earnings_helper.php';
                $earningsHelper = new EarningsHelper($pdo);
                $earned = $earningsHelper->calculateForOrder($order_id);

                // --- Referral Reward Logic ---
                $stmt = $pdo->prepare("SELECT user_id, grand_total FROM dg_orders WHERE id = ?");
                $stmt->execute([$order_id]);
                $orderData = $stmt->fetch();
                $cust_id = $orderData['user_id'];
                $total = $orderData['grand_total'];

                // Check if this is the user's first delivered order
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM dg_orders WHERE user_id = ? AND status = 'delivered' AND id != ?");
                $stmt->execute([$cust_id, $order_id]);
                $pastOrders = $stmt->fetchColumn();

                $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM dg_settings WHERE setting_key LIKE 'referral_%'");
                $stmt->execute();
                $ref_settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

                if ($pastOrders == 0 && ($ref_settings['referral_system_enabled'] ?? '0') == '1') {
                    $min_spend = (float)($ref_settings['referral_min_order_value'] ?? 300);
                    $reward = (float)($ref_settings['referral_reward_amount'] ?? 50);

                    if ($total >= $min_spend) {
                        // Find who referred this user
                        $stmt = $pdo->prepare("SELECT referred_by FROM dg_users WHERE id = ?");
                        $stmt->execute([$cust_id]);
                        $referrer_id = $stmt->fetchColumn();

                        if ($referrer_id) {
                            $limit = (float)($ref_settings['referral_monthly_limit'] ?? 1000);

                            // Check Referrer's Monthly Total
                            $stmt = $pdo->prepare("SELECT SUM(amount) FROM dg_referral_rewards WHERE user_id = ? AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
                            $stmt->execute([$referrer_id]);
                            $referrer_monthly = (float)$stmt->fetchColumn();

                            if (($referrer_monthly + $reward) <= $limit) {
                                // Credit Referrer
                                $pdo->prepare("UPDATE dg_users SET referral_balance = referral_balance + ? WHERE id = ?")->execute([$reward, $referrer_id]);
                                // Log Reward
                                $pdo->prepare("INSERT INTO dg_referral_rewards (user_id, order_id, amount) VALUES (?, ?, ?)")->execute([$referrer_id, $order_id, $reward]);
                            }

                            // Check Referee's Monthly Total (New User)
                            $stmt->execute([$cust_id]); // Reuse statement
                            $referee_monthly = (float)$stmt->fetchColumn();

                            if (($referee_monthly + $reward) <= $limit) {
                                // Credit Referee (New User)
                                $pdo->prepare("UPDATE dg_users SET referral_balance = referral_balance + ? WHERE id = ?")->execute([$reward, $cust_id]);
                                // Log Reward
                                $pdo->prepare("INSERT INTO dg_referral_rewards (user_id, order_id, amount) VALUES (?, ?, ?)")->execute([$cust_id, $order_id, $reward]);
                            }
                        }
                    }
                }
                // --- End Referral Reward Logic ---
            }
            
            $pdo->commit();
            echo json_encode(['success' => true]);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}

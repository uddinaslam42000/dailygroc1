<?php
/**
 * Rider Earnings Calculation Helper for Daily Groc
 */

class EarningsHelper {
    private $pdo;
    private $configs = [];

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadConfigs();
    }

    private function loadConfigs() {
        $stmt = $this->pdo->query("SELECT config_key, config_value FROM dg_earnings_config");
        while ($row = $stmt->fetch()) {
            $this->configs[$row['config_key']] = $row['config_value'];
        }
    }

    public function calculateForOrder($order_id) {
        // Fetch order details
        $stmt = $this->pdo->prepare("SELECT * FROM dg_orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if (!$order || !$order['rider_id']) return false;

        $rider_id = $order['rider_id'];
        
        // 1. Base Pay
        $base_pay = $this->configs['base_pay'] ?? 20.00;

        // 2. Distance Pay (Simulated distance if not in DB, normally would come from GPS/Google Maps)
        // For demo, we use a random distance between 1-10 km if distance_km is 0
        $distance_km = $order['distance_km'] > 0 ? $order['distance_km'] : rand(2, 8);
        $per_km_rate = $this->configs['per_km_rate'] ?? 5.00;
        $distance_pay = $distance_km * $per_km_rate;

        // 3. Peak Hour Multiplier
        $hour = (int)date('H');
        $multiplier = 1.00;
        if (($hour >= 18 && $hour <= 21) || ($hour >= 8 && $hour <= 10)) { // 6-9 PM or 8-10 AM
            $multiplier = $this->configs['peak_hour_multiplier'] ?? 1.25;
        }

        // 4. Weather Bonus (Manual toggle)
        $weather_bonus = 0.00;
        if (($this->configs['is_raining'] ?? 0) == 1) {
            $weather_bonus = $this->configs['rain_bonus'] ?? 15.00;
        }

        // 5. Tips
        $tip_amount = $order['tip_amount'] ?? 0.00;

        // Total for this delivery
        $total_delivery_pay = ($base_pay * $multiplier) + $distance_pay + $weather_bonus + $tip_amount;

        // Minimum Guarantee Check
        $min_guarantee = $this->configs['minimum_guarantee'] ?? 40.00;
        if ($total_delivery_pay < $min_guarantee) {
            $total_delivery_pay = $min_guarantee;
        }

        // Insert into dg_rider_earnings
        $stmt = $this->pdo->prepare("INSERT INTO dg_rider_earnings 
            (rider_id, order_id, base_pay, distance_km, distance_pay, peak_hour_multiplier, weather_bonus, tip_amount, total_earned) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $rider_id, $order_id, $base_pay, $distance_km, $distance_pay, $multiplier, $weather_bonus, $tip_amount, $total_delivery_pay
        ]);

        // Update Rider Wallet
        $stmt = $this->pdo->prepare("UPDATE dg_riders SET wallet_balance = wallet_balance + ?, total_earnings_lifetime = total_earnings_lifetime + ? WHERE id = ?");
        $stmt->execute([$total_delivery_pay, $total_delivery_pay, $rider_id]);

        // 6. Check Daily Targets (Incentives)
        $this->checkIncentives($rider_id);

        return $total_delivery_pay;
    }

    private function checkIncentives($rider_id) {
        $today = date('Y-m-d');
        
        // Count orders completed today via dg_rider_earnings
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM dg_rider_earnings WHERE rider_id = ? AND DATE(calculated_at) = ?");
        $stmt->execute([$rider_id, $today]);
        $count = $stmt->fetchColumn();

        // Check for 10 deliveries incentive
        if ($count == 10) {
            $bonus = $this->configs['target_10_deliveries'] ?? 100.00;
            
            // Check if already awarded
            $check = $this->pdo->prepare("SELECT id FROM dg_rider_incentives WHERE rider_id = ? AND earned_date = ? AND amount = ?");
            $check->execute([$rider_id, $today, $bonus]);
            if (!$check->fetch()) {
                // Award incentive
                $stmt = $this->pdo->prepare("INSERT INTO dg_rider_incentives (rider_id, incentive_id, amount, earned_date) VALUES (?, ?, ?, ?)");
                $stmt->execute([$rider_id, 0, $bonus, $today]); // incentive_id 0 for default daily target

                // Update Wallet
                $stmt = $this->pdo->prepare("UPDATE dg_riders SET wallet_balance = wallet_balance + ?, total_earnings_lifetime = total_earnings_lifetime + ? WHERE id = ?");
                $stmt->execute([$bonus, $bonus, $rider_id]);
            }
        }
    }
}

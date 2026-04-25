<?php
require_once __DIR__ . '/includes/config.php';

$output = "### DG_ORDERS COLUMNS ###\n";
try { $stmt = $pdo->query("DESCRIBE dg_orders"); $output .= print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true); } catch(Exception $e) { $output .= "Error: ".$e->getMessage()."\n"; }

$output .= "\n### DG_VENDORS COLUMNS ###\n";
try { $stmt = $pdo->query("DESCRIBE dg_vendors"); $output .= print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true); } catch(Exception $e) { $output .= "Error: ".$e->getMessage()."\n"; }

$output .= "\n### DG_VENDOR_EARNINGS COLUMNS ###\n";
try { $stmt = $pdo->query("DESCRIBE dg_vendor_earnings"); $output .= print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true); } catch(Exception $e) { $output .= "Error: ".$e->getMessage()."\n"; }

$output .= "\n### DG_VENDOR_WITHDRAWALS COLUMNS ###\n";
try { $stmt = $pdo->query("DESCRIBE dg_vendor_withdrawals"); $output .= print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true); } catch(Exception $e) { $output .= "Error: ".$e->getMessage()."\n"; }

file_put_contents('db_dump.txt', $output);
echo "Dumped to db_dump.txt\n";

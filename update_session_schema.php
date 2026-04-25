<?php
require 'includes/config.php';
try { $pdo->exec("ALTER TABLE dg_users ADD COLUMN session_token VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
try { $pdo->exec("ALTER TABLE dg_riders ADD COLUMN session_token VARCHAR(255) DEFAULT NULL"); } catch(Exception $e){}
echo "Done.";

<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\logout.php

session_start();

// Unset only the user session keys to preserve mock DB arrays in Demo/Session mode
unset($_SESSION['user_id']);
unset($_SESSION['user_role']);
unset($_SESSION['user_name']);

header("Location: index.php");
exit;
?>

<?php

require_once "core/core.php";

// Handle Add to Cart requests before loading the homepage
if (isset($_GET['add_cart'])) {
    require_once "actions/add_to_cart_action.php";
    exit;
}

// Display the homepage
require_once "views/home.php";

?>
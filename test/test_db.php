<?php

require_once "auth.php";
require_authenticated_user();

require_once "db.php";

echo "Database connection successful!";
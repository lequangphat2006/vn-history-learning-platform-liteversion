<?php

require_once __DIR__ . '/backend/bootstrap.php';
require_login();
require 'site.php';
load_top();
echo "<div class='segment-page grid grid-cols-[280px_1fr] p-4 gap-4 flex-1'>";
load_sitebar();
load_content();
echo "</div>";
load_footer();

<?php
$cmd = 'py get_recommendations.py 1 11';
$output = shell_exec($cmd);
echo "<pre>$output</pre>";
?>

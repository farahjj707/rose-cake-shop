<?php
require __DIR__ . '/../rose_cakeshop_database_fixed_v2/cakeshop/config.php';
function check($condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
}
check(e('<test>') === '&lt;test&gt;', 'HTML escaping');
check(abs(item_final_price(['price'=>100,'discount_percent'=>25])-75)<0.001, 'discounted price');
foreach (['users','categories','items','cart_items','orders','order_items','contact_messages','password_resets'] as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    check($result->num_rows === 1, "Missing table: $table");
}
check((int)$conn->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetch_row()[0] === 0, 'No default administrator');
echo "PHP/database smoke tests passed\n";

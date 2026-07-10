<?php
function apply_service_usage($conn, $service_id, $user_id, $remarks, $date_performed = null) {
    $date_performed = $date_performed ?: date("Y-m-d H:i:s");

    $sql = "
        SELECT 
            sp.product_id,
            sp.quantity_used,
            p.product_name,
            p.quantity_in_stock
        FROM service_products sp
        INNER JOIN products p ON sp.product_id = p.product_id
        WHERE sp.service_id = ?
        FOR UPDATE
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if (!$result || $result->num_rows === 0) {
        $stmt->close();
        throw new Exception("No products assigned to this service yet.");
    }

    $products_to_deduct = [];
    $insufficient_products = [];

    while ($row = $result->fetch_assoc()) {
        $product_id = (int)$row['product_id'];
        $quantity_used = (int)$row['quantity_used'];
        $quantity_in_stock = (int)$row['quantity_in_stock'];
        $product_name = $row['product_name'];

        if ($quantity_used <= 0) {
            throw new Exception("Invalid quantity configured for: " . $product_name);
        }

        if ($quantity_in_stock < $quantity_used) {
            $insufficient_products[] = $product_name . " (Available: " . $quantity_in_stock . ", Needed: " . $quantity_used . ")";
        } else {
            $products_to_deduct[] = [
                'product_id' => $product_id,
                'quantity_used' => $quantity_used
            ];
        }
    }

    $stmt->close();

    if (!empty($insufficient_products)) {
        throw new Exception("Insufficient stock for: " . implode(", ", $insufficient_products));
    }

    $stmt = $conn->prepare("
        INSERT INTO service_logs (user_id, service_id, date_performed, remarks)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("iiss", $user_id, $service_id, $date_performed, $remarks);

    if (!$stmt->execute()) {
        throw new Exception("Failed to save service log.");
    }

    $service_log_id = $stmt->insert_id;
    $stmt->close();

    foreach ($products_to_deduct as $product) {
        $deduct_quantity = (int)$product['quantity_used'];
        $deduct_product_id = (int)$product['product_id'];

        $update = $conn->prepare("
            UPDATE products
            SET quantity_in_stock = quantity_in_stock - ?
            WHERE product_id = ?
            AND quantity_in_stock >= ?
        ");
        $update->bind_param("iii", $deduct_quantity, $deduct_product_id, $deduct_quantity);

        if (!$update->execute() || $update->affected_rows !== 1) {
            $update->close();
            throw new Exception("Failed to deduct inventory. Stock may have changed while processing.");
        }

        $update->close();

        $log_stmt = $conn->prepare("
            INSERT INTO inventory_logs (product_id, log_type, quantity, remarks)
            VALUES (?, 'OUT', ?, ?)
        ");

        $remarks_log = "Used for service ID: " . $service_id;
        $log_stmt->bind_param("iis", $deduct_product_id, $deduct_quantity, $remarks_log);

        if (!$log_stmt->execute()) {
            $log_stmt->close();
            throw new Exception("Failed to log inventory OUT transaction.");
        }

        $log_stmt->close();
    }

    return $service_log_id;
}
?>

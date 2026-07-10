<?php
include 'auth.php';
include 'role_check.php';
require_role(['Admin', 'Manager', 'Owner', 'Staff']);
include 'config.php';
include 'audit_helper.php';
include 'csrf.php';
include 'pending_service_log_helper.php';
include 'service_usage_helper.php';

$message = "";
$error = "";

ensure_pending_service_logs_table($conn);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    require_post_csrf();

    $service_id = (int)($_POST['service_id'] ?? 0);
    $remarks = trim($_POST['remarks'] ?? '');
    $user_id = (int)$_SESSION['user_id'];
    $date_performed = date("Y-m-d H:i:s");

    if ($service_id > 0) {
        if ($_SESSION['role'] === 'Staff') {
            $stmt = $conn->prepare("
                INSERT INTO pending_service_logs (user_id, service_id, remarks)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("iis", $user_id, $service_id, $remarks);

            if ($stmt->execute()) {
                log_audit(
                    $conn,
                    'Requested Service Usage',
                    'Service Approvals',
                    'Submitted service usage request for service ID: ' . $service_id
                );

                $message = "Service usage submitted for admin approval. Inventory will update after approval.";
            } else {
                $error = "Failed to submit service usage request.";
            }

            $stmt->close();
        } else {
            $conn->begin_transaction();

            try {
                apply_service_usage($conn, $service_id, $user_id, $remarks, $date_performed);

                log_audit(
                    $conn,
                    'Logged Service Usage',
                    'Service Logs',
                    'Logged service usage and updated inventory for service ID: ' . $service_id
                );

                $conn->commit();
                $message = "Service logged successfully and inventory updated!";
            } catch (Exception $e) {
                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    } else {
        $error = "Please select a service.";
    }
}

// Fetch active services
$services = $conn->query("
    SELECT service_id, service_name, description, estimated_duration
    FROM services
    WHERE status = 'Active'
    ORDER BY service_name ASC
");

// Build service details array
$service_details = [];

$service_details_sql = "
    SELECT 
        s.service_id,
        s.service_name,
        s.description,
        s.estimated_duration,
        p.product_name,
        p.unit,
        sp.quantity_used
    FROM services s
    LEFT JOIN service_products sp ON s.service_id = sp.service_id
    LEFT JOIN products p ON sp.product_id = p.product_id
    WHERE s.status = 'Active'
    ORDER BY s.service_name ASC, p.product_name ASC
";

$details_result = $conn->query($service_details_sql);

while ($row = $details_result->fetch_assoc()) {
    $service_id = (int)$row['service_id'];

    if (!isset($service_details[$service_id])) {
        $service_details[$service_id] = [
            'service_name' => $row['service_name'],
            'description' => $row['description'],
            'estimated_duration' => $row['estimated_duration'],
            'products' => []
        ];
    }

    if (!empty($row['product_name'])) {
        $service_details[$service_id]['products'][] = [
            'product_name' => $row['product_name'],
            'unit' => $row['unit'],
            'quantity_used' => $row['quantity_used']
        ];
    }
}

$my_pending_requests = null;
if (($_SESSION['role'] ?? '') === 'Staff') {
    $current_user_id = (int)$_SESSION['user_id'];
    $pending_stmt = $conn->prepare("
        SELECT 
            psl.status,
            psl.requested_at,
            s.service_name
        FROM pending_service_logs psl
        INNER JOIN services s ON psl.service_id = s.service_id
        WHERE psl.user_id = ?
        ORDER BY psl.requested_at DESC
        LIMIT 5
    ");
    $pending_stmt->bind_param("i", $current_user_id);
    $pending_stmt->execute();
    $my_pending_requests = $pending_stmt->get_result();
}

include 'header.php';
?>

<div class="main-wrapper">
    <?php include 'sidebar.php'; ?>

    <div class="content">
    <h1 class="page-title">Log Service Usage</h1>
        <?php include 'breadcrumb.php'; ?>

    <div class="page-card">
        <a class="action-btn" href="usage_logs.php"><i class="fa-solid fa-file-lines"></i> View Usage Logs</a>
        <a class="action-btn" href="inventory.php"><i class="fa-solid fa-boxes-stacked"></i> View Inventory</a>
        <a class="action-btn" href="services.php"><i class="fa-solid fa-spray-can-sparkles"></i> View Services</a>
        <a class="action-btn" href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    </div>

    <div class="page-card">
        <form method="POST">
            <?php echo csrf_field(); ?>

            <label>Select Service</label>
            <select name="service_id" id="service_id" required onchange="showServiceDetails()">
                <option value="">Select Service</option>
                <?php while ($row = $services->fetch_assoc()): ?>
                    <option value="<?php echo $row['service_id']; ?>">
                        <?php echo htmlspecialchars($row['service_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <div id="service-details-box" style="margin-top:20px; padding:15px; border:1px solid #e5e7eb; border-radius:10px; background:rgba(15, 23, 42, 0); display:none;">
                <h3 style="margin-top:0;">Service Details</h3>
                <p><strong>Description:</strong> <span id="detail-description">—</span></p>
                <p><strong>Estimated Duration:</strong> <span id="detail-duration">—</span></p>

                <h4>Included Products</h4>
                <div id="detail-products">—</div>
            </div>

            <label>Remarks</label>
            <textarea name="remarks" placeholder="Optional notes..." style="width:100%; padding:10px; margin-top:6px; margin-bottom:15px; min-height:90px; resize:vertical;"></textarea>

            <button type="submit" class="action-btn" style="border:none; cursor:pointer;">Save Usage Log</button>
        </form>

<?php if (!empty($message)): ?>
    <div class="alert alert-success">
        <p style="margin-top:15px; font-weight:bold; color:green;">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <p style="margin-top:15px; font-weight:bold; color:red;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>
    </div>

    <?php if ($my_pending_requests && $my_pending_requests->num_rows > 0): ?>
        <div class="page-card">
            <h3>My Recent Service Requests</h3>

            <table>
                <tr>
                    <th>Service</th>
                    <th>Status</th>
                    <th>Submitted At</th>
                </tr>

                <?php while ($row = $my_pending_requests->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['status']); ?></td>
                        <td><?php echo htmlspecialchars($row['requested_at']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    <?php endif; ?>
<?php include 'footer.php'; ?>

<script>
const serviceDetails = <?php echo json_encode($service_details, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

function showServiceDetails() {
    const serviceId = document.getElementById('service_id').value;
    const box = document.getElementById('service-details-box');
    const description = document.getElementById('detail-description');
    const duration = document.getElementById('detail-duration');
    const products = document.getElementById('detail-products');

    if (!serviceId || !serviceDetails[serviceId]) {
        box.style.display = 'none';
        description.textContent = '—';
        duration.textContent = '—';
        products.innerHTML = '—';
        return;
    }

    const details = serviceDetails[serviceId];

    description.textContent = details.description ? details.description : 'No description provided.';
    duration.textContent = details.estimated_duration ? details.estimated_duration : 'Not specified.';

    if (details.products.length > 0) {
        let html = '<ul style="margin:0; padding-left:20px;">';
        details.products.forEach(product => {
            html += `<li>${product.product_name} - ${product.quantity_used} (${product.unit})</li>`;
        });
        html += '</ul>';
        products.innerHTML = html;
    } else {
        products.innerHTML = 'No products assigned yet.';
    }

    box.style.display = 'block';
}
</script>


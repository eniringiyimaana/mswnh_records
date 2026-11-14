<?php
// audit/filter.php
// AJAX endpoint for filtering audit logs
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Auditor']);

// Get filter parameters
$search = $_GET['search'] ?? '';
$action = $_GET['action'] ?? '';
$user = $_GET['user'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (al.action LIKE ? OR al.description LIKE ? OR u.full_name LIKE ?)";
    $search_term = '%' . $search . '%';
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($action)) {
    $where .= " AND al.action = ?";
    $params[] = $action;
}

if (!empty($user)) {
    $where .= " AND al.user_id = ?";
    $params[] = $user;
}

if (!empty($date_from)) {
    $where .= " AND DATE(al.timestamp) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where .= " AND DATE(al.timestamp) <= ?";
    $params[] = $date_to;
}

$stmt = $pdo->prepare("
    SELECT al.id, al.action, al.description, al.timestamp,
           u.full_name as user_name, u.username
    FROM audit_logs al
    JOIN users u ON al.user_id = u.id
    $where
    ORDER BY al.timestamp DESC
    LIMIT 100
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Return JSON for AJAX
header('Content-Type: application/json');

if (empty($logs)) {
    echo json_encode(['success' => false, 'message' => 'No logs found']);
} else {
    $html = '';
    foreach ($logs as $log) {
        $html .= '
            <tr>
                <td>#' . $log['id'] . '</td>
                <td>
                    <strong>' . sanitize($log['user_name']) . '</strong>
                    <br>
                    <small class="text-muted">' . sanitize($log['username']) . '</small>
                </td>
                <td>
                    <span class="badge bg-secondary">' . sanitize($log['action']) . '</span>
                </td>
                <td>' . sanitize($log['description'] ?? 'N/A') . '</td>
                <td>' . formatDate($log['timestamp']) . '</td>
                <td>
                    <a href="view.php?id=' . $log['id'] . '" class="btn btn-sm btn-info">
                        <i class="bi bi-eye"></i>
                    </a>
                </td>
            </tr>
        ';
    }
    echo json_encode(['success' => true, 'html' => $html, 'count' => count($logs)]);
}
?>
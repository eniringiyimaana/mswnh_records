<?php
// barcode/print.php
// Print barcode labels for files
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;
$quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;
$file_number = '';

if ($file_id) {
    // Get file details
    $stmt = $pdo->prepare("
        SELECT pf.file_number, pf.barcode,
               p.first_name, p.last_name, p.hospital_number
        FROM patient_files pf
        JOIN patients p ON pf.patient_id = p.id
        WHERE pf.id = ?
    ");
    $stmt->execute([$file_id]);
    $file = $stmt->fetch();
    
    if ($file) {
        $file_number = $file['file_number'];
        $patient_name = $file['first_name'] . ' ' . $file['last_name'];
        $hospital_number = $file['hospital_number'];
        $barcode_data = $file['barcode'] ?? $file_number;
    }
}

// If no file_id, use provided data
if (empty($file_number) && isset($_GET['data'])) {
    $file_number = $_GET['data'];
    $patient_name = $_GET['patient'] ?? '';
    $hospital_number = $_GET['hospital'] ?? '';
    $barcode_data = $file_number;
}

// Validate
if (empty($file_number)) {
    die('No file data provided');
}

// Generate barcode URL
$barcode_url = "generate.php?data=" . urlencode($barcode_data) . "&width=300&height=80";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Barcode Labels - MSWNH</title>
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f0f2f5;
        }
        
        .label-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .label {
            background: white;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            page-break-inside: avoid;
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .label .barcode {
            flex: 1;
            text-align: center;
        }
        
        .label .barcode img {
            max-width: 100%;
            height: auto;
        }
        
        .label .info {
            flex: 0 0 200px;
            padding-left: 15px;
            border-left: 2px solid #eee;
        }
        
        .label .info h4 {
            margin: 0 0 5px 0;
            font-size: 14px;
            color: #2c3e50;
        }
        
        .label .info p {
            margin: 2px 0;
            font-size: 12px;
            color: #666;
        }
        
        .label .info .hospital {
            font-weight: bold;
            color: #3498db;
        }
        
        .controls {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .controls .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-success:hover {
            background: #219a52;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .controls {
                display: none !important;
            }
            .label {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
                break-inside: avoid;
                margin-bottom: 15px;
            }
            .label .barcode img {
                max-width: 100%;
            }
        }
        
        @media (max-width: 600px) {
            .label {
                flex-direction: column;
                text-align: center;
            }
            .label .info {
                flex: 1;
                border-left: none;
                border-top: 2px solid #eee;
                padding-left: 0;
                padding-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="label-container">
        <!-- Controls -->
        <div class="controls">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="me-2"><strong>Quantity:</strong></span>
                <button class="btn btn-secondary" onclick="changeQuantity(-1)">-</button>
                <span id="qtyDisplay" class="mx-2" style="min-width: 30px; text-align: center;"><?= $quantity ?></span>
                <button class="btn btn-secondary" onclick="changeQuantity(1)">+</button>
                <button class="btn btn-primary ms-3" onclick="window.print()">
                    <i class="bi bi-printer"></i> Print Labels
                </button>
                <button class="btn btn-success ms-2" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
                <a href="../records/view_file.php?id=<?= $file_id ?>" class="btn btn-secondary ms-2">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
                <span class="ms-auto text-muted">
                    <small>File: <?= htmlspecialchars($file_number) ?></small>
                </span>
            </div>
        </div>
        
        <!-- Labels -->
        <div id="labelsContainer">
            <?php for ($i = 0; $i < $quantity; $i++): ?>
                <div class="label">
                    <div class="barcode">
                        <img src="<?= $barcode_url ?>" alt="Barcode">
                        <br>
                        <small><strong><?= htmlspecialchars($file_number) ?></strong></small>
                    </div>
                    <div class="info">
                        <h4>MSWNH</h4>
                        <p><strong><?= htmlspecialchars($patient_name ?? 'Patient') ?></strong></p>
                        <p class="hospital"><?= htmlspecialchars($hospital_number ?? '') ?></p>
                        <p><small>File: <?= htmlspecialchars($file_number) ?></small></p>
                        <p><small>Printed: <?= date('Y-m-d H:i') ?></small></p>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    
    <script>
        let currentQty = <?= $quantity ?>;
        
        function changeQuantity(delta) {
            currentQty = Math.max(1, Math.min(20, currentQty + delta));
            document.getElementById('qtyDisplay').textContent = currentQty;
            
            // Reload with new quantity
            const url = new URL(window.location.href);
            url.searchParams.set('quantity', currentQty);
            window.location.href = url.toString();
        }
        
        // Auto-print if requested
        <?php if (isset($_GET['auto_print']) && $_GET['auto_print'] == 1): ?>
            setTimeout(function() {
                window.print();
            }, 1000);
        <?php endif; ?>
    </script>
</body>
</html>
<?php
// records/print_label.php
// Print file label with barcode - UPDATED with HTML Barcode
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;
$quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

if (!$file_id) {
    die('File ID required');
}

// Get file details
$stmt = $pdo->prepare("
    SELECT pf.*, p.first_name, p.last_name, p.hospital_number
    FROM patient_files pf
    JOIN patients p ON pf.patient_id = p.id
    WHERE pf.id = ?
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    die('File not found');
}

// Generate barcode HTML using displayBarcode function
$barcode_html = '';
if ($file['file_number']) {
    $barcode_html = displayBarcode($file['file_number'], 280, 60);
}

// Also generate QR code
$qr_data = "Patient: {$file['first_name']} {$file['last_name']}\n";
$qr_data .= "Hospital: {$file['hospital_number']}\n";
$qr_data .= "File: {$file['file_number']}";
$qr_html = displayQRCode($qr_data, 120);

$page_title = 'Print Label';
?>
<!DOCTYPE html>
<html>
<head>
    <title>File Label - <?= $file['file_number'] ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .label-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .label {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 20px;
            page-break-inside: avoid;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .label .barcode {
            flex: 1;
            text-align: center;
        }
        .label .barcode iframe {
            border: none;
            background: white;
            max-width: 100%;
        }
        .label .barcode .file-number {
            font-size: 0.8rem;
            color: #7f8c8d;
            margin-top: 2px;
        }
        .label .info {
            flex: 0 0 200px;
            padding-left: 15px;
            border-left: 2px solid #eee;
        }
        .label .info .hospital-name {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.9rem;
        }
        .label .info .patient-name {
            font-weight: 600;
            font-size: 0.85rem;
            color: #34495e;
        }
        .label .info .hospital-number {
            font-size: 0.75rem;
            color: #7f8c8d;
        }
        .label .info .status {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 3px;
        }
        .label .info .qr-code {
            margin-top: 5px;
        }
        .label .info .qr-code iframe {
            border: none;
            background: white;
        }
        .status-available { background: #d4edda; color: #155724; }
        .status-requested { background: #fff3cd; color: #856404; }
        .status-in-transit { background: #d1ecf1; color: #0c5460; }
        .status-checked-out { background: #cce5ff; color: #004085; }
        .status-missing { background: #f8d7da; color: #721c24; }
        .status-archived { background: #e2e3e5; color: #383d41; }
        .status-destroyed { background: #d6d8d9; color: #1b1e21; }
        .controls {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .controls .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-print { background: #3498db; color: white; }
        .btn-print:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .qty-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .qty-control button {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            font-size: 1rem;
            font-weight: bold;
        }
        .qty-control button:hover {
            background: #f0f0f0;
        }
        .qty-control .qty-display {
            min-width: 30px;
            text-align: center;
            font-weight: 600;
        }
        @media print {
            body { background: white; padding: 10px; }
            .controls { display: none !important; }
            .label {
                box-shadow: none;
                border: 1px solid #ddd;
                margin-bottom: 10px;
            }
            .label .barcode iframe {
                max-height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="label-container">
        <!-- Controls -->
        <div class="controls">
            <div class="qty-control">
                <button onclick="changeQty(-1)">-</button>
                <span class="qty-display" id="qtyDisplay"><?= $quantity ?></span>
                <button onclick="changeQty(1)">+</button>
            </div>
            <button class="btn btn-print" onclick="window.print()">
                <i class="bi bi-printer"></i> Print Labels
            </button>
            <a href="view_file.php?id=<?= $file_id ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
            <span class="text-muted" style="font-size: 0.8rem;">
                <?= sanitize($file['file_number']) ?> - <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?>
            </span>
        </div>
        
        <!-- Labels -->
        <div id="labelsContainer">
            <?php for ($i = 0; $i < $quantity; $i++): ?>
                <div class="label">
                    <div class="barcode">
                        <?= $barcode_html ?>
                        <div class="file-number"><?= $file['file_number'] ?></div>
                    </div>
                    <div class="info">
                        <div class="hospital-name">🏥 MSWNH</div>
                        <div class="patient-name"><?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></div>
                        <div class="hospital-number"><?= sanitize($file['hospital_number']) ?></div>
                        <span class="status status-<?= strtolower($file['status']) ?>">
                            <?= $file['status'] ?>
                        </span>
                        <?php if ($i == 0): ?>
                            <div class="qr-code">
                                <?= $qr_html ?>
                            </div>
                        <?php endif; ?>
                        <div style="font-size: 0.65rem; color: #95a5a6; margin-top: 3px;">
                            Printed: <?= date('Y-m-d H:i') ?>
                        </div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    
    <script>
        let currentQty = <?= $quantity ?>;
        
        function changeQty(delta) {
            currentQty = Math.max(1, Math.min(20, currentQty + delta));
            document.getElementById('qtyDisplay').textContent = currentQty;
            
            // Reload with new quantity
            const url = new URL(window.location.href);
            url.searchParams.set('quantity', currentQty);
            window.location.href = url.toString();
        }
    </script>
</body>
</html>
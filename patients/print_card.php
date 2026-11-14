<?php
// patients/print_card.php
// Print patient identification card - UPDATED with HTML Barcode
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer', 'Receptionist']);

$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$patient_id) {
    die('Patient ID required');
}

// Get patient details with file info
$stmt = $pdo->prepare("
    SELECT p.*, 
           pf.id as file_id,
           pf.file_number, 
           pf.barcode
    FROM patients p
    LEFT JOIN patient_files pf ON p.id = pf.patient_id
    WHERE p.id = ?
");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

if (!$patient) {
    die('Patient not found');
}

// Generate barcode HTML using displayBarcode function
$barcode_html = '';
if ($patient['file_number']) {
    $barcode_html = displayBarcode($patient['file_number'], 280, 60);
}

// Also generate QR code
$qr_html = '';
if ($patient['file_number']) {
    $qr_data = "Patient: {$patient['first_name']} {$patient['last_name']}\n";
    $qr_data .= "Hospital: {$patient['hospital_number']}\n";
    $qr_data .= "File: {$patient['file_number']}";
    $qr_html = displayQRCode($qr_data, 100);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Patient Card - MSWNH</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .card-container {
            width: 350px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            overflow: hidden;
            transition: transform 0.3s;
        }
        .card-container:hover {
            transform: translateY(-5px);
        }
        .card-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .card-header h2 {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 0;
        }
        .card-header small {
            font-size: 0.8rem;
            opacity: 0.9;
        }
        .card-body {
            padding: 20px;
        }
        .patient-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #e9ecef;
            margin: -40px auto 15px;
            border: 4px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: #6c757d;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .patient-name {
            text-align: center;
            font-size: 1.1rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .patient-hospital {
            text-align: center;
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-bottom: 15px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
        }
        .info-item {
            background: #f8f9fa;
            padding: 8px 12px;
            border-radius: 8px;
        }
        .info-item .label {
            font-size: 0.65rem;
            text-transform: uppercase;
            color: #95a5a6;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .info-item .value {
            font-size: 0.85rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .barcode-section {
            text-align: center;
            padding: 10px;
            border-top: 1px solid #e9ecef;
            margin-top: 10px;
        }
        .barcode-section iframe {
            border: none;
            background: white;
            max-width: 100%;
        }
        .barcode-section .file-number {
            font-size: 0.7rem;
            color: #95a5a6;
            margin-top: 2px;
        }
        .qr-section {
            text-align: center;
            margin-top: 5px;
        }
        .qr-section iframe {
            border: none;
            background: white;
        }
        .card-footer {
            background: #f8f9fa;
            padding: 10px 20px;
            text-align: center;
            font-size: 0.65rem;
            color: #95a5a6;
            border-top: 1px solid #e9ecef;
        }
        .allergies-warning {
            background: #fff3cd;
            color: #856404;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            margin: 10px 0;
            border-left: 3px solid #f39c12;
        }
        .print-btn {
            display: block;
            width: 200px;
            margin: 20px auto;
            padding: 12px;
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
        }
        @media print {
            body { background: white; padding: 0; }
            .print-btn { display: none; }
            .card-container {
                box-shadow: none;
                border: 1px solid #ddd;
                border-radius: 0;
            }
            .card-container:hover {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <div>
        <div class="card-container" id="patientCard">
            <div class="card-header">
                <h2>🏥 MSWNH</h2>
                <small>Patient Identification Card</small>
            </div>
            
            <div class="card-body">
                <div class="patient-photo">
                    <?php if ($patient['gender'] == 'Male'): ?>
                        👨
                    <?php elseif ($patient['gender'] == 'Female'): ?>
                        👩
                    <?php else: ?>
                        👤
                    <?php endif; ?>
                </div>
                
                <div class="patient-name">
                    <?= sanitize($patient['first_name'] . ' ' . $patient['last_name']) ?>
                </div>
                <div class="patient-hospital">
                    <?= sanitize($patient['hospital_number']) ?>
                </div>
                
                <?php if ($patient['allergies']): ?>
                    <div class="allergies-warning">
                        <strong>⚠️ Allergies:</strong> <?= sanitize($patient['allergies']) ?>
                    </div>
                <?php endif; ?>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">Gender</div>
                        <div class="value"><?= $patient['gender'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Date of Birth</div>
                        <div class="value"><?= formatDate($patient['date_of_birth']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Blood Group</div>
                        <div class="value"><?= $patient['blood_group'] ?? 'Unknown' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Phone</div>
                        <div class="value"><?= sanitize($patient['phone'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item" style="grid-column: span 2;">
                        <div class="label">Address</div>
                        <div class="value"><?= sanitize($patient['address'] ?? 'N/A') ?></div>
                    </div>
                    <?php if ($patient['next_of_kin']): ?>
                        <div class="info-item" style="grid-column: span 2;">
                            <div class="label">Next of Kin</div>
                            <div class="value">
                                <?= sanitize($patient['next_of_kin']) ?>
                                <?php if ($patient['next_of_kin_phone']): ?>
                                    (<?= sanitize($patient['next_of_kin_phone']) ?>)
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($barcode_html): ?>
                    <div class="barcode-section">
                        <?= $barcode_html ?>
                        <div class="file-number">File: <?= $patient['file_number'] ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if ($qr_html): ?>
                    <div class="qr-section">
                        <?= $qr_html ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card-footer">
                Valid ID • <?= date('Y-m-d') ?>
                <?php if ($patient['file_number']): ?>
                    • File: <?= $patient['file_number'] ?>
                <?php endif; ?>
            </div>
        </div>
        
        <button class="print-btn" onclick="window.print()">
            <i class="bi bi-printer"></i> Print Card
        </button>
    </div>
    
    <script>
        // Auto-print if requested
        <?php if (isset($_GET['auto_print'])): ?>
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            };
        <?php endif; ?>
    </script>
</body>
</html>
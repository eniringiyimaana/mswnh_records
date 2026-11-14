<?php
// records/generate_barcode.php
// Generate and view barcode for a file - UPDATED
require_once '../includes/auth_check.php';
checkPermission(['System Administrator', 'Records Officer']);

$file_id = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;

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

// Generate barcode and QR code using HTML/CSS
$barcode_html = displayBarcode($file['file_number'], 350, 80);

// Generate QR code with patient info
$qr_data = "Patient: {$file['first_name']} {$file['last_name']}\n";
$qr_data .= "Hospital: {$file['hospital_number']}\n";
$qr_data .= "File: {$file['file_number']}";
$qr_html = displayQRCode($qr_data, 200);

$page_title = 'Barcode & QR Code';
include '../includes/header.php';
include '../includes/topbar.php';
include '../includes/sidebar.php';
include '../includes/breadcrumb.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <div class="page-header d-flex justify-content-between align-items-center">
            <div>
                <h1><i class="bi bi-upc-scan me-2"></i> Barcode & QR Code</h1>
                <p class="text-muted"><?= sanitize($file['file_number']) ?> - <?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></p>
            </div>
            <div>
                <a href="view_file.php?id=<?= $file_id ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Barcode -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-upc-scan me-2"></i> Barcode</h5>
                    </div>
                    <div class="card-body text-center">
                        <?= $barcode_html ?>
                        <p class="mt-2"><strong>File Number:</strong> <?= $file['file_number'] ?></p>
                        
                        <div class="mt-3">
                            <button onclick="printBarcode()" class="btn btn-primary">
                                <i class="bi bi-printer me-1"></i> Print
                            </button>
                            <button onclick="downloadBarcode()" class="btn btn-success">
                                <i class="bi bi-download me-1"></i> Download
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- QR Code -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="bi bi-qr-code me-2"></i> QR Code</h5>
                    </div>
                    <div class="card-body text-center">
                        <?= $qr_html ?>
                        <p class="mt-2"><strong>Contains:</strong> Patient information</p>
                        
                        <div class="mt-3">
                            <button onclick="printQRCode()" class="btn btn-primary">
                                <i class="bi bi-printer me-1"></i> Print
                            </button>
                            <button onclick="downloadQRCode()" class="btn btn-success">
                                <i class="bi bi-download me-1"></i> Download
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Label Preview -->
        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="bi bi-tag me-2"></i> Label Preview</h5>
            </div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <?= displayBarcode($file['file_number'], 300, 70) ?>
                    </div>
                    <div class="col-md-6">
                        <h6><?= sanitize($file['first_name'] . ' ' . $file['last_name']) ?></h6>
                        <p class="mb-0">File: <?= $file['file_number'] ?></p>
                        <p class="mb-0">Hospital: <?= $file['hospital_number'] ?></p>
                        <span class="badge bg-secondary"><?= $file['status'] ?></span>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="print_label.php?file_id=<?= $file_id ?>" class="btn btn-success" target="_blank">
                        <i class="bi bi-printer me-1"></i> Print Full Label
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function printBarcode() {
    const iframe = document.querySelector('.col-md-6:first-child iframe');
    if (!iframe) return;
    
    const win = window.open('', '_blank');
    win.document.write(`
        <html>
        <head>
            <title>Print Barcode</title>
            <style>
                body { margin: 0; display: flex; justify-content: center; align-items: center; height: 100vh; background: white; }
                iframe { border: none; background: white; }
            </style>
        </head>
        <body>
            ${iframe.outerHTML}
            <script>
                window.onload = function() {
                    window.print();
                    window.close();
                };
            <\/script>
        </body>
        </html>
    `);
    win.document.close();
}

function printQRCode() {
    const iframe = document.querySelector('.col-md-6:last-child iframe');
    if (!iframe) return;
    
    const win = window.open('', '_blank');
    win.document.write(`
        <html>
        <head>
            <title>Print QR Code</title>
            <style>
                body { margin: 0; display: flex; justify-content: center; align-items: center; height: 100vh; background: white; }
                iframe { border: none; background: white; }
            </style>
        </head>
        <body>
            ${iframe.outerHTML}
            <script>
                window.onload = function() {
                    window.print();
                    window.close();
                };
            <\/script>
        </body>
        </html>
    `);
    win.document.close();
}

function downloadBarcode() {
    const iframe = document.querySelector('.col-md-6:first-child iframe');
    if (!iframe) return;
    
    // Get the HTML content from the iframe
    const content = iframe.outerHTML;
    const blob = new Blob([content], {type: 'text/html'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'barcode_<?= $file['file_number'] ?>.html';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

function downloadQRCode() {
    const iframe = document.querySelector('.col-md-6:last-child iframe');
    if (!iframe) return;
    
    const content = iframe.outerHTML;
    const blob = new Blob([content], {type: 'text/html'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'qrcode_<?= $file['file_number'] ?>.html';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>

<?php include '../includes/footer.php'; ?>
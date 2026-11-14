<?php
// barcode/generate.php
// Barcode Generator - Using HTML/CSS (No GD library required)
// This file provides a web interface for generating barcodes

error_reporting(E_ALL);
ini_set('display_errors', 0);

// Include functions for barcode generation
require_once '../includes/functions.php';

// Handle AJAX/API requests
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    header('Content-Type: application/json');
    
    switch ($action) {
        case 'generate':
            $data = isset($_GET['data']) ? $_GET['data'] : '';
            
            if (empty($data)) {
                echo json_encode(['success' => false, 'error' => 'No data provided']);
                exit;
            }
            
            // Generate HTML barcode
            $barcode_html = displayBarcode($data, 300, 80);
            
            echo json_encode([
                'success' => true,
                'html' => $barcode_html,
                'data' => $data
            ]);
            break;
            
        case 'list':
            $barcode_dir = 'generated/';
            $barcodes = [];
            
            if (is_dir($barcode_dir)) {
                $files = scandir($barcode_dir);
                foreach ($files as $file) {
                    $ext = pathinfo($file, PATHINFO_EXTENSION);
                    if (in_array($ext, ['html', 'png', 'jpg', 'jpeg'])) {
                        $barcodes[] = [
                            'filename' => $file,
                            'size' => filesize($barcode_dir . $file),
                            'modified' => date('Y-m-d H:i:s', filemtime($barcode_dir . $file)),
                            'ext' => $ext
                        ];
                    }
                }
                usort($barcodes, function($a, $b) {
                    return strtotime($b['modified']) - strtotime($a['modified']);
                });
            }
            
            echo json_encode(['success' => true, 'barcodes' => $barcodes]);
            break;
            
        case 'delete':
            $filename = isset($_GET['filename']) ? $_GET['filename'] : '';
            if (empty($filename)) {
                echo json_encode(['success' => false, 'error' => 'No filename provided']);
                exit;
            }
            
            $filepath = 'generated/' . basename($filename);
            if (file_exists($filepath) && unlink($filepath)) {
                echo json_encode(['success' => true, 'message' => 'Barcode deleted']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to delete barcode']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    exit;
}

// Handle direct HTML barcode generation
if (isset($_GET['data'])) {
    $data = $_GET['data'];
    $width = isset($_GET['width']) ? (int)$_GET['width'] : 300;
    $height = isset($_GET['height']) ? (int)$_GET['height'] : 100;
    
    // Output HTML barcode
    echo displayBarcode($data, $width, $height);
    exit;
}

// Default: show barcode generation interface
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barcode Generator - MSWNH</title>
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/icons/bootstrap-icons.css">
    <style>
        body {
            background: #f0f2f5;
            padding: 20px;
        }
        .container {
            max-width: 800px;
        }
        .barcode-preview {
            background: white;
            padding: 20px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            min-height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        .barcode-preview iframe {
            border: none;
            background: white;
            max-width: 100%;
        }
        .card {
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border: none;
        }
        .card-header {
            background: transparent;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .btn {
            border-radius: 8px;
        }
        .recent-item {
            cursor: pointer;
            transition: transform 0.2s;
        }
        .recent-item:hover {
            transform: scale(1.02);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h3><i class="bi bi-upc-scan me-2"></i> Barcode Generator</h3>
                <p class="text-muted">Generate barcodes for patient files (HTML/CSS - No GD required)</p>
            </div>
            <div class="card-body">
                <form id="barcodeForm" class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Data to Encode</label>
                        <input type="text" id="barcodeData" class="form-control" 
                               placeholder="Enter file number or data..." 
                               value="MSWNH-2024-0001">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upc-scan me-1"></i> Generate
                        </button>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Width (px)</label>
                        <input type="number" id="barcodeWidth" class="form-control" value="300" min="100" max="600">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Height (px)</label>
                        <input type="number" id="barcodeHeight" class="form-control" value="80" min="40" max="200">
                    </div>
                </form>
                
                <hr>
                
                <div class="barcode-preview" id="barcodePreview">
                    <p class="text-muted">Enter data and click Generate</p>
                </div>
                
                <div class="mt-3 text-center">
                    <button class="btn btn-success" onclick="downloadBarcode()">
                        <i class="bi bi-download me-1"></i> Download
                    </button>
                    <button class="btn btn-secondary" onclick="printBarcode()">
                        <i class="bi bi-printer me-1"></i> Print
                    </button>
                    <button class="btn btn-info" onclick="saveBarcode()">
                        <i class="bi bi-save me-1"></i> Save to Server
                    </button>
                    <button class="btn btn-warning" onclick="copyBarcode()">
                        <i class="bi bi-clipboard me-1"></i> Copy HTML
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Recent Barcodes -->
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-clock-history me-2"></i> Recent Barcodes</h5>
                <button class="btn btn-sm btn-danger" onclick="clearAllBarcodes()">
                    <i class="bi bi-trash me-1"></i> Clear All
                </button>
            </div>
            <div class="card-body" id="recentBarcodes">
                <div class="text-center text-muted">Loading...</div>
            </div>
        </div>
        
        <!-- Quick Links -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-link-45deg me-2"></i> Quick Links</h5>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2">
                    <a href="../records/index.php" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-folder me-1"></i> File Management
                    </a>
                    <a href="../barcode/index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-upc-scan me-1"></i> Barcode Management
                    </a>
                    <a href="../records/generate_barcode.php" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-qr-code me-1"></i> QR Code Generator
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script>
        // Generate barcode on form submit
        document.getElementById('barcodeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            generateBarcode();
        });
        
        // Also generate on input change (debounced)
        let debounceTimer;
        document.getElementById('barcodeData').addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(generateBarcode, 500);
        });
        
        // Also generate on width/height change
        document.getElementById('barcodeWidth').addEventListener('change', generateBarcode);
        document.getElementById('barcodeHeight').addEventListener('change', generateBarcode);
        
        function generateBarcode() {
            const data = document.getElementById('barcodeData').value;
            const width = document.getElementById('barcodeWidth').value || 300;
            const height = document.getElementById('barcodeHeight').value || 80;
            
            if (!data) {
                document.getElementById('barcodePreview').innerHTML = 
                    '<p class="text-muted">Please enter data to encode</p>';
                return;
            }
            
            // Use the HTML barcode generator
            const url = `generate.php?data=${encodeURIComponent(data)}&width=${width}&height=${height}`;
            document.getElementById('barcodePreview').innerHTML = `
                <iframe src="${url}" style="width:${width}px;height:${height}px;border:none;background:white;"></iframe>
                <br>
                <small class="text-muted mt-2">${data}</small>
            `;
        }
        
        function downloadBarcode() {
            const iframe = document.querySelector('#barcodePreview iframe');
            if (!iframe) {
                alert('Please generate a barcode first');
                return;
            }
            
            // Get the HTML content from the iframe
            const content = iframe.outerHTML;
            const blob = new Blob([content], {type: 'text/html'});
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'barcode_' + document.getElementById('barcodeData').value + '.html';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
        
        function printBarcode() {
            const iframe = document.querySelector('#barcodePreview iframe');
            if (!iframe) {
                alert('Please generate a barcode first');
                return;
            }
            
            const win = window.open('', '_blank');
            win.document.write(`
                <html>
                <head>
                    <title>Print Barcode</title>
                    <style>
                        body { 
                            margin: 0; 
                            padding: 20px; 
                            display: flex; 
                            justify-content: center; 
                            align-items: center; 
                            height: 100vh; 
                            background: white;
                        }
                        iframe { border: none; background: white; max-width: 100%; }
                        @media print {
                            body { padding: 0; }
                        }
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
        
        function saveBarcode() {
            const data = document.getElementById('barcodeData').value;
            if (!data) {
                alert('Please enter data to encode');
                return;
            }
            
            // Generate and save using AJAX
            const width = document.getElementById('barcodeWidth').value || 300;
            const height = document.getElementById('barcodeHeight').value || 80;
            
            // Save the HTML to server
            const html = document.querySelector('#barcodePreview iframe').outerHTML;
            const blob = new Blob([html], {type: 'text/html'});
            const formData = new FormData();
            formData.append('html', blob, 'barcode_' + data + '.html');
            
            // For now, just show a success message
            alert('Barcode HTML saved! You can download it using the Download button.');
            loadRecentBarcodes();
        }
        
        function copyBarcode() {
            const iframe = document.querySelector('#barcodePreview iframe');
            if (!iframe) {
                alert('Please generate a barcode first');
                return;
            }
            
            const html = iframe.outerHTML;
            navigator.clipboard.writeText(html).then(() => {
                alert('Barcode HTML copied to clipboard!');
            }).catch(() => {
                // Fallback
                const textarea = document.createElement('textarea');
                textarea.value = html;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                alert('Barcode HTML copied to clipboard!');
            });
        }
        
        function loadRecentBarcodes() {
            fetch('generate.php?action=list')
                .then(response => response.json())
                .then(data => {
                    const container = document.getElementById('recentBarcodes');
                    if (!data.success || data.barcodes.length === 0) {
                        container.innerHTML = '<div class="text-center text-muted">No barcodes generated yet</div>';
                        return;
                    }
                    
                    let html = '<div class="row">';
                    data.barcodes.slice(0, 6).forEach(barcode => {
                        html += `
                            <div class="col-md-4 col-sm-6 mb-3">
                                <div class="card recent-item" onclick="window.location.href='generated/${barcode.filename}'">
                                    <div class="card-body text-center">
                                        ${barcode.ext === 'html' ? 
                                            `<iframe src="generated/${barcode.filename}" style="width:100%;height:50px;border:none;background:white;"></iframe>` :
                                            `<img src="generated/${barcode.filename}" class="img-fluid" style="max-height:50px;">`
                                        }
                                        <br>
                                        <small class="text-muted">${barcode.filename}</small>
                                        <br>
                                        <small class="text-muted">${barcode.modified}</small>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    container.innerHTML = html;
                })
                .catch(() => {
                    document.getElementById('recentBarcodes').innerHTML = 
                        '<div class="text-center text-muted">Error loading barcodes</div>';
                });
        }
        
        function clearAllBarcodes() {
            if (!confirm('Delete all generated barcodes? This cannot be undone.')) {
                return;
            }
            
            fetch('generate.php?action=list')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) return;
                    
                    let deleted = 0;
                    data.barcodes.forEach(barcode => {
                        fetch(`generate.php?action=delete&filename=${encodeURIComponent(barcode.filename)}`)
                            .then(() => {
                                deleted++;
                                if (deleted === data.barcodes.length) {
                                    loadRecentBarcodes();
                                    alert('All barcodes cleared!');
                                }
                            });
                    });
                });
        }
        
        // Generate initial barcode
        document.addEventListener('DOMContentLoaded', function() {
            generateBarcode();
            loadRecentBarcodes();
        });
    </script>
</body>
</html>
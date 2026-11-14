// assets/js/custom.js
// Custom JavaScript for MSWNH Records Management System

$(document).ready(function() {
    
    // ---------- Initialize Tooltips ----------
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // ---------- Initialize Popovers ----------
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // ---------- Auto-hide Alerts ----------
    setTimeout(function() {
        $('.alert:not(.alert-permanent)').fadeOut('slow');
    }, 5000);
    
    // ---------- Sidebar Toggle ----------
    $('.toggle-btn').on('click', function() {
        $('#sidebar').toggleClass('open');
        $('.sidebar-overlay').toggleClass('active');
    });
    
    // Close sidebar on overlay click
    $('.sidebar-overlay').on('click', function() {
        $('#sidebar').removeClass('open');
        $(this).removeClass('active');
    });
    
    // Close sidebar on Escape key
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('#sidebar').removeClass('open');
            $('.sidebar-overlay').removeClass('active');
        }
    });
    
    // ---------- Confirm Delete ----------
    $('.delete-confirm').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // ---------- Select All Checkbox ----------
    $('.select-all').on('change', function() {
        var isChecked = $(this).prop('checked');
        $(this).closest('table').find('tbody input[type="checkbox"]').prop('checked', isChecked);
    });
    
    // ---------- Form Validation ----------
    (function() {
        'use strict';
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
    
    // ---------- Password Strength Indicator ----------
    $('.password-strength').on('keyup', function() {
        var password = $(this).val();
        var strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        
        var indicator = $(this).closest('.form-group').find('.strength-indicator');
        var colors = ['#dc3545', '#dc3545', '#f39c12', '#f39c12', '#27ae60', '#27ae60'];
        var labels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
        
        indicator.css('color', colors[strength]);
        indicator.text(labels[strength]);
    });
    
    // ---------- Date Range Picker Helper ----------
    $('.date-range').on('change', function() {
        var start = $('.date-start').val();
        var end = $('.date-end').val();
        if (start && end && start > end) {
            alert('Start date cannot be after end date.');
            $(this).val('');
        }
    });
    
    // ---------- Print Function ----------
    window.printPage = function() {
        window.print();
    };
    
    // ---------- Export Table to CSV ----------
    window.exportToCSV = function(tableId, filename) {
        var rows = document.querySelectorAll('#' + tableId + ' tr');
        var csv = [];
        
        for (var i = 0; i < rows.length; i++) {
            var row = [];
            var cols = rows[i].querySelectorAll('td, th');
            for (var j = 0; j < cols.length; j++) {
                row.push(cols[j].innerText);
            }
            csv.push(row.join(','));
        }
        
        var csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
        var downloadLink = document.createElement('a');
        downloadLink.download = filename + '.csv';
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.click();
    };
    
    // ---------- Toast Notification Function ----------
    window.showToast = function(message, type) {
        var toastContainer = $('.toast-container');
        if (toastContainer.length === 0) {
            toastContainer = $('<div class="toast-container"></div>');
            $('body').append(toastContainer);
        }
        
        var toast = $('<div class="toast toast-' + type + '">' + message + '</div>');
        toastContainer.append(toast);
        
        setTimeout(function() {
            toast.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    };
    
    // ---------- Loading Spinner ----------
    window.showSpinner = function() {
        var overlay = $('<div class="spinner-overlay"><div class="spinner"></div></div>');
        $('body').append(overlay);
    };
    
    window.hideSpinner = function() {
        $('.spinner-overlay').remove();
    };
    
    // ---------- Ajax Form Submit ----------
    $('.ajax-form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var url = form.attr('action');
        var data = form.serialize();
        
        showSpinner();
        
        $.ajax({
            url: url,
            type: 'POST',
            data: data,
            success: function(response) {
                hideSpinner();
                if (response.success) {
                    showToast(response.message, 'success');
                } else {
                    showToast(response.message, 'danger');
                }
            },
            error: function() {
                hideSpinner();
                showToast('An error occurred. Please try again.', 'danger');
            }
        });
    });
    
    // ---------- Search Auto-Complete ----------
    $('.search-autocomplete').on('keyup', function() {
        var query = $(this).val();
        var container = $(this).closest('.search-container').find('.search-results');
        
        if (query.length < 2) {
            container.hide();
            return;
        }
        
        $.ajax({
            url: $(this).data('url'),
            type: 'GET',
            data: { q: query },
            success: function(data) {
                if (data.length > 0) {
                    container.html(data).show();
                } else {
                    container.html('<div class="search-no-results">No results found</div>').show();
                }
            }
        });
    });
    
    // ---------- Keyboard Shortcuts ----------
    $(document).on('keydown', function(e) {
        // Ctrl + S - Save
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            $('form').first().submit();
        }
        
        // Ctrl + F - Focus search
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            $('input[type="search"], .search-input').first().focus();
        }
        
        // Escape - Close modals
        if (e.key === 'Escape') {
            $('.modal.show').modal('hide');
        }
    });
    
    // ---------- Initialize DataTables ----------
    if ($.fn.DataTable) {
        $('.datatable').DataTable({
            responsive: true,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                infoEmpty: "Showing 0 to 0 of 0 entries",
                infoFiltered: "(filtered from _MAX_ total entries)"
            }
        });
    }
    
    console.log('MSWNH Records System initialized.');
});
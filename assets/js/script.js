// Global functions for the application

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            showError(input, 'Wajib diisi');
            isValid = false;
        } else {
            clearError(input);
        }
    });

    return isValid;
}

function showError(input, message) {
    input.classList.add('is-invalid');
    
    // Remove existing error message
    const existingError = input.parentNode.querySelector('.invalid-feedback');
    if (existingError) {
        existingError.remove();
    }
    
    // Add new error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = message;
    input.parentNode.appendChild(errorDiv);
}

function clearError(input) {
    input.classList.remove('is-invalid');
    const errorDiv = input.parentNode.querySelector('.invalid-feedback');
    if (errorDiv) {
        errorDiv.remove();
    }
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

// Minta konfirmasi sebelum form aksi (hapus, konfirmasi) dikirim
document.addEventListener('submit', function(event) {
    const pesan = event.target.dataset.konfirmasi;
    if (pesan && !confirm(pesan)) {
        event.preventDefault();
    }
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Transaction calculation functions
function calculateSubtotal(qty, harga) {
    return qty * harga;
}

function calculateTotal(subtotal, diskon = 0, pajak = 0) {
    const afterDiskon = subtotal - diskon;
    return afterDiskon + pajak;
}

// Search and filter functions
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    const rows = table.querySelectorAll('tbody tr');
    
    input.addEventListener('keyup', function() {
        const searchTerm = this.value.toLowerCase();
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Print function
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const printWindow = window.open('', '', 'height=600,width=800');

    printWindow.document.write(`
        <html>
            <head>
                <title>Print</title>
                <link rel="stylesheet" type="text/css" href="assets/css/style.css">
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    table, th, td { border: 1px solid #000; }
                    th, td { padding: 8px; text-align: left; }
                </style>
            </head>
            <body>
                ${element.outerHTML}
            </body>
        </html>
    `);

    printWindow.document.close();

    // Tunggu CSS ke-load sebelum print
    printWindow.onload = function () {
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    };
}


// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.remove();
                }, 300);
            }
        }, 5000);
    });
    
    // Initialize search functionality for tables
    const searchInputs = document.querySelectorAll('[data-search-table]');
    searchInputs.forEach(input => {
        const tableId = input.getAttribute('data-search-table');
        searchTable(input.id, tableId);
    });
});

// Transaction specific functions
let transactionItems = [];

function addTransactionItem(item) {
    const existingIndex = transactionItems.findIndex(i => String(i.id_item) === String(item.id_item));
    
    if (existingIndex >= 0) {
        transactionItems[existingIndex].qty += item.qty;
        transactionItems[existingIndex].subtotal = calculateSubtotal(
            transactionItems[existingIndex].qty,
            transactionItems[existingIndex].harga
        );
    } else {
        item.subtotal = calculateSubtotal(item.qty, item.harga);
        transactionItems.push(item);
    }
    
    updateTransactionTable();
    calculateTransactionTotal();
}

function removeTransactionItem(index) {
    transactionItems.splice(index, 1);
    updateTransactionTable();
    calculateTransactionTotal();
}

function updateTransactionTable() {
    const tbody = document.querySelector('#transaction-items tbody');
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    transactionItems.forEach((item, index) => {
        const row = tbody.insertRow();
        row.innerHTML = `
            <td>${escapeHtml(item.kode_item)}</td>
            <td>${escapeHtml(item.nama_item)}</td>
            <td>${escapeHtml(item.satuan)}</td>
            <td class="text-right">${formatCurrency(item.harga)}</td>
            <td class="text-center">
                <input type="number" class="form-control" style="width: 80px; display: inline-block;" 
                       value="${item.qty}" min="1" onchange="updateItemQty(${index}, this.value)">
            </td>
            <td class="text-right">${formatCurrency(item.subtotal)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeTransactionItem(${index})">
                    Hapus
                </button>
            </td>
        `;
    });
}

function updateItemQty(index, newQty) {
    if (newQty > 0) {
        transactionItems[index].qty = parseInt(newQty);
        transactionItems[index].subtotal = calculateSubtotal(
            transactionItems[index].qty,
            transactionItems[index].harga
        );
        updateTransactionTable();
        calculateTransactionTotal();
    }
}

function calculateTransactionTotal() {
    const subtotal = transactionItems.reduce((sum, item) => sum + item.subtotal, 0);
    const diskon = parseFloat(document.getElementById('diskon')?.value || 0);
    const pajak = parseFloat(document.getElementById('pajak')?.value || 0);
    
    const total = calculateTotal(subtotal, diskon, pajak);
    
    document.getElementById('subtotal-display').textContent = formatCurrency(subtotal);
    document.getElementById('total-display').textContent = formatCurrency(total);
    
    document.getElementById('subtotal').value = subtotal;
    document.getElementById('total').value = total;
}

// Global functions for the application

// Show/Hide Modal
function showModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function hideModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            showError(input, 'This field is required');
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

// Format number
function formatNumber(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Confirm delete
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

// Show alert
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
    `;
    
    const container = document.querySelector('.container');
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Auto-generate code
function generateCode(prefix, lastCode) {
    if (!lastCode) {
        return prefix + '001';
    }
    
    const number = parseInt(lastCode.substr(3));
    const newNumber = number + 1;
    return prefix + newNumber.toString().padStart(3, '0');
}

// Transaction calculation functions
function calculateSubtotal(qty, harga) {
    return qty * harga;
}

function calculateTotal(subtotal, diskon = 0, pajak = 0) {
    const afterDiskon = subtotal - diskon;
    return afterDiskon + pajak;
}

// Date formatting
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID');
}

function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('id-ID');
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

// Form reset
function resetForm(formId) {
    const form = document.getElementById(formId);
    form.reset();
    
    // Clear all error states
    const invalidInputs = form.querySelectorAll('.is-invalid');
    invalidInputs.forEach(input => clearError(input));
}

// Loading state
function showLoading(element) {
    element.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Loading...';
    element.disabled = true;
}

function hideLoading(element, originalText) {
    element.innerHTML = originalText;
    element.disabled = false;
}

// Local storage helpers
function saveToStorage(key, data) {
    localStorage.setItem(key, JSON.stringify(data));
}

function getFromStorage(key) {
    const data = localStorage.getItem(key);
    return data ? JSON.parse(data) : null;
}

function removeFromStorage(key) {
    localStorage.removeItem(key);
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

// AJAX helper functions
function sendAjaxRequest(url, method, data, successCallback, errorCallback) {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url, true);
    
    if (method === 'POST') {
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    }
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    successCallback(response);
                } catch (e) {
                    successCallback(xhr.responseText);
                }
            } else {
                if (errorCallback) {
                    errorCallback(xhr.statusText);
                }
            }
        }
    };
    
    if (method === 'POST' && data) {
        xhr.send(data);
    } else {
        xhr.send();
    }
}

// Form serialization
function serializeForm(form) {
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    return data;
}

// Transaction specific functions
let transactionItems = [];

function addTransactionItem(item) {
    const existingIndex = transactionItems.findIndex(i => i.id_item === item.id_item);
    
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
            <td>${item.kode_item}</td>
            <td>${item.nama_item}</td>
            <td>${item.satuan}</td>
            <td class="text-right">${formatCurrency(item.harga)}</td>
            <td class="text-center">
                <input type="number" class="form-control" style="width: 80px; display: inline-block;" 
                       value="${item.qty}" min="1" onchange="updateItemQty(${index}, this.value)">
            </td>
            <td class="text-right">${formatCurrency(item.subtotal)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm" onclick="removeTransactionItem(${index})">
                    Remove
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
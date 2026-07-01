// LT POS Reports Tab Navigation JavaScript
// Version: 1.0

document.addEventListener('DOMContentLoaded', function() {
    initReports();
});

function initReports() {
    const tabButtons = document.querySelectorAll('.report-tab-btn');
    const panels = document.querySelectorAll('.report-panel');
    
    tabButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active classes
            tabButtons.forEach(b => b.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            
            // Add active class to clicked button and target panel
            this.classList.add('active');
            const targetPanel = document.getElementById(`panel-${targetTab}`);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
            
            // Update URL hash without page reload
            window.location.hash = targetTab;
            
            // Update export links target tab in case they use it
            updateExportLinks(targetTab);
        });
    });
    
    // Check if there is a URL hash on load to open that tab
    const hash = window.location.hash.substring(1);
    if (hash && ['transactions', 'sales', 'top_products', 'stock_value'].includes(hash)) {
        const matchingBtn = document.querySelector(`.report-tab-btn[data-tab="${hash}"]`);
        if (matchingBtn) {
            matchingBtn.click();
        }
    } else {
        updateExportLinks('transactions');
    }
}

/**
 * Dynamically adjust tab parameter on PDF/Excel export links
 */
function updateExportLinks(tab) {
    const pdfBtn = document.getElementById('exportPdfBtn');
    const excelBtn = document.getElementById('exportExcelBtn');
    
    if (pdfBtn) {
        let href = pdfBtn.getAttribute('href');
        href = href.replace(/&type=[^&]*/, `&type=${tab}`);
        pdfBtn.setAttribute('href', href);
    }
    
    if (excelBtn) {
        let href = excelBtn.getAttribute('href');
        href = href.replace(/&type=[^&]*/, `&type=${tab}`);
        excelBtn.setAttribute('href', href);
    }
}

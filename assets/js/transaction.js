// LT POS POS Transaction Client-Side JavaScript
// Version: 1.0

document.addEventListener('DOMContentLoaded', function() {
    initPOS();
});

// Global state
let products = [];
let cart = [];
let taxRate = 0; // In decimal (e.g., 0.10 for 10%)
let paymentMethod = 'cash';

let currentTransactionId = null;

function initPOS() {
    // 1. Read products data injected in HTML
    if (window.posProductsData) {
        products = window.posProductsData;
    }
    
    // 2. Read tax settings
    if (window.posTaxRate !== undefined) {
        taxRate = parseFloat(window.posTaxRate) / 100;
    }
    
    // 3. Event listeners for search & suggestions
    const searchInput = document.getElementById('posSearch');
    const suggestionsBox = document.getElementById('posSuggestions');
    if (searchInput && suggestionsBox) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            
            // Render grid filter as usual
            filterProducts(this.value);
            
            // Auto suggestions dropdown logic
            if (query.length === 0) {
                suggestionsBox.style.display = 'none';
                suggestionsBox.innerHTML = '';
                return;
            }
            
            const matched = products.filter(p => {
                return p.status === 1 && (
                    p.name.toLowerCase().includes(query) ||
                    p.sku.toLowerCase().includes(query) ||
                    (p.barcode && p.barcode.includes(query))
                );
            });
            
            if (matched.length === 0) {
                suggestionsBox.style.display = 'none';
                suggestionsBox.innerHTML = '';
                return;
            }
            
            suggestionsBox.innerHTML = '';
            suggestionsBox.style.display = 'block';
            
            matched.slice(0, 10).forEach(p => { // Show max 10 suggestions
                const item = document.createElement('div');
                item.className = 'suggestion-item';
                item.innerHTML = `
                    <div style="display: flex; flex-direction: column;">
                        <span class="suggestion-name">${p.name}</span>
                        <span class="suggestion-sku-stock">${p.sku} | Stok: ${p.stock_qty}</span>
                    </div>
                    <span class="suggestion-price">${formatRupiah(p.sell_price)}</span>
                `;
                item.addEventListener('click', function() {
                    addToCart(p.id);
                    searchInput.value = '';
                    suggestionsBox.style.display = 'none';
                    suggestionsBox.innerHTML = '';
                    filterProducts(''); // Reset grid
                    searchInput.focus();
                });
                suggestionsBox.appendChild(item);
            });
            
            // Simulating instant barcode scanner input:
            if (query.length >= 4) { 
                const matchedProduct = products.find(p => p.barcode === query || p.sku === query.toUpperCase());
                if (matchedProduct) {
                    addToCart(matchedProduct.id);
                    searchInput.value = '';
                    suggestionsBox.style.display = 'none';
                    suggestionsBox.innerHTML = '';
                    filterProducts(''); 
                }
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });
    }
    
    // 4. Payment method selector buttons
    const payButtons = document.querySelectorAll('.pay-method-btn');
    payButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            payButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            setPaymentMethod(this.getAttribute('data-method'));
        });
    });
    
    // 5. Discount and cash inputs change
    const discountInput = document.getElementById('discountInput');
    if (discountInput) {
        discountInput.addEventListener('input', function() {
            // Prevent negative discounts
            if (parseFloat(this.value) < 0) this.value = 0;
            calculateTotals();
        });
    }
    
    const amountPaidInput = document.getElementById('amountPaid');
    if (amountPaidInput) {
        amountPaidInput.addEventListener('input', function() {
            if (parseFloat(this.value) < 0) this.value = 0;
            calculateTotals();
        });
    }
    
    // 6. Action buttons
    const checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', saveTransaction);
    }
    
    const nextToPayBtn = document.getElementById('nextToPayBtn');
    if (nextToPayBtn) {
        nextToPayBtn.addEventListener('click', switchToPaymentView);
    }
    
    const backToCartBtn = document.getElementById('backToCartBtn');
    if (backToCartBtn) {
        backToCartBtn.addEventListener('click', switchToMainView);
    }
    
    const successPrintBtn = document.getElementById('successPrintBtn');
    if (successPrintBtn) {
        successPrintBtn.addEventListener('click', printReceipt);
    }
    
    const successNewTxBtn = document.getElementById('successNewTxBtn');
    if (successNewTxBtn) {
        successNewTxBtn.addEventListener('click', resetPOS);
    }
    
    // Initial renders
    filterProducts('');
    renderCart();
}

/**
 * Filter product grid based on query
 */
function filterProducts(query) {
    const grid = document.getElementById('productsGrid');
    if (!grid) return;
    
    grid.innerHTML = '';
    const q = query.toLowerCase().trim();
    
    const filtered = products.filter(p => {
        // Only show active products
        if (p.status !== 1) return false;
        
        if (q === '') return true;
        return p.name.toLowerCase().includes(q) || 
               p.sku.toLowerCase().includes(q) || 
               (p.barcode && p.barcode.includes(q));
    });
    
    if (filtered.length === 0) {
        grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #64748B; padding: 24px;">Produk tidak ditemukan.</div>';
        return;
    }
    
    filtered.forEach(p => {
        const card = document.createElement('div');
        card.className = 'product-item-card';
        card.setAttribute('onclick', `addToCart(${p.id})`);
        
        const isLow = p.stock_qty <= 3;
        const stockClass = isLow ? 'stock-low' : 'stock-ok';
        
        card.innerHTML = `
            <div>
                <div class="product-item-name" title="${p.name}">${p.name}</div>
                <div class="product-item-sku">${p.sku}</div>
            </div>
            <div>
                <div class="product-item-stock">Stok: <span class="stock-badge ${stockClass}">${p.stock_qty}</span></div>
                <div class="product-item-price">${formatRupiah(p.sell_price)}</div>
            </div>
        `;
        
        grid.appendChild(card);
    });
}

/**
 * Add a product to the cart
 */
window.addToCart = function(productId) {
    const product = products.find(p => p.id === productId);
    if (!product) return;
    
    if (product.stock_qty <= 0) {
        window.showToast("Stok produk habis!", "error");
        return;
    }
    
    const existing = cart.find(item => item.product_id === productId);
    if (existing) {
        if (existing.qty + 1 > product.stock_qty) {
            window.showToast(`Stok tidak mencukupi. Maksimal: ${product.stock_qty}`, "warning");
            return;
        }
        existing.qty++;
    } else {
        cart.push({
            product_id: product.id,
            sku: product.sku,
            name: product.name,
            sell_price: parseFloat(product.sell_price),
            cost_price: parseFloat(product.cost_price),
            qty: 1,
            max_stock: parseInt(product.stock_qty)
        });
    }
    
    renderCart();
    window.showToast(`${product.name} dimasukkan ke keranjang`, "info", 1500);
};

/**
 * Remove a product from the cart
 */
window.removeFromCart = function(productId) {
    cart = cart.filter(item => item.product_id !== productId);
    renderCart();
};

/**
 * Update item quantity in the cart
 */
window.updateQty = function(productId, qtyChange) {
    const item = cart.find(i => i.product_id === productId);
    if (!item) return;
    
    const newQty = item.qty + qtyChange;
    if (newQty <= 0) {
        removeFromCart(productId);
        return;
    }
    
    if (newQty > item.max_stock) {
        window.showToast(`Stok tidak mencukupi. Maksimal: ${item.max_stock}`, "warning");
        return;
    }
    
    item.qty = newQty;
    renderCart();
};

window.handleQtyInput = function(productId, inputEl) {
    const item = cart.find(i => i.product_id === productId);
    if (!item) return;
    
    let newQty = parseInt(inputEl.value);
    if (isNaN(newQty) || newQty <= 0) {
        newQty = 1;
    }
    
    if (newQty > item.max_stock) {
        window.showToast(`Stok tidak mencukupi. Maksimal: ${item.max_stock}`, "warning");
        newQty = item.max_stock;
    }
    
    item.qty = newQty;
    renderCart();
};

/**
 * Set payment method
 */
function setPaymentMethod(method) {
    paymentMethod = method;
    
    const cashInputGroup = document.getElementById('cashInputGroup');
    const amountPaidInput = document.getElementById('amountPaid');
    const qrisInputGroup = document.getElementById('qrisInputGroup');
    const transferInputGroup = document.getElementById('transferInputGroup');
    
    const qrisImageEl = document.getElementById('qrisImageEl');
    const qrisImageEmpty = document.getElementById('qrisImageEmpty');
    const transferBankText = document.getElementById('transferBankText');
    const transferBankEmpty = document.getElementById('transferBankEmpty');
    
    // Hide all first
    cashInputGroup.style.display = 'none';
    if (qrisInputGroup) qrisInputGroup.style.display = 'none';
    if (transferInputGroup) transferInputGroup.style.display = 'none';
    amountPaidInput.required = false;
    
    if (method === 'cash') {
        cashInputGroup.style.display = 'block';
        amountPaidInput.value = '';
        amountPaidInput.required = true;
        amountPaidInput.focus();
    } else if (method === 'qris') {
        if (qrisInputGroup) {
            qrisInputGroup.style.display = 'block';
            if (window.posQrisImage && window.posQrisImage.trim() !== '') {
                qrisImageEl.src = window.posQrisImage;
                qrisImageEl.style.display = 'block';
                qrisImageEmpty.style.display = 'none';
            } else {
                qrisImageEl.style.display = 'none';
                qrisImageEmpty.style.display = 'block';
            }
        }
    } else if (method === 'transfer') {
        if (transferInputGroup) {
            transferInputGroup.style.display = 'block';
            if (window.posTransferBank && window.posTransferBank.trim() !== '') {
                transferBankText.innerText = window.posTransferBank;
                transferBankText.style.display = 'block';
                transferBankEmpty.style.display = 'none';
            } else {
                transferBankText.style.display = 'none';
                transferBankEmpty.style.display = 'block';
            }
        }
    }
    
    calculateTotals();
}

/**
 * Render the cart lists in HTML
 */
function renderCart() {
    const cartList = document.getElementById('cartList');
    if (!cartList) return;
    
    cartList.innerHTML = '';
    
    if (cart.length === 0) {
        cartList.innerHTML = '<div style="text-align: center; color: #64748B; padding: 48px 0; width: 100%;">Keranjang kosong.</div>';
        calculateTotals();
        return;
    }
    
    cart.forEach(item => {
        const row = document.createElement('div');
        row.className = 'cart-item';
        
        row.innerHTML = `
            <div class="cart-item-info">
                <div class="cart-item-name">${item.name}</div>
                <div class="cart-item-price">${formatRupiah(item.sell_price)}</div>
            </div>
            
            <div class="cart-item-qty">
                <button type="button" class="qty-btn" onclick="updateQty(${item.product_id}, -1)">-</button>
                <input type="text" class="qty-input" value="${item.qty}" onchange="handleQtyInput(${item.product_id}, this)">
                <button type="button" class="qty-btn" onclick="updateQty(${item.product_id}, 1)">+</button>
            </div>
            
            <div class="cart-item-subtotal">
                ${formatRupiah(item.sell_price * item.qty)}
            </div>
            
            <button type="button" class="cart-item-remove" onclick="removeFromCart(${item.product_id})">
                <i class="bi bi-trash"></i>
            </button>
        `;
        
        cartList.appendChild(row);
    });
    
    calculateTotals();
}

/**
 * Calculate grand total, discount, tax, change
 */
function calculateTotals() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.sell_price * item.qty;
    });
    
    // Read discount input
    const discountInput = document.getElementById('discountInput');
    let discount = discountInput ? parseFloat(discountInput.value) || 0 : 0;
    
    if (discount > subtotal) {
        discount = subtotal;
        if (discountInput) discountInput.value = discount;
    }
    
    // Calculate tax
    const tax = Math.round((subtotal - discount) * taxRate);
    
    // Grand total
    const total = subtotal - discount + tax;
    
    // 1. Update labels in POS Main View (View 1)
    document.getElementById('summarySubtotal').innerText = formatRupiah(subtotal);
    document.getElementById('summaryDiscount').innerText = '-' + formatRupiah(discount);
    document.getElementById('summaryTax').innerText = formatRupiah(tax);
    document.getElementById('summaryTotal').innerText = formatRupiah(total);
    
    // 2. Update labels in Payment View (View 2)
    const paySubtotal = document.getElementById('paySubtotal');
    if (paySubtotal) paySubtotal.innerText = formatRupiah(subtotal);
    
    const payDiscount = document.getElementById('payDiscount');
    if (payDiscount) payDiscount.innerText = '-' + formatRupiah(discount);
    
    const payTax = document.getElementById('payTax');
    if (payTax) payTax.innerText = formatRupiah(tax);
    
    const payTotal = document.getElementById('payTotal');
    if (payTotal) payTotal.innerText = formatRupiah(total);
    
    // Enable/Disable next view button (Lanjutkan ke Pembayaran)
    const nextToPayBtn = document.getElementById('nextToPayBtn');
    if (nextToPayBtn) {
        nextToPayBtn.disabled = (cart.length === 0);
    }
    
    // Checkout button (View 2) state controls
    const changeRow = document.getElementById('changeRow');
    const changeValue = document.getElementById('summaryChange');
    const warning = document.getElementById('cashWarning');
    const checkoutBtn = document.getElementById('checkoutBtn');
    
    if (cart.length === 0) {
        if (checkoutBtn) checkoutBtn.disabled = true;
        if (changeRow) changeRow.style.display = 'none';
        if (warning) warning.style.display = 'none';
        return;
    }
    
    if (paymentMethod === 'cash') {
        const amountPaidInput = document.getElementById('amountPaid');
        const amountPaid = amountPaidInput ? parseFloat(amountPaidInput.value) || 0 : 0;
        const change = amountPaid - total;
        
        if (changeRow) changeRow.style.display = 'flex';
        
        if (amountPaid < total) {
            if (changeValue) changeValue.innerText = '-';
            if (warning) warning.style.display = 'block';
            if (checkoutBtn) checkoutBtn.disabled = true;
        } else {
            if (changeValue) changeValue.innerText = formatRupiah(change);
            if (warning) warning.style.display = 'none';
            if (checkoutBtn) checkoutBtn.disabled = false;
        }
    } else {
        // QRIS or Transfer
        if (changeRow) changeRow.style.display = 'none';
        if (warning) warning.style.display = 'none';
        if (checkoutBtn) checkoutBtn.disabled = false;
    }
}

/**
 * Navigation switchers
 */
function switchToPaymentView() {
    if (cart.length === 0) return;
    
    // Render static summary item list in View 2
    const paymentSummaryList = document.getElementById('paymentSummaryList');
    if (paymentSummaryList) {
        paymentSummaryList.innerHTML = '';
        cart.forEach(item => {
            const row = document.createElement('div');
            row.style.display = 'flex';
            row.style.justifyContent = 'space-between';
            row.style.fontSize = '11px';
            row.style.borderBottom = '1px solid #F1F5F9';
            row.style.paddingBottom = '6px';
            row.innerHTML = `
                <div>
                    <strong>${item.name}</strong><br>
                    <span style="color: #64748B;">${item.qty} x ${formatRupiah(item.sell_price)}</span>
                </div>
                <div style="font-weight: 600; align-self: center;">
                    ${formatRupiah(item.sell_price * item.qty)}
                </div>
            `;
            paymentSummaryList.appendChild(row);
        });
    }
    
    document.getElementById('posMainView').style.display = 'none';
    document.getElementById('posPaymentView').style.display = 'block';
    document.getElementById('posSuccessView').style.display = 'none';
    
    setPaymentMethod(paymentMethod);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function switchToMainView() {
    document.getElementById('posMainView').style.display = 'block';
    document.getElementById('posPaymentView').style.display = 'none';
    document.getElementById('posSuccessView').style.display = 'none';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function switchToSuccessView(txData, invoiceNo, cashierName, dtString) {
    document.getElementById('posMainView').style.display = 'none';
    document.getElementById('posPaymentView').style.display = 'none';
    document.getElementById('posSuccessView').style.display = 'block';
    
    document.getElementById('successInvoiceNo').innerText = invoiceNo;
    document.getElementById('successDateTime').innerText = dtString;
    document.getElementById('successCashierName').innerText = cashierName;
    document.getElementById('successPaymentMethod').innerText = txData.payment_method;
    
    const successItemsList = document.getElementById('successItemsList');
    if (successItemsList) {
        successItemsList.innerHTML = '';
        txData.items.forEach(item => {
            const tr = document.createElement('tr');
            tr.style.borderBottom = '1px solid #F1F5F9';
            tr.innerHTML = `
                <td style="padding: 6px 0;">${item.name}</td>
                <td style="text-align: center; padding: 6px 0;">${item.qty}</td>
                <td style="text-align: right; padding: 6px 0;">${formatRupiah(item.subtotal)}</td>
            `;
            successItemsList.appendChild(tr);
        });
    }
    
    document.getElementById('successSubtotal').innerText = formatRupiah(txData.subtotal);
    document.getElementById('successDiscount').innerText = '-' + formatRupiah(txData.discount);
    document.getElementById('successTax').innerText = formatRupiah(txData.tax);
    document.getElementById('successTotal').innerText = formatRupiah(txData.total);
    document.getElementById('successAmountPaid').innerText = formatRupiah(txData.amount_paid);
    document.getElementById('successChange').innerText = formatRupiah(txData.change_amount);
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function printReceipt() {
    if (!currentTransactionId) return;
    const receiptUrl = `${window.posReceiptUrl}&id=${currentTransactionId}`;
    window.open(receiptUrl, 'ReceiptPrint', 'width=380,height=600,menubar=no,toolbar=no,location=no,status=no');
}

function resetPOS() {
    cart = [];
    currentTransactionId = null;
    paymentMethod = 'cash';
    
    const discountEl = document.getElementById('discountInput');
    if (discountEl) discountEl.value = '';
    
    const notesEl = document.getElementById('notes');
    if (notesEl) notesEl.value = '';
    
    const amountPaidEl = document.getElementById('amountPaid');
    if (amountPaidEl) amountPaidEl.value = '';
    
    const payButtons = document.querySelectorAll('.pay-method-btn');
    payButtons.forEach(b => {
        b.classList.remove('active');
        if (b.getAttribute('data-method') === 'cash') b.classList.add('active');
    });
    
    renderCart();
    filterProducts('');
    switchToMainView();
}

/**
 * Save transaction via AJAX
 */
function saveTransaction() {
    if (cart.length === 0) return;
    
    const discountEl = document.getElementById('discountInput');
    const discount = discountEl ? parseFloat(discountEl.value) || 0 : 0;
    
    let subtotal = 0;
    cart.forEach(item => subtotal += item.sell_price * item.qty);
    const tax = Math.round((subtotal - discount) * taxRate);
    const total = subtotal - discount + tax;
    
    const notesEl = document.getElementById('notes');
    const notes = notesEl ? notesEl.value.trim() : '';
    
    let amountPaid = total;
    let changeAmount = 0;
    
    if (paymentMethod === 'cash') {
        const amountPaidEl = document.getElementById('amountPaid');
        amountPaid = amountPaidEl ? parseFloat(amountPaidEl.value) || 0 : 0;
        changeAmount = amountPaid - total;
        
        if (amountPaid < total) {
            window.showToast("Uang bayar kurang!", "error");
            return;
        }
    }
    
    // Prepare post data
    const transactionData = {
        subtotal: subtotal,
        discount: discount,
        tax: tax,
        total: total,
        payment_method: paymentMethod,
        amount_paid: amountPaid,
        change_amount: changeAmount,
        notes: notes,
        items: cart.map(item => ({
            product_id: item.product_id,
            sku: item.sku,
            name: item.name,
            qty: item.qty,
            cost_price: item.cost_price,
            sell_price: item.sell_price,
            subtotal: item.sell_price * item.qty
        }))
    };
    
    const checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn) {
        checkoutBtn.disabled = true;
        checkoutBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan...';
    }
    
    // POST request
    fetch(window.posSaveUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(transactionData)
    })
    .then(response => response.json())
    .then(result => {
        if (checkoutBtn) {
            checkoutBtn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Proses & Simpan';
            checkoutBtn.disabled = false;
        }
        
        if (result.success) {
            window.showToast("Transaksi berhasil disimpan!", "success");
            
            // Adjust stocks locally in the memory array so they match the database without page reloads
            cart.forEach(cartItem => {
                const product = products.find(p => p.id === cartItem.product_id);
                if (product) {
                    product.stock_qty = Math.max(0, product.stock_qty - cartItem.qty);
                }
            });
            
            currentTransactionId = result.data.transaction_id;
            const invoiceNo = result.data.invoice_no;
            const cashierName = document.querySelector('.pos-cart-header span:nth-child(2)').innerText.replace('Kasir: ', '');
            
            const now = new Date();
            const dtString = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            
            switchToSuccessView(transactionData, invoiceNo, cashierName, dtString);
        } else {
            window.showToast(result.message, "error");
        }
    })
    .catch(error => {
        if (checkoutBtn) {
            checkoutBtn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Proses & Simpan';
            checkoutBtn.disabled = false;
        }
        console.error('Error saving transaction:', error);
        window.showToast("Gagal menyimpan transaksi. Hubungi admin.", "error");
    });
}

/**
 * Format currency helper
 */
function formatRupiah(amount) {
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
    return formatter.format(amount).replace('IDR', 'Rp');
}

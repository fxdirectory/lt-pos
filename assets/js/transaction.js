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
    
    // 6. Checkout button
    const checkoutBtn = document.getElementById('checkoutBtn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', saveTransaction);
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
    
    if (method === 'cash') {
        cashInputGroup.style.display = 'block';
        amountPaidInput.value = '';
        amountPaidInput.required = true;
        amountPaidInput.focus();
    } else {
        cashInputGroup.style.display = 'none';
        amountPaidInput.required = false;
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
    
    // Update labels in HTML
    document.getElementById('summarySubtotal').innerText = formatRupiah(subtotal);
    document.getElementById('summaryDiscount').innerText = formatRupiah(discount);
    document.getElementById('summaryTax').innerText = formatRupiah(tax);
    document.getElementById('summaryTotal').innerText = formatRupiah(total);
    
    // Cash payment change calculation
    const changeRow = document.getElementById('changeRow');
    const changeValue = document.getElementById('summaryChange');
    const warning = document.getElementById('cashWarning');
    const checkoutBtn = document.getElementById('checkoutBtn');
    
    if (cart.length === 0) {
        checkoutBtn.disabled = true;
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
            checkoutBtn.disabled = true;
        } else {
            if (changeValue) changeValue.innerText = formatRupiah(change);
            if (warning) warning.style.display = 'none';
            checkoutBtn.disabled = false;
        }
    } else {
        // QRIS or Transfer
        if (changeRow) changeRow.style.display = 'none';
        if (warning) warning.style.display = 'none';
        checkoutBtn.disabled = false;
    }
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
    checkoutBtn.disabled = true;
    checkoutBtn.innerText = 'Menyimpan...';
    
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
        checkoutBtn.innerText = 'Simpan Transaksi';
        checkoutBtn.disabled = false;
        
        if (result.success) {
            window.showToast("Transaksi berhasil disimpan!", "success");
            
            // Open print receipt in popup window
            const receiptUrl = `${window.posReceiptUrl}&id=${result.data.transaction_id}`;
            window.open(receiptUrl, 'ReceiptPrint', 'width=380,height=600,menubar=no,toolbar=no,location=no,status=no');
            
            // Adjust stocks locally in the memory array so they match the database without page reloads
            cart.forEach(cartItem => {
                const product = products.find(p => p.id === cartItem.product_id);
                if (product) {
                    product.stock_qty = Math.max(0, product.stock_qty - cartItem.qty);
                }
            });
            
            // Reset state
            cart = [];
            if (discountEl) discountEl.value = '';
            if (notesEl) notesEl.value = '';
            const amountPaidEl = document.getElementById('amountPaid');
            if (amountPaidEl) amountPaidEl.value = '';
            
            setPaymentMethod('cash'); // Reset payment method to cash
            const payButtons = document.querySelectorAll('.pay-method-btn');
            payButtons.forEach(b => {
                b.classList.remove('active');
                if (b.getAttribute('data-method') === 'cash') b.classList.add('active');
            });
            
            // Re-render
            renderCart();
            filterProducts(document.getElementById('posSearch').value);
        } else {
            window.showToast(result.message, "error");
        }
    })
    .catch(error => {
        checkoutBtn.innerText = 'Simpan Transaksi';
        checkoutBtn.disabled = false;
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

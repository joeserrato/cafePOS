let currentOrder = {}; // stores the current order
const TAX_RATE = 0.12; // tax rate value
const SENIOR_DISCOUNT_RATE = 0.20; // senior discount value
let activeCategory = 'All'; // all products displayed

// Kunin ang mga categories mula sa menu array
function getCategories() {
    const categories = menu.map(item => item.category); 
    return ['All', ...new Set(categories)]; // Tanggalin ang duplicates gamit ang Set
}

// I-render ang category buttons sa UI
function renderCategories() {
    const categoryArea = document.getElementById('category-area'); 
    const categories = getCategories(); 
    let html = '';

    categories.forEach(category => {
        // I-check kung ito ang kasalukuyang piniling category
        const isActiveClass = category === activeCategory ? 'active-card' : '';
        
        html += `
            <div class="category-card ${isActiveClass}" onclick="filterMenu('${category}')">
                <span class="category-name">${category}</span>
            </div>
        `;
    });
    categoryArea.innerHTML = html;
}

// Buksan ang modal para makapili ng size ng drink/food
function showSizeModal(itemId) {
    const item = menu.find(i => i.id === itemId);
    if (!item) return;

    const modalContent = document.getElementById('size-modal-content');
    modalContent.innerHTML = `
        <div class="text-center">
            <img src="${item.imagePath}" class="mb-3 rounded-4" style="height: 100px; object-fit: contain; border: 2px solid #ff6b35;">
            <h5 class="fw-bold">${item.name}</h5>
            <p class="text-muted small mb-4 text-uppercase">Select Size</p>
            <div class="d-grid gap-2 mb-3">
                <button class="btn btn-outline-dark rounded-pill py-2 fw-bold" onclick="addItemToOrder(${item.id}, 'Small', 0)">Small (Standard)</button>
                <button class="btn btn-outline-dark rounded-pill py-2 fw-bold" onclick="addItemToOrder(${item.id}, 'Medium', 15)">Medium (+₱15.00)</button>
                <button class="btn btn-outline-dark rounded-pill py-2 fw-bold" onclick="addItemToOrder(${item.id}, 'Large', 25)">Large (+₱25.00)</button>
            </div>
            <button class="btn btn-link btn-sm text-muted text-decoration-none" data-bs-dismiss="modal">Cancel</button>
        </div>
    `;

    const myModal = new bootstrap.Modal(document.getElementById('sizeModal'));
    myModal.show();
}
// I-render ang mga items sa menu area
function renderMenu() {
    const menuArea = document.getElementById('menu-area');
    
    // Kunin ang keyword mula sa search input (Siguraduhin na ang ID sa HTML ay 'search-input')
    const searchInput = document.getElementById('search-input');
    const keyword = searchInput ? searchInput.value.toLowerCase() : '';

    let html = '';
    
    // Existing logic para sa Category Filter
    let filteredMenu = activeCategory === 'All' 
        ? menu // TRUE-all products show
        : menu.filter(item => item.category === activeCategory); // :(false)-filter per categories

    // BAGONG LOGIC: Filter base sa Search Keyword
    if (keyword !== '') {
        filteredMenu = filteredMenu.filter(item => 
            item.name.toLowerCase().includes(keyword)
        );
    }

    // Incase if ang category o search ay walang laman
    if (filteredMenu.length === 0) {
         menuArea.innerHTML = `<p class="text-center text-muted w-100 py-5">No items found matching "${keyword}".</p>`;
         return;
    }

    filteredMenu.forEach(item => {
        const imagePath = item.imagePath || 'icons/placeholder.jpg';
        // Pinanatili ang iyong original HTML structure at variables
        html += `
        <div class="col">
            <div class="card h-100 border-0 shadow-sm text-center p-2 menu-card" 
                 style="border-radius: 20px; cursor: pointer;" 
                 onclick="showSizeModal(${item.id})">
                
                <div class="card-img-container">
                    <img src="${imagePath}" alt="${item.name}" onerror="this.src='icons/placeholder.jpg'">
                </div>
                
                <div class="card-body p-1">
                    <h6 class="fw-bold mb-1 text-truncate" style="font-size: 0.85rem;">${item.name}</h6>
                    <p class="text-orange fw-bold mb-2" style="font-size: 0.9rem;">₱${item.price.toFixed(2)}</p>
                    
                    <button class="btn btn-add-green w-100 rounded-pill py-1 fw-bold" style="font-size: 0.7rem;">
                        + ADD
                    </button>
                </div>
            </div>
        </div>`;
    });
    menuArea.innerHTML = html;
}
// I-filter ang menu base sa piniling category
function filterMenu(category) {
    activeCategory = category;
    renderCategories(); 
    renderMenu(); 
}

// Idagdag ang item sa order list na may tamang price computation para sa size
function addItemToOrder(itemId, size, extraPrice) {
    const selectedItem = menu.find(item => item.id === itemId);
    if (!selectedItem) return;

    // Gumawa ng unique key base sa ID at Size para maiwasan ang maling duplication
    const orderKey = `${itemId}-${size}`;
    const finalPrice = selectedItem.price + extraPrice;

    // I-check kung nandiyan na ang item sa currentOrder
    if (currentOrder[orderKey]) {
        // Kung nandiyan na, dagdagan lang ang quantity (qty), HUWAG gumawa ng bago
        currentOrder[orderKey].qty += 1;
    } else {
        // Kung wala pa, doon pa lang gagawa ng bagong object entry
        currentOrder[orderKey] = { 
            id: itemId,
            name: `${selectedItem.name} (${size})`,
            price: finalPrice, 
            qty: 1,
            orderKey: orderKey
        };
    }
    
    // Isara ang modal matapos ang selection
    const modalElement = document.getElementById('sizeModal');
    if (modalElement) {
        const modalInstance = bootstrap.Modal.getInstance(modalElement);
        if (modalInstance) modalInstance.hide();
    }
    
    updateOrderDisplay();
}

// Bawasan o dagdagan ang quantity sa invoice
function changeQuantity(orderKey, delta) {
    if (!currentOrder[orderKey]) return;
    currentOrder[orderKey].qty += delta;

    if (currentOrder[orderKey].qty <= 0) {
        delete currentOrder[orderKey]; // Alisin kung zero na ang quantity
    }
    updateOrderDisplay();
}

// I-calculate ang totals at i-display ang mga items sa invoice
function updateOrderDisplay() {
    const orderList = document.getElementById('order-list');
    const discountType = document.getElementById('discount-type').value;

    orderList.innerHTML = '';
    let orderHtml = '';
    let totalSubtotal = 0; 

    const orderedItems = Object.values(currentOrder).filter(order => order.qty > 0);

    if (orderedItems.length === 0) {
        orderList.innerHTML = '<p class="text-white text-center py-5 small">Tap items to start ordering.</p>';
        document.getElementById('subtotal').textContent = '₱0.00';
        document.getElementById('discount-amount').textContent = '₱0.00';
        document.getElementById('taxable-subtotal').textContent = '₱0.00';
        document.getElementById('tax').textContent = '₱0.00';
        document.getElementById('total-amount').innerHTML = '₱0.00';
        document.getElementById('change-due').textContent = '₱0.00'; 
        return;
    }

    orderedItems.forEach(order => {
        const itemSubtotal = order.price * order.qty; // Multiplied price base sa size at quantity
        totalSubtotal += itemSubtotal;
        
        // Modern row design para sa invoice
        orderHtml += `
            <div class="d-flex justify-content-between align-items-center order-row mb-2 p-2 rounded bg-white shadow-sm" style="color: #333;">
                <div style="flex: 1;">
                    <span class="fw-bold d-block small">${order.name}</span>
                    <small class="text-muted">₱${order.price.toFixed(2)}</small>
                </div>
                <div class="d-flex align-items-center">
                    <button class="btn btn-sm btn-outline-danger me-2 py-0 px-2" onclick="changeQuantity('${order.orderKey}', -1)">-</button>
                    <span class="me-2 fw-bold small">${order.qty}</span>
                    <button class="btn btn-sm btn-outline-success me-3 py-0 px-2" onclick="changeQuantity('${order.orderKey}', 1)">+</button>
                    <span class="fw-bold small" style="min-width: 60px; text-align: right;">₱${itemSubtotal.toFixed(2)}</span>
                </div>
            </div>
        `;
    });
    orderList.innerHTML = orderHtml;

    // Computation para sa discounts at tax
    let discountAmount = 0;
    if (discountType === 'Senior') {
        discountAmount = totalSubtotal * SENIOR_DISCOUNT_RATE;
    }
    
    const taxableSubtotal = totalSubtotal - discountAmount;
    const taxAmount = taxableSubtotal * TAX_RATE;
    const grandTotal = taxableSubtotal + taxAmount;

    // I-update ang mga label sa UI
    document.getElementById('subtotal').textContent = `₱${totalSubtotal.toFixed(2)}`;
    document.getElementById('discount-amount').textContent = `₱${discountAmount.toFixed(2)}`;
    document.getElementById('taxable-subtotal').textContent = `₱${taxableSubtotal.toFixed(2)}`;
    document.getElementById('tax').textContent = `₱${taxAmount.toFixed(2)}`;
    document.getElementById('total-amount').innerHTML = `₱${grandTotal.toFixed(2)}`;
}

// I-reset ang buong order
function clearOrder() {
    if (Object.keys(currentOrder).length === 0) return;
    if (confirm("Are you sure you want to clear the order?")) {
        currentOrder = {};
        document.getElementById('order-type').value = 'Dine In';
        document.getElementById('discount-type').value = 'None';
        document.getElementById('payment-method').value = 'Cash';
        const cashInput = document.getElementById('cash-tendered');
        if (cashInput) cashInput.value = '';
        updateOrderDisplay();
        toggleCashInput();
    }
}

// Ipakita o itago ang cash input base sa payment method
function toggleCashInput() {
    const paymentMethod = document.getElementById('payment-method').value;
    const cashInputGroup = document.getElementById('cash-input-group');
    const changeOutput = document.getElementById('change-due-output');
    
    if (cashInputGroup && changeOutput) {
        if (paymentMethod === 'Cash') {
            cashInputGroup.classList.remove('d-none');
            changeOutput.classList.remove('d-none');
        } else {
            cashInputGroup.classList.add('d-none');
            changeOutput.classList.add('d-none');
            document.getElementById('change-due').textContent = '₱0.00';
        }
    }
}

// I-submit ang data sa PHP (order.php)
function processPayment() {
    const totalAmountElem = document.getElementById('total-amount');
    const grandTotalText = totalAmountElem.textContent.replace(/[₱,]/g, '');
    const grandTotal = parseFloat(grandTotalText);
    
    if (grandTotal === 0) {
        alert("Please add items before processing payment.");
        return;
    }

    const subtotal = document.getElementById('subtotal').textContent.replace('₱', '');
    const discountType = document.getElementById('discount-type').value;
    const discountApplied = document.getElementById('discount-amount').textContent.replace('₱', '');
    const paymentMethod = document.getElementById('payment-method').value;
    const orderType = document.getElementById('order-type').value;
    const cashTendered = document.getElementById('cash-tendered').value || '0';
    const changeDue = document.getElementById('change-due').textContent.replace('₱', '');
    
    const orderNumber = "ORD-" + Math.floor(Math.random() * 9000 + 1000); //

    const printWindow = window.open('', '', 'height=600,width=400');
    printWindow.document.write('<html><head><title>Receipt</title>');
    printWindow.document.write('<style>');
    printWindow.document.write('body{font-family:"Courier New", Courier, monospace; width:300px; margin:auto; padding:10px; text-align:center;}');
    printWindow.document.write('.left{text-align:left;} .right{text-align:right;} .flex{display:flex; justify-content:space-between; margin: 2px 0;}');
    printWindow.document.write('hr{border-top: 1px dashed black;} .bold{font-weight:bold;}');
    printWindow.document.write('</style></head><body>');
    
    printWindow.document.write('<h2 style="margin-bottom:5px;">tuffees coffee shop</h2>');
    printWindow.document.write('<p style="font-size:12px; margin:0;">Shop no-2, Mayur Colony, Pune<br>Tel: 234579</p>');
    printWindow.document.write('<h3 style="margin: 10px 0;">' + orderType + '</h3>');
    printWindow.document.write('<p style="font-size:14px; margin:0;">Order #: ' + orderNumber + '</p>');
    printWindow.document.write('<hr>');
    printWindow.document.write('<div class="flex"><span>' + new Date().toLocaleDateString() + '</span><span>' + new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) + '</span></div>');
    printWindow.document.write('<hr>');

    printWindow.document.write('<div class="flex bold"><span>Item</span><span>Rate</span></div>');
    Object.values(currentOrder).forEach(item => {
        if (item.qty > 0) {
            printWindow.document.write('<div class="left" style="margin-top:5px;">' + item.name + ' x' + item.qty + '</div>');
            printWindow.document.write('<div class="right">' + (item.price * item.qty).toFixed(2) + '</div>');
        }
    });
    printWindow.document.write('<hr>');

    // Totals Section with Discount
    printWindow.document.write('<div class="flex"><span>Subtotal</span><span>' + subtotal + '</span></div>');
    
    // Ito ang hinihingi mo: Ipapakita lang ang discount kung hindi "None"
    if (discountType !== 'None') {
        printWindow.document.write('<div class="flex"><span>Discount (' + discountType + ')</span><span>-' + discountApplied + '</span></div>');
    }

    printWindow.document.write('<div class="flex bold" style="font-size:18px; margin-top:5px;"><span>Total</span><span>' + grandTotal.toFixed(2) + '</span></div>');
    printWindow.document.write('<hr>');

    printWindow.document.write('<div class="flex"><span>Payment Method:</span><span>' + paymentMethod + '</span></div>');
    if (paymentMethod === 'Cash') {
        printWindow.document.write('<div class="flex"><span>Cash</span><span>' + parseFloat(cashTendered).toFixed(2) + '</span></div>');
        printWindow.document.write('<div class="flex bold"><span>Change</span><span>' + changeDue + '</span></div>');
    }

    printWindow.document.write('<p style="margin-top:20px;">Thank You and Visit Again</p>');
    printWindow.document.write('</body></html>');
    
    printWindow.document.close();
    printWindow.print();

    // Ipagpatuloy ang pag-save sa database (order.php)
    const form = document.createElement('form'); 
    form.method = 'POST';
    form.action = 'order.php'; 
    form.style.display = 'none';

    const dataToSend = {
        'order_number': orderNumber,
        'order_type': orderType, 
        'payment_method': paymentMethod,
        'discount_type': discountType,
        'grand_total': grandTotal.toFixed(2), 
        'subtotal': subtotal,
        'discount_applied': discountApplied,
        'cash_tendered': cashTendered,
        'change_due': changeDue
    };

    for (const key in dataToSend) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key; 
        input.value = dataToSend[key];
        form.appendChild(input);
    }
    
    document.body.appendChild(form);
    form.submit(); 
}
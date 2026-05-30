/**
 * CafeFlow Front-end Application Core
 * Manages Auth, Cart, Navigation, and Admin CRUD / Logging
 */

// App State
const state = {
    user: null,
    cart: { items: [], total_price: 0 },
    activeCategory: 'all',
    activeView: 'menuView'
};

// API Endpoints
const API_AUTH = 'api/auth.php';
const API_MENU = 'api/menu.php';
const API_CART = 'api/cart.php';
const API_ORDERS = 'api/orders.php';
const API_ADMIN_PRODUCTS = 'api/admin_products.php';
const API_ADMIN_LOGS = 'api/admin_logs.php';

// DOM Elements
const elements = {
    logoBtn: document.getElementById('logoBtn'),
    customerNav: document.getElementById('customerNav'),
    adminNav: document.getElementById('adminNav'),
    ordersBtn: document.getElementById('ordersBtn'),
    
    userGreeting: document.getElementById('userGreeting'),
    openCartBtn: document.getElementById('openCartBtn'),
    cartBadge: document.getElementById('cartBadge'),
    loginBtn: document.getElementById('loginBtn'),
    logoutBtn: document.getElementById('logoutBtn'),
    
    // Views
    menuView: document.getElementById('menuView'),
    ordersView: document.getElementById('ordersView'),
    adminOrdersView: document.getElementById('adminOrdersView'),
    adminProductsView: document.getElementById('adminProductsView'),
    adminLogsView: document.getElementById('adminLogsView'),
    
    // Dynamic Grids / Tables
    menuGrid: document.getElementById('menuGrid'),
    customerOrdersList: document.getElementById('customerOrdersList'),
    adminOrdersTableBody: document.getElementById('adminOrdersTableBody'),
    adminProductsTableBody: document.getElementById('adminProductsTableBody'),
    adminLogsTableBody: document.getElementById('adminLogsTableBody'),
    
    // Cart Drawer
    cartDrawer: document.getElementById('cartDrawer'),
    closeCartBtn: document.getElementById('closeCartBtn'),
    drawerOverlay: document.getElementById('drawerOverlay'),
    cartItemsList: document.getElementById('cartItemsList'),
    cartTotalVal: document.getElementById('cartTotalVal'),
    checkoutBtn: document.getElementById('checkoutBtn'),
    
    // Auth Modal
    authModal: document.getElementById('authModal'),
    authModalTitle: document.getElementById('authModalTitle'),
    closeAuthBtn: document.getElementById('closeAuthBtn'),
    tabLoginBtn: document.getElementById('tabLoginBtn'),
    tabRegisterBtn: document.getElementById('tabRegisterBtn'),
    authForm: document.getElementById('authForm'),
    authUsername: document.getElementById('authUsername'),
    authPassword: document.getElementById('authPassword'),
    authSubmitBtn: document.getElementById('authSubmitBtn'),
    
    // Product CRUD Modal
    productModal: document.getElementById('productModal'),
    productModalTitle: document.getElementById('productModalTitle'),
    closeProductModalBtn: document.getElementById('closeProductModalBtn'),
    productForm: document.getElementById('productForm'),
    productModalId: document.getElementById('productModalId'),
    prodNameInput: document.getElementById('prodNameInput'),
    prodCategoryInput: document.getElementById('prodCategoryInput'),
    prodPriceInput: document.getElementById('prodPriceInput'),
    prodAvailableInput: document.getElementById('prodAvailableInput'),
    addNewProductBtn: document.getElementById('addNewProductBtn'),
    cancelProductFormBtn: document.getElementById('cancelProductFormBtn'),
    
    toastContainer: document.getElementById('toastContainer')
};

// --- INITIALIZATION ---
document.addEventListener('DOMContentLoaded', () => {
    initApp();
});

function initApp() {
    // Check initial authentication
    checkAuthStatus();
    
    // Fetch initial menu
    fetchMenu();

    // Setup Navigation Routing
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', (e) => {
            const view = e.currentTarget.getAttribute('data-view');
            switchView(view);
        });
    });
    
    elements.logoBtn.addEventListener('click', () => {
        if (state.user && state.user.role === 'admin') {
            switchView('adminOrdersView');
        } else {
            switchView('menuView');
        }
    });

    // Setup Category Tabs filtering
    document.querySelectorAll('.cat-tab').forEach(tab => {
        tab.addEventListener('click', (e) => {
            document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
            e.currentTarget.classList.add('active');
            state.activeCategory = e.currentTarget.getAttribute('data-category');
            fetchMenu();
        });
    });

    // Cart Drawer Handlers
    elements.openCartBtn.addEventListener('click', openCartDrawer);
    elements.closeCartBtn.addEventListener('click', closeCartDrawer);
    elements.drawerOverlay.addEventListener('click', closeCartDrawer);
    elements.checkoutBtn.addEventListener('click', handleCheckout);

    // Auth Modal Handlers
    elements.loginBtn.addEventListener('click', () => openAuthModal('login'));
    elements.closeAuthBtn.addEventListener('click', closeAuthModal);
    elements.tabLoginBtn.addEventListener('click', () => toggleAuthTab('login'));
    elements.tabRegisterBtn.addEventListener('click', () => toggleAuthTab('register'));
    elements.authForm.addEventListener('submit', handleAuthSubmit);
    elements.logoutBtn.addEventListener('click', handleLogout);

    // Product CRUD Modal Handlers
    elements.addNewProductBtn.addEventListener('click', () => openProductModal());
    elements.closeProductModalBtn.addEventListener('click', closeProductModal);
    elements.cancelProductFormBtn.addEventListener('click', closeProductModal);
    elements.productForm.addEventListener('submit', handleProductSubmit);
}

// --- VIEW ROUTER ---
function switchView(viewId) {
    document.querySelectorAll('.view-panel').forEach(panel => {
        panel.classList.remove('active');
    });
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('data-view') === viewId) {
            link.classList.add('active');
        }
    });
    
    const targetPanel = document.getElementById(viewId);
    if (targetPanel) {
        targetPanel.classList.add('active');
        state.activeView = viewId;
        
        // Trigger specific view loads
        if (viewId === 'menuView') fetchMenu();
        if (viewId === 'ordersView') fetchCustomerOrders();
        if (viewId === 'adminOrdersView') fetchAdminOrders();
        if (viewId === 'adminProductsView') fetchAdminProducts();
        if (viewId === 'adminLogsView') fetchAdminLogs();
    }
}

// --- TOAST NOTIFICATIONS ---
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    let iconClass = 'fa-circle-check';
    if (type === 'error') iconClass = 'fa-circle-xmark';
    
    toast.innerHTML = `
        <i class="fa-solid ${iconClass} toast-icon"></i>
        <span>${message}</span>
    `;
    
    elements.toastContainer.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'toastSlideOut 0.3s ease-in forwards';
        toast.addEventListener('animationend', () => {
            toast.remove();
        });
    }, 3000);
}

// --- AUTH & SESSION ---

async function checkAuthStatus() {
    try {
        const response = await fetch(`${API_AUTH}?action=status`);
        const result = await response.json();
        
        if (result.success && result.logged_in) {
            state.user = result.user;
            elements.userGreeting.textContent = state.user.username;
            elements.loginBtn.style.display = 'none';
            elements.logoutBtn.style.display = 'inline-block';
            
            if (state.user.role === 'admin') {
                // Admin Setup
                elements.adminNav.style.display = 'flex';
                elements.customerNav.style.display = 'none';
                elements.ordersBtn.style.display = 'none';
                elements.openCartBtn.style.display = 'none'; // Admins don't need cart
                elements.userGreeting.innerHTML = `<i class="fa-solid fa-user-shield"></i> [Admin] ${state.user.username}`;
                
                // Fallback default admin page if currently in client views
                if (state.activeView === 'menuView' || state.activeView === 'ordersView') {
                    switchView('adminOrdersView');
                } else {
                    switchView(state.activeView);
                }
            } else {
                // Customer Setup
                elements.adminNav.style.display = 'none';
                elements.customerNav.style.display = 'flex';
                elements.ordersBtn.style.display = 'inline-block';
                elements.openCartBtn.style.display = 'flex';
                elements.userGreeting.innerHTML = `<i class="fa-solid fa-user"></i> ${state.user.username}`;
                
                if (state.activeView.startsWith('admin')) {
                    switchView('menuView');
                } else {
                    switchView(state.activeView);
                }
                fetchCart();
            }
        } else {
            // Visitor Setup
            state.user = null;
            elements.userGreeting.textContent = 'Ziyaretçi';
            elements.loginBtn.style.display = 'inline-block';
            elements.logoutBtn.style.display = 'none';
            elements.adminNav.style.display = 'none';
            elements.customerNav.style.display = 'flex';
            elements.ordersBtn.style.display = 'none';
            elements.openCartBtn.style.display = 'flex';
            
            if (state.activeView.startsWith('admin') || state.activeView === 'ordersView') {
                switchView('menuView');
            } else {
                switchView(state.activeView);
            }
            fetchCart();
        }
    } catch (err) {
        console.error('Session check failed', err);
    }
}

function openAuthModal(mode = 'login') {
    elements.authForm.reset();
    toggleAuthTab(mode);
    elements.authModal.classList.add('show');
}

function closeAuthModal() {
    elements.authModal.classList.remove('show');
}

function toggleAuthTab(mode) {
    if (mode === 'login') {
        elements.authModalTitle.textContent = 'Hesabınıza Giriş Yapın';
        elements.tabLoginBtn.classList.add('active');
        elements.tabRegisterBtn.classList.remove('active');
        elements.authSubmitBtn.textContent = 'Giriş Yap';
        elements.authForm.setAttribute('data-mode', 'login');
    } else {
        elements.authModalTitle.textContent = 'Yeni Hesap Oluşturun';
        elements.tabLoginBtn.classList.remove('active');
        elements.tabRegisterBtn.classList.add('active');
        elements.authSubmitBtn.textContent = 'Kayıt Ol';
        elements.authForm.setAttribute('data-mode', 'register');
    }
}

async function handleAuthSubmit(e) {
    e.preventDefault();
    const mode = elements.authForm.getAttribute('data-mode');
    const username = elements.authUsername.value.trim();
    const password = elements.authPassword.value;
    
    if (username.length < 3 || password.length < 5) {
        showToast('Kullanıcı adı en az 3, şifre en az 5 karakter olmalıdır.', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${API_AUTH}?action=${mode}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(result.message, 'success');
            closeAuthModal();
            if (mode === 'login') {
                checkAuthStatus();
            } else {
                toggleAuthTab('login');
                elements.authUsername.value = username;
            }
        } else {
            showToast(result.message || 'Hata oluştu.', 'error');
        }
    } catch (err) {
        console.error('Auth request failed', err);
        showToast('Sunucu bağlantı hatası.', 'error');
    }
}

async function handleLogout() {
    try {
        const response = await fetch(`${API_AUTH}?action=logout`);
        const result = await response.json();
        if (result.success) {
            showToast('Başarıyla çıkış yapıldı.', 'success');
            checkAuthStatus();
        }
    } catch (err) {
        console.error('Logout request failed', err);
    }
}

// --- MENU RENDERING ---

async function fetchMenu() {
    try {
        const response = await fetch(API_MENU);
        const result = await response.json();
        
        if (result.success) {
            renderMenuGrid(result.data);
        }
    } catch (err) {
        console.error('Fetch menu failed', err);
        elements.menuGrid.innerHTML = '<div class="loader-box"><i class="fa-solid fa-triangle-exclamation"></i> Menü yüklenemedi.</div>';
    }
}

function renderMenuGrid(products) {
    elements.menuGrid.innerHTML = '';
    
    const filtered = state.activeCategory === 'all' 
        ? products 
        : products.filter(p => p.category === state.activeCategory);
        
    if (filtered.length === 0) {
        elements.menuGrid.innerHTML = '<div class="loader-box">Bu kategoride ürün bulunmuyor.</div>';
        return;
    }
    
    filtered.forEach(p => {
        const card = document.createElement('div');
        card.className = 'menu-card';
        
        // Category Icon Selection
        let iconClass = 'fa-mug-hot';
        if (p.category === 'Tatlılar') iconClass = 'fa-cookie-bite';
        if (p.category === 'Yiyecekler') iconClass = 'fa-hamburger';
        
        card.innerHTML = `
            <span class="card-category-badge">${escapeHTML(p.category)}</span>
            <div class="card-cat-icon"><i class="fa-solid ${iconClass}"></i></div>
            <div>
                <h4>${escapeHTML(p.name)}</h4>
            </div>
            <div class="card-footer-row">
                <span class="price">${parseFloat(p.price).toFixed(2)} ₺</span>
                <button class="add-to-cart-btn" onclick="handleAddToCart(${p.id})">
                    <i class="fa-solid fa-cart-plus"></i> Ekle
                </button>
            </div>
        `;
        elements.menuGrid.appendChild(card);
    });
}

// --- CART LOGIC ---

function openCartDrawer() {
    elements.cartDrawer.classList.add('open');
    elements.drawerOverlay.classList.add('show');
    fetchCart();
}

function closeCartDrawer() {
    elements.cartDrawer.classList.remove('open');
    elements.drawerOverlay.classList.remove('show');
}

async function fetchCart() {
    try {
        const response = await fetch(API_CART);
        const result = await response.json();
        
        if (result.success) {
            state.cart = result.data;
            renderCartItems();
        }
    } catch (err) {
        console.error('Fetch cart failed', err);
    }
}

function renderCartItems() {
    elements.cartItemsList.innerHTML = '';
    
    const itemCount = state.cart.items.reduce((acc, curr) => acc + curr.quantity, 0);
    elements.cartBadge.textContent = itemCount;
    elements.cartTotalVal.textContent = parseFloat(state.cart.total_price).toFixed(2) + ' ₺';
    
    if (state.cart.items.length === 0) {
        elements.cartItemsList.innerHTML = `
            <div class="table-empty" style="color: var(--text-muted); font-size: 0.85rem; padding: 4rem 0;">
                <i class="fa-solid fa-basket-shopping" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                Sepetiniz boş.
            </div>
        `;
        return;
    }
    
    state.cart.items.forEach(item => {
        const itemRow = document.createElement('div');
        itemRow.className = 'cart-item';
        itemRow.innerHTML = `
            <div class="cart-item-info">
                <span class="cart-item-name">${escapeHTML(item.name)}</span>
                <span class="cart-item-price">${item.price.toFixed(2)} ₺</span>
            </div>
            <div class="cart-item-actions">
                <button class="qty-btn" onclick="updateCartQty(${item.product_id}, ${item.quantity - 1})">-</button>
                <span class="qty-val">${item.quantity}</span>
                <button class="qty-btn" onclick="updateCartQty(${item.product_id}, ${item.quantity + 1})">+</button>
            </div>
        `;
        elements.cartItemsList.appendChild(itemRow);
    });
}

async function handleAddToCart(productId) {
    const existing = state.cart.items.find(i => i.product_id === productId);
    const qty = existing ? existing.quantity + 1 : 1;
    
    try {
        const response = await fetch(API_CART, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: qty })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('Ürün sepete eklendi.', 'success');
            fetchCart();
        } else {
            showToast(result.message || 'Ürün eklenemedi.', 'error');
        }
    } catch (err) {
        console.error('Add to cart failed', err);
    }
}

// Direct binding in window scope
window.handleAddToCart = handleAddToCart;

async function updateCartQty(productId, qty) {
    try {
        const response = await fetch(API_CART, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: qty })
        });
        const result = await response.json();
        
        if (result.success) {
            fetchCart();
        }
    } catch (err) {
        console.error('Update qty failed', err);
    }
}

window.updateCartQty = updateCartQty;

async function handleCheckout() {
    if (!state.user) {
        showToast('Sipariş vermek için lütfen önce giriş yapın.', 'error');
        openCartDrawer();
        openAuthModal('login');
        return;
    }
    
    try {
        const response = await fetch(API_ORDERS, {
            method: 'POST'
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('Siparişiniz başarıyla alındı! Afiyet olsun.', 'success');
            closeCartDrawer();
            switchView('ordersView');
        } else {
            showToast(result.message || 'Sipariş gönderilemedi.', 'error');
        }
    } catch (err) {
        console.error('Checkout failed', err);
        showToast('Sipariş gönderilirken hata oluştu.', 'error');
    }
}

// --- CUSTOMER ORDERS RENDERING ---

async function fetchCustomerOrders() {
    try {
        const response = await fetch(API_ORDERS);
        const result = await response.json();
        
        if (result.success) {
            renderCustomerOrders(result.data);
        }
    } catch (err) {
        console.error('Fetch customer orders failed', err);
    }
}

function renderCustomerOrders(orders) {
    elements.customerOrdersList.innerHTML = '';
    
    if (orders.length === 0) {
        elements.customerOrdersList.innerHTML = `
            <div class="loader-box">Henüz verdiğiniz bir sipariş bulunmuyor.</div>
        `;
        return;
    }
    
    orders.forEach(o => {
        const card = document.createElement('div');
        card.className = 'customer-order-card';
        
        let statusText = 'Beklemede';
        if (o.status === 'preparing') statusText = 'Hazırlanıyor';
        if (o.status === 'completed') statusText = 'Hazır / Sunuldu';
        if (o.status === 'cancelled') statusText = 'İptal Edildi';
        
        const dateObj = new Date(o.created_at);
        const formattedDate = dateObj.toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' });
        
        // Item detail chips
        let itemsHtml = '<ul class="order-detail-items">';
        o.items.forEach(item => {
            itemsHtml += `<li>${item.quantity} Adet ${escapeHTML(item.product_name)} (${parseFloat(item.price_at_order).toFixed(2)} ₺)</li>`;
        });
        itemsHtml += '</ul>';
        
        card.innerHTML = `
            <div class="order-card-header">
                <h4>Sipariş #${o.id}</h4>
                <span class="status-badge ${o.status}">${statusText}</span>
            </div>
            ${itemsHtml}
            <div class="order-card-footer">
                <span style="color: var(--text-muted);">${formattedDate}</span>
                <span class="order-card-total">${parseFloat(o.total_price).toFixed(2)} ₺</span>
            </div>
        `;
        elements.customerOrdersList.appendChild(card);
    });
}

// --- ADMIN ORDERS RENDERING ---

async function fetchAdminOrders() {
    try {
        const response = await fetch(API_ORDERS);
        const result = await response.json();
        
        if (result.success) {
            renderAdminOrdersTable(result.data);
        }
    } catch (err) {
        console.error('Fetch admin orders failed', err);
    }
}

function renderAdminOrdersTable(orders) {
    elements.adminOrdersTableBody.innerHTML = '';
    
    if (orders.length === 0) {
        elements.adminOrdersTableBody.innerHTML = `
            <tr><td colspan="6" class="text-center" style="padding: 3rem 0; color: var(--text-muted);">Sistemde sipariş bulunmuyor.</td></tr>
        `;
        return;
    }
    
    orders.forEach(o => {
        const row = document.createElement('tr');
        
        const dateObj = new Date(o.created_at);
        const formattedDate = dateObj.toLocaleDateString('tr-TR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
        
        // Item lists
        let itemsHtml = '<ul class="order-detail-items">';
        o.items.forEach(item => {
            itemsHtml += `<li>${item.quantity} x ${escapeHTML(item.product_name)}</li>`;
        });
        itemsHtml += '</ul>';
        
        row.innerHTML = `
            <td>#${o.id}</td>
            <td style="font-weight: 700;">${escapeHTML(o.username)}</td>
            <td>${itemsHtml}</td>
            <td>${formattedDate}</td>
            <td class="text-right" style="font-weight: 800; color: var(--primary);">${parseFloat(o.total_price).toFixed(2)} ₺</td>
            <td>
                <select class="status-select" onchange="updateOrderStatus(${o.id}, this.value)">
                    <option value="pending" ${o.status === 'pending' ? 'selected' : ''}>Beklemede</option>
                    <option value="preparing" ${o.status === 'preparing' ? 'selected' : ''}>Hazırlanıyor</option>
                    <option value="completed" ${o.status === 'completed' ? 'selected' : ''}>Tamamlandı</option>
                    <option value="cancelled" ${o.status === 'cancelled' ? 'selected' : ''}>İptal Et</option>
                </select>
            </td>
        `;
        elements.adminOrdersTableBody.appendChild(row);
    });
}

async function updateOrderStatus(orderId, newStatus) {
    try {
        const response = await fetch(`${API_ORDERS}?id=${orderId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: newStatus })
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(`Sipariş #${orderId} durumu güncellendi.`, 'success');
            fetchAdminOrders();
        } else {
            showToast(result.message || 'Güncelleme başarısız.', 'error');
            fetchAdminOrders();
        }
    } catch (err) {
        console.error('Update status failed', err);
        fetchAdminOrders();
    }
}

window.updateOrderStatus = updateOrderStatus;

// --- ADMIN PRODUCTS CRUD ---

async function fetchAdminProducts() {
    try {
        const response = await fetch(API_ADMIN_PRODUCTS);
        const result = await response.json();
        if (result.success) {
            renderAdminProductsTable(result.data);
        }
    } catch (err) {
        console.error('Fetch admin products failed', err);
    }
}

function renderAdminProductsTable(products) {
    elements.adminProductsTableBody.innerHTML = '';
    
    if (products.length === 0) {
        elements.adminProductsTableBody.innerHTML = `
            <tr><td colspan="5" class="text-center" style="padding: 3rem 0; color: var(--text-muted);">Menüde henüz ürün yok.</td></tr>
        `;
        return;
    }
    
    products.forEach(p => {
        const row = document.createElement('tr');
        const availBadge = p.is_available 
            ? '<span class="status-badge completed">Stokta Var</span>' 
            : '<span class="status-badge cancelled">Tükendi</span>';
            
        row.innerHTML = `
            <td style="font-weight: 700; color: var(--text-primary);">${escapeHTML(p.name)}</td>
            <td>${escapeHTML(p.category)}</td>
            <td class="text-right" style="font-weight: 700;">${parseFloat(p.price).toFixed(2)} ₺</td>
            <td>${availBadge}</td>
            <td>
                <button class="action-icon-btn edit" onclick="openEditProductModal(${p.id}, '${escapeJS(p.name)}', '${escapeJS(p.category)}', ${p.price}, ${p.is_available})" title="Düzenle">
                    <i class="fa-solid fa-pen-to-square"></i>
                </button>
                <button class="action-icon-btn delete" onclick="deleteProduct(${p.id})" title="Sil">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        `;
        elements.adminProductsTableBody.appendChild(row);
    });
}

function openProductModal(id = '', name = '', category = 'Kahveler', price = '', isAvailable = 1) {
    elements.productForm.reset();
    
    if (id) {
        elements.productModalTitle.textContent = 'Ürün Düzenle';
        elements.productModalId.value = id;
        elements.prodNameInput.value = name;
        elements.prodCategoryInput.value = category;
        elements.prodPriceInput.value = price;
        elements.prodAvailableInput.checked = !!isAvailable;
    } else {
        elements.productModalTitle.textContent = 'Yeni Ürün Ekle';
        elements.productModalId.value = '';
        elements.prodCategoryInput.value = 'Kahveler';
        elements.prodAvailableInput.checked = true;
    }
    
    elements.productModal.classList.add('show');
}

function openEditProductModal(id, name, category, price, isAvailable) {
    openProductModal(id, name, category, price, isAvailable);
}

window.openEditProductModal = openEditProductModal;

function closeProductModal() {
    elements.productModal.classList.remove('show');
}

async function handleProductSubmit(e) {
    e.preventDefault();
    
    const id = elements.productModalId.value;
    const name = elements.prodNameInput.value.trim();
    const category = elements.prodCategoryInput.value;
    const price = parseFloat(elements.prodPriceInput.value);
    const is_available = elements.prodAvailableInput.checked ? 1 : 0;
    
    if (isNaN(price) || price <= 0) {
        showToast('Geçerli bir fiyat girin.', 'error');
        return;
    }
    
    const payload = { name, category, price, is_available };
    const isEdit = !!id;
    
    try {
        const url = isEdit ? `${API_ADMIN_PRODUCTS}?id=${id}` : API_ADMIN_PRODUCTS;
        const method = isEdit ? 'PUT' : 'POST';
        
        const response = await fetch(url, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        
        if (result.success) {
            showToast(isEdit ? 'Ürün güncellendi.' : 'Ürün başarıyla eklendi.', 'success');
            closeProductModal();
            fetchAdminProducts();
        } else {
            showToast(result.message || 'Ürün kaydedilemedi.', 'error');
        }
    } catch (err) {
        console.error('Product save failed', err);
    }
}

async function deleteProduct(id) {
    if (!confirm('Bu ürünü menüden silmek istediğinize emin misiniz? Bu işlem geri alınamaz.')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_ADMIN_PRODUCTS}?id=${id}`, {
            method: 'DELETE'
        });
        const result = await response.json();
        
        if (result.success) {
            showToast('Ürün silindi.', 'success');
            fetchAdminProducts();
        } else {
            showToast(result.message || 'Ürün silinemedi.', 'error');
        }
    } catch (err) {
        console.error('Delete product failed', err);
    }
}

window.deleteProduct = deleteProduct;

// --- ADMIN AUDIT LOGS ---

async function fetchAdminLogs() {
    try {
        const response = await fetch(API_ADMIN_LOGS);
        const result = await response.json();
        if (result.success) {
            renderAdminLogsTable(result.data);
        }
    } catch (err) {
        console.error('Fetch logs failed', err);
    }
}

function renderAdminLogsTable(logs) {
    elements.adminLogsTableBody.innerHTML = '';
    
    if (logs.length === 0) {
        elements.adminLogsTableBody.innerHTML = `
            <tr><td colspan="5" class="text-center" style="padding: 3rem 0; color: var(--text-muted);">Henüz bir sistem logu kaydı yok.</td></tr>
        `;
        return;
    }
    
    logs.forEach(l => {
        const row = document.createElement('tr');
        
        const dateObj = new Date(l.created_at);
        const formattedDate = dateObj.toLocaleDateString('tr-TR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' });
        
        row.innerHTML = `
            <td class="log-time">${formattedDate}</td>
            <td style="font-weight: 700;">${escapeHTML(l.username)}</td>
            <td class="log-action">${escapeHTML(l.action)}</td>
            <td style="color: var(--text-primary); font-family: sans-serif; font-size: 0.85rem;">${escapeHTML(l.details)}</td>
            <td style="color: var(--text-muted);">${escapeHTML(l.ip_address)}</td>
        `;
        elements.adminLogsTableBody.appendChild(row);
    });
}

// --- UTILITIES ---

function escapeHTML(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escapeJS(str) {
    return str
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"')
        .replace(/\n/g, '\\n')
        .replace(/\r/g, '\\r');
}

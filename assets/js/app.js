// CekGadget Static Database & Session Manager (LocalStorage)

const DEFAULT_PRODUCTS = [
    {
        id: 1,
        name: 'iPhone 16 Pro Max - 256GB',
        series: 'iPhone 16 Series',
        storage: '256GB',
        color: 'Desert Titanium',
        condition_status: 'Bekas (Like New)',
        price_numeric: 20000000,
        price: 'Rp 20.000.000',
        image: 'https://images.unsplash.com/photo-1533228100845-08145b01de14?auto=format&fit=crop&w=600&q=80',
        badge: 'New',
        stock: 3
    },
    {
        id: 2,
        name: 'iPhone 15 Pro Max - 512GB',
        series: 'iPhone 15 Series',
        storage: '512GB',
        color: 'Natural Titanium',
        condition_status: 'Baru (BNIB)',
        price_numeric: 19999000,
        price: 'Rp 19.999.000',
        image: 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?auto=format&fit=crop&w=600&q=80',
        badge: 'Hot',
        stock: 5
    },
    {
        id: 3,
        name: 'iPhone 14 Pro Max - 256GB',
        series: 'iPhone 14 Series',
        storage: '256GB',
        color: 'Deep Purple',
        condition_status: 'Bekas (Mulus 99%)',
        price_numeric: 17500000,
        price: 'Rp 17.500.000',
        image: 'https://images.unsplash.com/photo-1592899677974-c46414c75f0a?auto=format&fit=crop&w=600&q=80',
        badge: 'Hot',
        stock: 2
    },
    {
        id: 4,
        name: 'iPhone 15 Pro - 128GB',
        series: 'iPhone 15 Series',
        storage: '128GB',
        color: 'Blue Titanium',
        condition_status: 'Bekas (Mulus 95%)',
        price_numeric: 15500000,
        price: 'Rp 15.500.000',
        image: 'https://images.unsplash.com/photo-1605787020600-b9ebd5df1d07?auto=format&fit=crop&w=600&q=80',
        badge: 'Best Buy',
        stock: 4
    },
    {
        id: 5,
        name: 'iPhone 14 Plus - 128GB',
        series: 'iPhone 14 Series',
        storage: '128GB',
        color: 'Starlight',
        condition_status: 'Bekas (Mulus 97%)',
        price_numeric: 12800000,
        price: 'Rp 12.800.000',
        image: 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?auto=format&fit=crop&w=600&q=80',
        badge: null,
        stock: 1
    },
    {
        id: 6,
        name: 'iPhone 13 Pro Max - 256GB',
        series: 'iPhone 13 Series',
        storage: '256GB',
        color: 'Sierra Blue',
        condition_status: 'Bekas (Mulus 98%)',
        price_numeric: 12500000,
        price: 'Rp 12.500.000',
        image: 'https://images.unsplash.com/photo-1523206489230-c012c64b2b48?auto=format&fit=crop&w=600&q=80',
        badge: 'Promo',
        stock: 3
    },
    {
        id: 7,
        name: 'iPhone 13 - 128GB',
        series: 'iPhone 13 Series',
        storage: '128GB',
        color: 'Pink',
        condition_status: 'Bekas (Mulus 96%)',
        price_numeric: 9500000,
        price: 'Rp 9.500.000',
        image: 'https://images.unsplash.com/photo-1580910051074-3eb694886505?auto=format&fit=crop&w=600&q=80',
        badge: null,
        stock: 6
    },
    {
        id: 8,
        name: 'iPhone 14 - 128GB',
        series: 'iPhone 14 Series',
        storage: '128GB',
        color: 'Midnight',
        condition_status: 'Bekas (Mulus 99%)',
        price_numeric: 11000000,
        price: 'Rp 11.000.000',
        image: 'https://images.unsplash.com/photo-1573148195900-7845dcb9b127?auto=format&fit=crop&w=600&q=80',
        badge: null,
        stock: 2
    }
];

const DEFAULT_USERS = [
    {
        id: 1,
        name: 'User Demo CekGadget',
        email: 'user@example.com',
        password: 'password123',
        created_at: new Date('2026-05-01').toISOString()
    }
];

// Initialize Database
function initDB() {
    if (!localStorage.getItem('cekgadget_products')) {
        localStorage.setItem('cekgadget_products', JSON.stringify(DEFAULT_PRODUCTS));
    }
    if (!localStorage.getItem('cekgadget_users')) {
        localStorage.setItem('cekgadget_users', JSON.stringify(DEFAULT_USERS));
    }
    if (!localStorage.getItem('cekgadget_submissions')) {
        localStorage.setItem('cekgadget_submissions', JSON.stringify([]));
    }
}

// Session Helpers (Converted to persistent Guest Profile)
function getCurrentUser() {
    let guestJson = localStorage.getItem('cekgadget_guest_profile');
    if (!guestJson) {
        const defaultGuest = {
            id: 1,
            name: 'Pengunjung CekGadget',
            email: 'pengunjung@cekgadget.id',
            created_at: new Date().toISOString()
        };
        localStorage.setItem('cekgadget_guest_profile', JSON.stringify(defaultGuest));
        guestJson = JSON.stringify(defaultGuest);
    }
    return JSON.parse(guestJson);
}

function setCurrentUser(user) {
    if (user) {
        localStorage.setItem('cekgadget_guest_profile', JSON.stringify(user));
    }
}

function logout() {
    // Reset guest profile to default
    localStorage.removeItem('cekgadget_guest_profile');
    window.location.href = 'index.html';
}

function adminLogout() {
    localStorage.removeItem('cekgadget_admin_logged_in');
    window.location.href = 'index.html';
}

// Global initialization
initDB();

// Navbar rendering helper
document.addEventListener('DOMContentLoaded', () => {
    updateNavbar();
});

function updateNavbar() {
    const navContainer = document.querySelector('.nav-container');
    if (!navContainer) return;
    
    // Find nav links list to make sure URLs are updated from index.php to index.html etc
    const navLinks = navContainer.querySelectorAll('.nav-links a');
    navLinks.forEach(link => {
        let href = link.getAttribute('href');
        if (href) {
            href = href.replace(/\.php/g, '.html');
            link.setAttribute('href', href);
        }
    });

    // Handle logo link as well
    const logoLink = navContainer.querySelector('.logo');
    if (logoLink) {
        let href = logoLink.getAttribute('href');
        if (href && href.includes('index.php')) {
            logoLink.setAttribute('href', href.replace('index.php', 'index.html'));
        }
    }

    const ulNavLinks = navContainer.querySelector('.nav-links');
    
    // Dynamic navigation item for Admin
    if (ulNavLinks) {
        // Remove existing dynamic links to prevent duplication
        const existingDynamicLink = ulNavLinks.querySelector('.dynamic-nav-item');
        if (existingDynamicLink) {
            existingDynamicLink.remove();
        }

        // Render admin panel link if admin is logged in
        const existingAdminLink = ulNavLinks.querySelector('.admin-nav-item');
        if (existingAdminLink) {
            existingAdminLink.remove();
        }
        if (localStorage.getItem('cekgadget_admin_logged_in') === 'true') {
            const adminLi = document.createElement('li');
            adminLi.className = 'admin-nav-item';
            adminLi.innerHTML = `<a href="admin.html" style="color: var(--primary-color); font-weight: bold;"><i class="fa-solid fa-user-shield" style="margin-right: 5px;"></i> Admin Panel</a>`;
            ulNavLinks.appendChild(adminLi);
        }
    }
    
    // Remove existing profile/login button area if any
    const existingMenu = navContainer.querySelector('.user-profile-menu, .btn-primary');
    if (existingMenu) {
        existingMenu.remove();
    }

    // Render corresponding user dropdown (Admin only)
    if (localStorage.getItem('cekgadget_admin_logged_in') === 'true') {
        const adminMenu = document.createElement('div');
        adminMenu.className = 'user-profile-menu';
        adminMenu.innerHTML = `
            <div class="dropdown">
                <button class="btn btn-outline btn-sm dropdown-toggle" onclick="toggleDropdown()" style="border-color: var(--primary-color); color: var(--primary-color);">
                    <i class="fa-solid fa-user-shield"></i> Admin <i class="fa-solid fa-chevron-down" style="font-size: 0.75rem; margin-left: 5px;"></i>
                </button>
                <div id="userDropdown" class="dropdown-menu glass">
                    <a href="admin.html"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                    <a href="#" onclick="adminLogout(); event.preventDefault();"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
                </div>
            </div>
        `;
        navContainer.appendChild(adminMenu);
    }
}

// Utility Helpers
function escapeHTML(str) {
    if (!str) return '';
    return str.replace(/[&<>'"]/g, 
        tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag)
    );
}

function toggleDropdown() {
    const dropdown = document.getElementById("userDropdown");
    if (dropdown) {
        dropdown.classList.toggle("show");
    }
}

// Close dropdown on click outside
window.onclick = function(event) {
    if (!event.target.matches('.dropdown-toggle') && !event.target.closest('.dropdown-toggle')) {
        const dropdowns = document.getElementsByClassName("dropdown-menu");
        for (let i = 0; i < dropdowns.length; i++) {
            const openDropdown = dropdowns[i];
            if (openDropdown.classList.contains('show')) {
                openDropdown.classList.remove('show');
            }
        }
    }
}

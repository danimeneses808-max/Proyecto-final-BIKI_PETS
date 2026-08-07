/**
 * BIKI-PETS - JavaScript Interactivo
 * Archivo completo de funcionalidades
 * Autor: Desarrollo Web
 * Fecha: 2026
 */

// ============================================
// INICIALIZACIÓN Y UTILIDADES
// ============================================

document.addEventListener('DOMContentLoaded', () => {
    initNavbar();
    initLoginModal();
    initButtons();
    initSmoothScroll();
    initCartFunctionality();
    console.log('✅ BIKI-PETS cargado correctamente');
});

// ============================================
// NAVBAR INTERACTIVO
// ============================================

function initNavbar() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    const navLinks = document.querySelectorAll('.nav-link');

    // Toggle menú móvil
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            console.log('🔄 Menú móvil toggled');
        });
    }

    // Cerrar menú al hacer click en link
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('active');
            updateActiveLink(link);
        });
    });

    // Actualizar navbar al hacer scroll
    window.addEventListener('scroll', () => {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.style.boxShadow = '0 10px 15px -3px rgba(0, 0, 0, 0.1)';
        } else {
            navbar.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
        }
    });
}

function updateActiveLink(clickedLink) {
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    clickedLink.classList.add('active');
}

// ============================================
// LOGIN MODAL
// ============================================

function initLoginModal() {
    const loginModal = document.getElementById('loginModal');
    const closeBtn = document.querySelector('.close-btn');
    const loginForm = document.querySelector('.login-form');

    // Abrir modal desde el header
    const userButtons = document.querySelectorAll('.action-btn');
    userButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (btn.innerHTML.includes('fa-user')) {
                loginModal.classList.add('active');
                console.log('📋 Modal login abierto');
            }
        });
    });

    // Cerrar modal
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            loginModal.classList.remove('active');
        });
    }

    // Cerrar al hacer click fuera del modal
    loginModal.addEventListener('click', (e) => {
        if (e.target === loginModal) {
            loginModal.classList.remove('active');
        }
    });

    // Manejar envío del formulario
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            console.log('✅ Intento de login con:', email);
            
            // Simulación de login exitoso
            showNotification('¡Bienvenido! Login exitoso', 'success');
            loginModal.classList.remove('active');
            loginForm.reset();
        });
    }
}

// ============================================
// BOTONES Y ACCIONES
// ============================================

function initButtons() {
    // Botones "Agregar al carrito"
    const addToCartButtons = document.querySelectorAll('.btn-add');
    addToCartButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const productCard = btn.closest('.product-card');
            const productName = productCard.querySelector('.product-info h3').textContent;
            const price = productCard.querySelector('.price').textContent;
            
            addToCart(productName, price);
            showNotification(`✅ "${productName}" agregado al carrito`, 'success');
        });
    });

    // Botones de favoritos (wishlist)
    const wishlistButtons = document.querySelectorAll('.wishlist-btn');
    wishlistButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            btn.classList.toggle('active');
            btn.querySelector('i').classList.toggle('fas');
            btn.querySelector('i').classList.toggle('far');
            
            const productCard = btn.closest('.product-card');
            const productName = productCard.querySelector('.product-info h3').textContent;
            const isActive = btn.classList.contains('active');
            
            if (isActive) {
                showNotification(`❤️ "${productName}" agregado a favoritos`, 'info');
            } else {
                showNotification(`"${productName}" eliminado de favoritos`, 'info');
            }
        });
    });

    // Botón de carrito en navbar
    const cartBtn = document.querySelector('.cart-btn');
    if (cartBtn) {
        cartBtn.addEventListener('click', () => {
            viewCart();
        });
    }

    // Botones principales CTA
    const ctaButtons = document.querySelectorAll('.btn-primary, .btn-secondary');
    ctaButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const href = this.getAttribute('href');
            if (href && href !== '#') {
                // Si tiene href, navegar
                window.location.href = href;
            }
        });
    });
}

// ============================================
// CARRITO DE COMPRAS
// ============================================

let cart = [];

function initCartFunctionality() {
    // Cargar carrito del localStorage
    const savedCart = localStorage.getItem('bikipets_cart');
    if (savedCart) {
        cart = JSON.parse(savedCart);
        updateCartBadge();
    }
}

function addToCart(productName, price) {
    const item = {
        id: Date.now(),
        name: productName,
        price: price,
        quantity: 1
    };
    
    cart.push(item);
    saveCart();
    updateCartBadge();
    console.log('🛒 Carrito actualizado:', cart);
}

function removeFromCart(itemId) {
    cart = cart.filter(item => item.id !== itemId);
    saveCart();
    updateCartBadge();
}

function saveCart() {
    localStorage.setItem('bikipets_cart', JSON.stringify(cart));
}

function updateCartBadge() {
    const cartBadge = document.querySelector('.cart-badge');
    if (cartBadge) {
        cartBadge.textContent = cart.length;
    }
}

function viewCart() {
    if (cart.length === 0) {
        showNotification('Tu carrito está vacío', 'warning');
        return;
    }
    
    let cartHTML = 'Artículos en el carrito:\n\n';
    cart.forEach((item, index) => {
        cartHTML += `${index + 1}. ${item.name} - ${item.price}\n`;
    });
    
    alert(cartHTML);
}

// ============================================
// NOTIFICACIONES
// ============================================

function showNotification(message, type = 'info') {
    // Crear elemento de notificación
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    
    // Estilos inline para notificación
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${getNotificationColor(type)};
        color: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        z-index: 9999;
        animation: slideInRight 0.3s ease;
        max-width: 300px;
        word-wrap: break-word;
    `;
    
    document.body.appendChild(notification);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        notification.style.animation = 'slideInLeft 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function getNotificationColor(type) {
    const colors = {
        'success': '#51CF66',
        'error': '#E63946',
        'warning': '#FFD93D',
        'info': '#6B5CF6'
    };
    return colors[type] || colors['info'];
}

// ============================================
// SMOOTH SCROLL
// ============================================

function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            // No aplicar a links vacíos o sin ID
            if (href === '#' || href === '#0') return;
            
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// ============================================
// NEWSLETTER
// ============================================

const newsletterForm = document.querySelector('.newsletter-form');
if (newsletterForm) {
    newsletterForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const email = newsletterForm.querySelector('input[type="email"]').value;
        
        // Validar email
        if (isValidEmail(email)) {
            showNotification(`✅ ¡Gracias! Te has suscrito con ${email}`, 'success');
            newsletterForm.reset();
            console.log('📧 Email suscrito:', email);
        } else {
            showNotification('Por favor ingresa un email válido', 'error');
        }
    });
}

// ============================================
// VALIDACIONES
// ============================================

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// ============================================
// ANIMACIONES ON SCROLL
// ============================================

function observeElements() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    // Observar todos los elementos con clase observar
    document.querySelectorAll('.product-card, .testimonial-card, .category-card').forEach(el => {
        observer.observe(el);
    });
}

window.addEventListener('load', observeElements);

// ============================================
// FUNCIONALIDADES AVANZADAS
// ============================================

// Búsqueda rápida
const searchBtn = document.querySelector('.search-btn');
if (searchBtn) {
    searchBtn.addEventListener('click', () => {
        const query = prompt('¿Qué estás buscando en BIKI-PETS?');
        if (query) {
            showNotification(`🔍 Buscando: "${query}"`, 'info');
            console.log('🔍 Búsqueda:', query);
        }
    });
}

// Contador de elementos
function logStats() {
    const products = document.querySelectorAll('.product-card').length;
    const categories = document.querySelectorAll('.category-card').length;
    const testimonials = document.querySelectorAll('.testimonial-card').length;
    
    console.log(`
    ========== ESTADÍSTICAS BIKI-PETS ==========
    👥 Productos mostrados: ${products}
    🏷️ Categorías: ${categories}
    ⭐ Testimonios: ${testimonials}
    🛒 Artículos en carrito: ${cart.length}
    ==========================================
    `);
}

// Llamar estadísticas al cargar
window.addEventListener('load', logStats);

// ============================================
// DEBUG Y MODO DESARROLLO
// ============================================

window.bikipetsDebug = {
    getCart: () => cart,
    clearCart: () => {
        cart = [];
        saveCart();
        updateCartBadge();
        console.log('🗑️ Carrito limpiado');
    },
    getStats: logStats,
    version: '1.0.0'
};

console.log('%c🐾 BIKI-PETS v1.0.0', 'font-size: 20px; color: #6B5CF6; font-weight: bold;');
console.log('💡 Usa window.bikipetsDebug para acceder a funciones de debug');

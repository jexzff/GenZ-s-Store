// Cart functionality
let cart = [];
let cartCount = 0;
let cartTotal = 0;

const navbar = document.getElementById("navbar");

window.addEventListener("scroll", () => {
  if (window.scrollY > 50) {
    navbar.classList.add("navbar-scrolled");
  } else {
    navbar.classList.remove("navbar-scrolled");
  }
});

// Mobile menu toggle
document.getElementById('mobile-menu-btn').addEventListener('click', function() {
    const mobileMenu = document.getElementById('mobile-menu');
    const menuButton = this;
    
    if (mobileMenu.classList.contains('hidden')) {
        mobileMenu.classList.remove('hidden');
        setTimeout(() => mobileMenu.classList.add('show'), 10);
        menuButton.innerHTML = '✕';
    } else {
        mobileMenu.classList.remove('show');
        setTimeout(() => mobileMenu.classList.add('hidden'), 300);
        menuButton.innerHTML = '☰';
    }
});

// Close mobile menu when clicking on links
document.querySelectorAll('#mobile-menu a').forEach(link => {
    link.addEventListener('click', function() {
        const mobileMenu = document.getElementById('mobile-menu');
        const menuButton = document.getElementById('mobile-menu-btn');
        
        mobileMenu.classList.remove('show');
        setTimeout(() => mobileMenu.classList.add('hidden'), 300);
        menuButton.innerHTML = '☰';
    });
});

// Add to cart functionality
document.querySelectorAll('.add-to-cart').forEach(button => {
    button.addEventListener('click', function() {
        const name = this.getAttribute('data-name');
        const price = parseFloat(this.getAttribute('data-price'));
        
        const existingItem = cart.find(item => item.name === name);
        if (existingItem) {
            existingItem.quantity += 1;
            showNotification(`${name}`, `Quantity updated! Now ${existingItem.quantity} in cart`);
        } else {
            cart.push({ name, price, quantity: 1 });
            showNotification(`${name}`, `Successfully added to your cart!`);
        }
        
        updateCart();
        
        // Visual feedback on button
        this.innerHTML = '✓ Added!';
        this.classList.remove('btn-primary');
        this.classList.add('btn-success');
        this.disabled = true;
        
        setTimeout(() => {
            this.innerHTML = 'Add to Cart';
            this.classList.remove('btn-success');
            this.classList.add('btn-primary');
            this.disabled = false;
        }, 1500);
        
        // Cart button pulse effect
        const cartBtn = document.getElementById('cart-btn');
        cartBtn.classList.add('cart-pulse');
        setTimeout(() => {
            cartBtn.classList.remove('cart-pulse');
        }, 600);
    });
});

// Update cart display
function updateCart() {
    cartCount = cart.reduce((total, item) => total + item.quantity, 0);
    cartTotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);

    document.getElementById('cart-count').textContent = cartCount;
    document.getElementById('total-price').textContent = `Total: $${cartTotal.toFixed(2)}`;

    const cartItemsContainer = document.getElementById('cart-items');
    cartItemsContainer.innerHTML = '';

    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<li class="text-gray-500">Your cart is empty</li>';
    } else {
        cart.forEach((item, index) => {
            const li = document.createElement('li');
            li.className = 'flex justify-between items-center mb-2 p-2 bg-gray-50 rounded';
            li.innerHTML = `
                <span>${item.name} (x${item.quantity})</span>
                <div>
                    <span class="font-semibold">$${(item.price * item.quantity).toFixed(2)}</span>
                    <button onclick="removeFromCart(${index})" class="ml-2 text-red-500 hover:text-red-700">×</button>
                </div>
            `;
            cartItemsContainer.appendChild(li);
        });
    }

    // Update sidebar cart
    updateSidebarCart();
}

// Update sidebar cart display
function updateSidebarCart() {
    const sidebarCartItems = document.getElementById('sidebar-cart-items');
    const sidebarTotalPrice = document.getElementById('sidebar-total-price');

    sidebarCartItems.innerHTML = '';

    if (cart.length === 0) {
        sidebarCartItems.innerHTML = '<p class="text-gray-500">Your cart is empty</p>';
    } else {
        cart.forEach((item, index) => {
            const p = document.createElement('p');
            p.className = 'flex justify-between items-center mb-2 text-sm';
            p.innerHTML = `
                <span>${item.name} (x${item.quantity})</span>
                <span class="font-semibold">$${(item.price * item.quantity).toFixed(2)}</span>
            `;
            sidebarCartItems.appendChild(p);
        });
    }

    sidebarTotalPrice.textContent = `$${cartTotal.toFixed(2)}`;
}

// Remove item from cart
function removeFromCart(index) {
    const removedItem = cart[index];
    cart.splice(index, 1);
    updateCart();
    
    // Show notification for removed item
    showNotification(`${removedItem.name}`, `Removed from cart`);
}

// Notification functions
function showNotification(productName, message) {
    const notification = document.getElementById('notification');
    const messageElement = document.getElementById('notification-message');
    
    messageElement.textContent = message;
    
    // Show notification
    notification.classList.add('show');
    
    // Auto hide after 4 seconds
    setTimeout(() => {
        hideNotification();
    }, 4000);
    
    // Play a subtle sound effect (optional)
    playNotificationSound();
}

function hideNotification() {
    const notification = document.getElementById('notification');
    notification.classList.remove('show');
    notification.classList.add('hide');
    
    setTimeout(() => {
        notification.classList.remove('hide');
    }, 400);
}

function playNotificationSound() {
    // Create a subtle audio feedback
    try {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
        oscillator.frequency.setValueAtTime(1000, audioContext.currentTime + 0.1);
        
        gainNode.gain.setValueAtTime(0, audioContext.currentTime);
        gainNode.gain.linearRampToValueAtTime(0.1, audioContext.currentTime + 0.01);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
        
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.2);
    } catch (e) {
        // Silent fail if audio context is not supported
        console.log('Audio notification not supported');
    }
}

// Cart modal functionality
document.getElementById('cart-btn').addEventListener('click', function() {
    document.getElementById('cart-modal').classList.remove('hidden');
});

document.getElementById('close-cart-btn').addEventListener('click', function() {
    document.getElementById('cart-modal').classList.add('hidden');
});

// Close cart modal when clicking outside
document.getElementById('cart-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.add('hidden');
    }
});

// Comment form functionality
document.getElementById('comment-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const name = document.getElementById('comment-name').value.trim();
    const text = document.getElementById('comment-text').value.trim();
    
    if (name && text) {
        const commentsDisplay = document.getElementById('comments-display');
        const commentDiv = document.createElement('div');
        commentDiv.className = 'bg-white p-4 rounded-lg shadow mb-4 opacity-0 transform translate-y-4';
        commentDiv.innerHTML = `
            <div class="font-semibold text-gray-800">${escapeHtml(name)}</div>
            <div class="text-gray-600 text-sm mb-2">Just now</div>
            <div class="text-gray-700">${escapeHtml(text)}</div>
        `;
        
        commentsDisplay.insertBefore(commentDiv, commentsDisplay.firstChild);
        
        // Animate the new comment
        setTimeout(() => {
            commentDiv.classList.remove('opacity-0', 'translate-y-4');
            commentDiv.classList.add('opacity-100', 'translate-y-0');
        }, 10);
        
        // Reset form
        document.getElementById('comment-name').value = '';
        document.getElementById('comment-text').value = '';
        
        // Show success message
        const button = this.querySelector('button[type="submit"]');
        const originalText = button.textContent;
        button.textContent = '✓ Comment Added!';
        button.classList.remove('bg-blue-500', 'hover:bg-blue-600');
        button.classList.add('bg-green-500', 'hover:bg-green-600');
        button.disabled = true;
        
        setTimeout(() => {
            button.textContent = originalText;
            button.classList.remove('bg-green-500', 'hover:bg-green-600');
            button.classList.add('bg-blue-500', 'hover:bg-blue-600');
            button.disabled = false;
        }, 2000);
    }
});

// Utility function to escape HTML
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Smooth scrolling for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Initialize cart on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCart();
    
    // Add loading animation to images
    const images = document.querySelectorAll('.card img');
    images.forEach(img => {
        img.addEventListener('load', function() {
            this.classList.add('loaded');
        });
    });
    
    // Add intersection observer for fade-in animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    document.querySelectorAll('.card, .fade-in').forEach(el => {
        observer.observe(el);
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // ESC to close modals
    if (e.key === 'Escape') {
        const cartModal = document.getElementById('cart-modal');
        if (!cartModal.classList.contains('hidden')) {
            cartModal.classList.add('hidden');
        }
        hideNotification();
    }
    
    // Ctrl/Cmd + K to focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('input[placeholder="Search products..."]');
        if (searchInput) {
            searchInput.focus();
        }
    }
});

// Search functionality (basic)
const searchInput = document.querySelector('input[placeholder="Search products..."]');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const productCards = document.querySelectorAll('.card');
        
        productCards.forEach(card => {
            const title = card.querySelector('.card-title').textContent.toLowerCase();
            const cardContainer = card.closest('.col');
            
            if (title.includes(searchTerm)) {
                cardContainer.style.display = 'block';
                card.style.opacity = '1';
            } else {
                if (searchTerm === '') {
                    cardContainer.style.display = 'block';
                    card.style.opacity = '1';
                } else {
                    cardContainer.style.display = 'none';
                    card.style.opacity = '0.5';
                }
            }
        });
    });
}

// Performance optimization: Lazy loading for images
if ('loading' in HTMLImageElement.prototype) {
    const images = document.querySelectorAll('img[data-src]');
    images.forEach(img => {
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
    });
} else {
    // Fallback for browsers that don't support lazy loading
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js';
    document.body.appendChild(script);
}
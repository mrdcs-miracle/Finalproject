// ===== Mobile Menu Toggle =====
let menu = document.querySelector('#menu-icon');
let navbar = document.querySelector('.navbar');

menu.onclick = () => {
  menu.classList.toggle('bx-x');
  navbar.classList.toggle('open');
};

// ===== Scroll Reveal Animations =====
ScrollReveal({
  distance: '60px',
  duration: 2000,
  delay: 200,
  reset: true
});

ScrollReveal().reveal('.home-text, .middle-text', { origin: 'top' });
ScrollReveal().reveal('.home-img, .row-img', { origin: 'bottom' });
ScrollReveal().reveal('.box, .contact-content', { origin: 'right', interval: 200 });

// ===== Hover Effects for Cart & User Icons =====
const icons = document.querySelectorAll('.icons i');

icons.forEach(icon => {
  icon.addEventListener('mouseenter', () => {
    icon.style.transform = 'scale(1.3)';
    icon.style.transition = 'transform 0.3s ease';
  });
  icon.addEventListener('mouseleave', () => {
    icon.style.transform = 'scale(1)';
  });
});

// ===== Button Hover Animation =====
const buttons = document.querySelectorAll('.btn, .btn-cart, .row-btn');

buttons.forEach(btn => {
  btn.addEventListener('mouseenter', () => {
    btn.style.transform = 'translateY(-3px) scale(1.05)';
    btn.style.boxShadow = '0 4px 12px rgba(0,0,0,0.3)';
    btn.style.transition = 'all 0.3s ease';
  });
  btn.addEventListener('mouseleave', () => {
    btn.style.transform = 'translateY(0) scale(1)';
    btn.style.boxShadow = 'none';
  });
});

// ===== Heart (Wishlist) Animation =====
const hearts = document.querySelectorAll('.heart i');

hearts.forEach(heart => {
  heart.addEventListener('click', () => {
    heart.classList.toggle('ri-heart-fill');
    heart.classList.toggle('ri-heart-line');
    heart.style.color = heart.classList.contains('ri-heart-fill') ? 'red' : 'inherit';
    heart.style.transform = 'scale(1.3)';
    setTimeout(() => {
      heart.style.transform = 'scale(1)';
    }, 300);
  });
});



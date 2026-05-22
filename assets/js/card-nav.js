/**
 * CardNav - Vanilla JavaScript implementation
 * Based on reactbit CardNav component
 */
class CardNav {
  constructor(options) {
    this.options = {
      container: options.container || document.body,
      logo: options.logo || '',
      logoAlt: options.logoAlt || 'Logo',
      items: options.items || [],
      className: options.className || '',
      ease: options.ease || 'power3.out',
      baseColor: options.baseColor || '#fff',
      menuColor: options.menuColor || '#000',
      buttonBgColor: options.buttonBgColor || '#111',
      buttonTextColor: options.buttonTextColor || '#fff',
      buttonText: options.buttonText || 'Get Started',
      buttonHref: options.buttonHref || '#',
      ...options
    };

    this.isHamburgerOpen = false;
    this.isExpanded = false;
    this.navRef = null;
    this.cardsRef = [];
    this.tlRef = null;

    this.init();
  }

  init() {
    this.createHTML();
    this.setupEventListeners();
    this.createTimeline();
    this.handleResize();
  }

  createHTML() {
    const container = document.createElement('div');
    container.className = `card-nav-container ${this.options.className}`;

    // Create a trigger button that looks like the user info
    const trigger = document.createElement('div');
    trigger.className = 'card-nav-trigger';
    trigger.setAttribute('role', 'button');
    trigger.setAttribute('tabindex', '0');
    trigger.setAttribute('aria-label', 'Toggle user menu');
    trigger.innerHTML = `
      <div class="card-nav-trigger-avatar" style="width: 32px; height: 32px; border-radius: 50%; background: var(--accent-orange, #f97316); display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.9rem; color: white; flex-shrink: 0;">
        ${this.options.userInitial || 'U'}
      </div>
      <span class="card-nav-trigger-name" style="font-weight: 500; white-space: nowrap;">${this.options.userName || 'User'}</span>
      <i class="fas fa-chevron-down card-nav-trigger-chevron" style="font-size: 0.8rem; transition: transform 0.3s ease; flex-shrink: 0;"></i>
    `;

    const nav = document.createElement('nav');
    nav.className = 'card-nav';
    nav.style.backgroundColor = this.options.baseColor;
    nav.ref = nav;
    this.navRef = nav;

    // Top section (hidden for dropdown mode)
    const top = document.createElement('div');
    top.className = 'card-nav-top';
    top.style.display = 'none'; // Hidden when used as dropdown

    // Content section
    const content = document.createElement('div');
    content.className = 'card-nav-content';
    content.setAttribute('aria-hidden', 'true');

    // Create cards (max 3)
    const itemsToShow = this.options.items.slice(0, 3);
    itemsToShow.forEach((item, idx) => {
      const card = document.createElement('div');
      card.className = 'nav-card';
      card.style.backgroundColor = item.bgColor;
      card.style.color = item.textColor;
      this.cardsRef.push(card);

      const label = document.createElement('div');
      label.className = 'nav-card-label';
      label.textContent = item.label;
      card.appendChild(label);

      const links = document.createElement('div');
      links.className = 'nav-card-links';

      if (item.links && item.links.length > 0) {
        item.links.forEach(link => {
          const linkEl = document.createElement('a');
          linkEl.className = 'nav-card-link';
          linkEl.href = link.href || '#';
          linkEl.setAttribute('aria-label', link.ariaLabel || link.label);

          // In RTL, add text first, then icon (so icon appears on right)
          // In LTR, add icon first, then text (so icon appears on left)
          const isRTL = document.documentElement.getAttribute('dir') === 'rtl';
          
          if (isRTL) {
            // RTL: text first, icon second
            linkEl.appendChild(document.createTextNode(link.label));
            
            // Font Awesome icon if provided, otherwise use arrow SVG
            if (link.icon) {
              const icon = document.createElement('i');
              icon.className = link.icon + ' nav-card-link-icon';
              icon.setAttribute('aria-hidden', 'true');
              linkEl.appendChild(icon);
            } else {
              // Fallback arrow icon (using SVG)
              const icon = document.createElement('svg');
              icon.className = 'nav-card-link-icon';
              icon.setAttribute('viewBox', '0 0 16 16');
              icon.setAttribute('fill', 'currentColor');
              icon.setAttribute('aria-hidden', 'true');
              icon.innerHTML = '<path d="M9.5 3L8.5 4l3 3H0v2h11.5l-3 3 1 1 5-5-5-5z"/>';
              linkEl.appendChild(icon);
            }
          } else {
            // LTR: icon first, text second
            // Font Awesome icon if provided, otherwise use arrow SVG
            if (link.icon) {
              const icon = document.createElement('i');
              icon.className = link.icon + ' nav-card-link-icon';
              icon.setAttribute('aria-hidden', 'true');
              linkEl.appendChild(icon);
            } else {
              // Fallback arrow icon (using SVG)
              const icon = document.createElement('svg');
              icon.className = 'nav-card-link-icon';
              icon.setAttribute('viewBox', '0 0 16 16');
              icon.setAttribute('fill', 'currentColor');
              icon.setAttribute('aria-hidden', 'true');
              icon.innerHTML = '<path d="M9.5 3L8.5 4l3 3H0v2h11.5l-3 3 1 1 5-5-5-5z"/>';
              linkEl.appendChild(icon);
            }
            
            linkEl.appendChild(document.createTextNode(link.label));
          }
          
          links.appendChild(linkEl);
        });
      }

      card.appendChild(links);
      content.appendChild(card);
    });

    nav.appendChild(top);
    nav.appendChild(content);
    container.appendChild(trigger);
    container.appendChild(nav);
    
    // Store trigger reference
    this.triggerRef = trigger;

    this.options.container.appendChild(container);
  }

  calculateHeight() {
    const navEl = this.navRef;
    if (!navEl) return 200;

    const contentEl = navEl.querySelector('.card-nav-content');
    if (contentEl) {
      const wasVisible = contentEl.style.visibility;
      const wasPointerEvents = contentEl.style.pointerEvents;
      const wasPosition = contentEl.style.position;
      const wasHeight = contentEl.style.height;

      contentEl.style.visibility = 'visible';
      contentEl.style.pointerEvents = 'auto';
      contentEl.style.position = 'static';
      contentEl.style.height = 'auto';

      // Force reflow
      contentEl.offsetHeight;

      const padding = 16;
      const contentHeight = contentEl.scrollHeight;

      contentEl.style.visibility = wasVisible;
      contentEl.style.pointerEvents = wasPointerEvents;
      contentEl.style.position = wasPosition;
      contentEl.style.height = wasHeight;

      return contentHeight + padding;
    }
    return 200;
  }

  createTimeline() {
    const navEl = this.navRef;
    if (!navEl || typeof gsap === 'undefined') return null;

    gsap.set(navEl, { height: 0, overflow: 'hidden' });
    gsap.set(this.cardsRef, { y: 50, opacity: 0 });

    const tl = gsap.timeline({ paused: true });

    tl.to(navEl, {
      height: () => this.calculateHeight(),
      duration: 0.4,
      ease: this.options.ease
    });

    tl.to(this.cardsRef, { 
      y: 0, 
      opacity: 1, 
      duration: 0.4, 
      ease: this.options.ease, 
      stagger: 0.08 
    }, '-=0.1');

    this.tlRef = tl;
    return tl;
  }

  handleResize() {
    const handleResizeEvent = () => {
      if (!this.tlRef) return;

      if (this.isExpanded) {
        const newHeight = this.calculateHeight();
        gsap.set(this.navRef, { height: newHeight });

        this.tlRef.kill();
        const newTl = this.createTimeline();
        if (newTl) {
          newTl.progress(1);
          this.tlRef = newTl;
        }
      } else {
        this.tlRef.kill();
        const newTl = this.createTimeline();
        if (newTl) {
          this.tlRef = newTl;
        }
      }
    };

    window.addEventListener('resize', handleResizeEvent);
  }

  toggleMenu() {
    const tl = this.tlRef;
    if (!tl) return;
    
    if (!this.isExpanded) {
      this.isHamburgerOpen = true;
      this.isExpanded = true;
      this.navRef.classList.add('open');
      const hamburger = this.navRef.querySelector('.hamburger-menu');
      if (hamburger) hamburger.classList.add('open');
      this.navRef.querySelector('.card-nav-content').setAttribute('aria-hidden', 'false');
      
      // Rotate chevron (only if visible - not on mobile)
      const chevron = this.triggerRef?.querySelector('.fa-chevron-down');
      if (chevron && window.innerWidth > 768) {
        chevron.style.transform = 'rotate(180deg)';
      }
      
      tl.play(0);
    } else {
      this.isHamburgerOpen = false;
      const hamburger = this.navRef.querySelector('.hamburger-menu');
      if (hamburger) hamburger.classList.remove('open');
      
      // Rotate chevron back (only if visible - not on mobile)
      const chevron = this.triggerRef?.querySelector('.fa-chevron-down');
      if (chevron && window.innerWidth > 768) {
        chevron.style.transform = 'rotate(0deg)';
      }
      
      tl.eventCallback('onReverseComplete', () => {
        this.isExpanded = false;
        this.navRef.classList.remove('open');
        this.navRef.querySelector('.card-nav-content').setAttribute('aria-hidden', 'true');
      });
      tl.reverse();
    }
  }

  setupEventListeners() {
    // Use trigger button instead of hamburger for this use case
    if (this.triggerRef) {
      this.triggerRef.addEventListener('click', () => this.toggleMenu());
      this.triggerRef.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          this.toggleMenu();
        }
      });
    }
    
    // Also allow hamburger if it exists
    const hamburger = this.navRef.querySelector('.hamburger-menu');
    if (hamburger) {
      hamburger.addEventListener('click', () => this.toggleMenu());
      hamburger.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          this.toggleMenu();
        }
      });
    }
    
    // Close when clicking outside
    document.addEventListener('click', (e) => {
      if (this.isExpanded && 
          !this.navRef.contains(e.target) && 
          !this.triggerRef.contains(e.target)) {
        this.toggleMenu();
      }
    });
  }

  destroy() {
    if (this.tlRef) {
      this.tlRef.kill();
    }
    const container = this.navRef?.parentElement;
    if (container) {
      container.remove();
    }
  }
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
  module.exports = CardNav;
}

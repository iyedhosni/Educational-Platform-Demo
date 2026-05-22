<?php
/**
 * React Helper for PHP Pages
 * Allows using React components via CDN without build tools
 * 
 * Usage in your PHP file:
 * 1. Include this file: require_once '../includes/react-helper.php';
 * 2. Call react_cdn_scripts() in the <head>
 * 3. Create a container: <div id="react-root"></div>
 * 4. Write your React component in a <script type="text/babel"> tag
 */

/**
 * Output React CDN scripts in the <head> section
 * Call this function in your header file or page head
 */
function react_cdn_scripts() {
    ?>
    <!-- React via CDN (no build step required) -->
    <script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    
    <!-- Babel Standalone for JSX transformation (development) -->
    <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
    
    <!-- Reactbits-like animations library (GSAP for animations) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/ScrollTrigger.min.js"></script>
    
    <style>
        /* React component container styles */
        .react-component {
            width: 100%;
        }
        
        /* Loading state */
        .react-loading {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            color: #666;
        }
    </style>
    <?php
}

/**
 * Create a React root container
 * @param string $id The ID of the container (default: 'react-root')
 * @param string $class Additional CSS classes
 */
function react_root_container($id = 'react-root', $class = '') {
    echo '<div id="' . htmlspecialchars($id) . '" class="react-component ' . htmlspecialchars($class) . '"></div>';
}

/**
 * Helper to create animated text component (Reactbits-like)
 * Returns the JSX code as a string that can be used in Babel script
 */
function reactbits_animated_text_jsx($text, $animationType = 'fadeIn') {
    $animations = [
        'fadeIn' => 'opacity: 0, y: 20',
        'slideIn' => 'x: -50, opacity: 0',
        'scaleIn' => 'scale: 0.8, opacity: 0',
        'bounceIn' => 'y: -30, opacity: 0'
    ];
    
    $props = $animations[$animationType] ?? $animations['fadeIn'];
    
    return "
    const AnimatedText = ({ text, animation = 'fadeIn' }) => {
        const textRef = React.useRef(null);
        
        React.useEffect(() => {
            if (textRef.current) {
                gsap.fromTo(textRef.current, 
                    { opacity: 0, y: 20 },
                    { opacity: 1, y: 0, duration: 1, ease: 'power2.out' }
                );
            }
        }, []);
        
        return React.createElement('div', { 
            ref: textRef,
            style: { 
                fontSize: '1.5rem', 
                fontWeight: '600',
                color: '#333'
            }
        }, text);
    };
    ";
}

/**
 * Example: Animated Button Component
 */
function reactbits_button_jsx() {
    return "
    const AnimatedButton = ({ children, onClick, variant = 'primary' }) => {
        const buttonRef = React.useRef(null);
        
        React.useEffect(() => {
            if (buttonRef.current) {
                gsap.fromTo(buttonRef.current,
                    { scale: 0.9, opacity: 0 },
                    { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(1.7)' }
                );
            }
        }, []);
        
        const handleMouseEnter = () => {
            gsap.to(buttonRef.current, { scale: 1.05, duration: 0.2 });
        };
        
        const handleMouseLeave = () => {
            gsap.to(buttonRef.current, { scale: 1, duration: 0.2 });
        };
        
        return React.createElement('button', {
            ref: buttonRef,
            onClick: onClick,
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            style: {
                padding: '0.75rem 1.5rem',
                fontSize: '1rem',
                fontWeight: '600',
                border: 'none',
                borderRadius: '8px',
                cursor: 'pointer',
                backgroundColor: variant === 'primary' ? '#3b82f6' : '#6b7280',
                color: 'white',
                transition: 'all 0.2s'
            }
        }, children);
    };
    ";
}

/**
 * Example: Card with hover animation
 */
function reactbits_card_jsx() {
    return "
    const AnimatedCard = ({ children, title }) => {
        const cardRef = React.useRef(null);
        
        React.useEffect(() => {
            if (cardRef.current) {
                gsap.fromTo(cardRef.current,
                    { y: 30, opacity: 0 },
                    { y: 0, opacity: 1, duration: 0.6, ease: 'power2.out' }
                );
            }
        }, []);
        
        const handleMouseEnter = () => {
            gsap.to(cardRef.current, { y: -5, boxShadow: '0 10px 25px rgba(0,0,0,0.1)', duration: 0.3 });
        };
        
        const handleMouseLeave = () => {
            gsap.to(cardRef.current, { y: 0, boxShadow: '0 2px 8px rgba(0,0,0,0.1)', duration: 0.3 });
        };
        
        return React.createElement('div', {
            ref: cardRef,
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            style: {
                padding: '1.5rem',
                borderRadius: '12px',
                backgroundColor: 'white',
                boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
                transition: 'all 0.3s'
            }
        }, [
            title && React.createElement('h3', { key: 'title', style: { marginTop: 0 } }, title),
            React.createElement('div', { key: 'content' }, children)
        ]);
    };
    ";
}


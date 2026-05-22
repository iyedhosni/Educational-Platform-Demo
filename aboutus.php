<?php
require_once 'config/config.php';
require_once 'includes/react-helper.php';
require_once 'includes/hyperspeed-helper.php';

$page_title = 'About Us';
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings
$platform_name = get_setting('platform_name', 'Educational Platform');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

include 'includes/header.php';
?>

<style>
    :root {
        --corporate-primary: <?php echo $primary_color; ?>;
        --corporate-secondary: <?php echo $secondary_color; ?>;
    }
    
    .about-hero {
        position: relative;
        background: linear-gradient(135deg, 
            rgba(59, 130, 246, 0.05) 0%, 
            rgba(44, 62, 80, 0.05) 100%);
        padding: 8rem 0 6rem;
        overflow: hidden;
        min-height: 70vh;
        display: flex;
        align-items: center;
    }
    
    .about-section {
        padding: 5rem 0;
    }
    
    .about-section-alt {
        background-color: #F9FAFB;
    }
    
    .container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 2rem;
    }
    
    .section-header {
        text-align: center;
        max-width: 800px;
        margin: 0 auto 4rem;
    }
    
    .team-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
        margin-top: 3rem;
    }
    
    .values-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-top: 3rem;
    }
    
    .timeline {
        position: relative;
        max-width: 900px;
        margin: 3rem auto;
        padding-left: 2rem;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 2px;
        background: linear-gradient(to bottom, var(--corporate-primary), var(--corporate-secondary));
    }
    
    .timeline-item {
        position: relative;
        margin-bottom: 3rem;
        padding-left: 3rem;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -1.5rem;
        top: 0.5rem;
        width: 1rem;
        height: 1rem;
        border-radius: 50%;
        background: var(--corporate-primary);
        border: 3px solid white;
        box-shadow: 0 0 0 3px var(--corporate-primary);
    }
    
    .stats-showcase {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 2rem;
        margin: 3rem 0;
    }
    
    @media (max-width: 768px) {
        .about-hero {
            padding: 4rem 0 3rem;
            min-height: 50vh;
        }
        
        .team-grid,
        .values-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-showcase {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<!-- React CDN Scripts -->
<?php react_cdn_scripts(); ?>

<!-- Hero Section with Hyperspeed Text -->
<section class="about-hero" style="position: relative; overflow: hidden;">
    <!-- Hyperspeed Background Effect -->
    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; opacity: 0.3; z-index: 0;">
        <?php hyperspeed_container('hyperspeed-bg', '', '100%'); ?>
    </div>
    
    <div class="container" style="position: relative; z-index: 1;">
        <?php react_root_container('hero-hyperspeed'); ?>
    </div>
</section>

<!-- Mission Section with Scroll Reveal -->
<section class="about-section">
    <div class="container">
        <?php react_root_container('mission-scroll-reveal'); ?>
    </div>
</section>

<!-- Values Section -->
<section class="about-section about-section-alt">
    <div class="container">
        <?php react_root_container('values-section'); ?>
    </div>
</section>

<!-- Timeline Section -->
<section class="about-section">
    <div class="container">
        <?php react_root_container('timeline-section'); ?>
    </div>
</section>

<!-- Team Section -->
<section class="about-section about-section-alt">
    <div class="container">
        <?php react_root_container('team-section'); ?>
    </div>
</section>

<!-- Stats Section -->
<section class="about-section">
    <div class="container">
        <?php react_root_container('stats-section'); ?>
    </div>
</section>

<!-- CTA Section -->
<section class="about-section about-section-alt">
    <div class="container">
        <?php react_root_container('cta-section'); ?>
    </div>
</section>

<!-- React Components -->
<script type="text/babel">
    const { useState, useEffect, useRef } = React;

    // Register ScrollTrigger plugin
    gsap.registerPlugin(ScrollTrigger);

    // ============================================
    // HYPERSPEED TEXT COMPONENT (Reactbits-style)
    // ============================================
    const HyperspeedText = ({ text, speed = 50, className = '' }) => {
        const containerRef = useRef(null);
        const [displayText, setDisplayText] = useState('');
        const [isAnimating, setIsAnimating] = useState(false);

        useEffect(() => {
            if (!containerRef.current || isAnimating) return;

            setIsAnimating(true);
            const words = text.split(' ');
            let currentIndex = 0;
            let currentWord = '';
            let charIndex = 0;

            const animate = () => {
                if (currentIndex < words.length) {
                    const word = words[currentIndex];
                    
                    if (charIndex < word.length) {
                        currentWord += word[charIndex];
                        setDisplayText(
                            words.slice(0, currentIndex).join(' ') + 
                            ' ' + currentWord
                        );
                        charIndex++;
                        setTimeout(animate, speed);
                    } else {
                        currentWord = '';
                        charIndex = 0;
                        currentIndex++;
                        setTimeout(animate, speed * 2);
                    }
                } else {
                    setIsAnimating(false);
                }
            };

            // Start animation on mount
            const timer = setTimeout(() => {
                animate();
            }, 500);

            return () => clearTimeout(timer);
        }, [text]);

        return React.createElement('div', {
            ref: containerRef,
            className: `hyperspeed-text ${className}`,
            style: {
                fontSize: 'clamp(2.5rem, 6vw, 4.5rem)',
                fontWeight: '800',
                lineHeight: '1.2',
                color: '#111827',
                textAlign: 'center',
                marginBottom: '1.5rem'
            }
        }, displayText || text);
    };

    // ============================================
    // SCROLL REVEAL COMPONENT (Reactbits-style)
    // ============================================
    const ScrollReveal = ({ children, direction = 'up', delay = 0, className = '' }) => {
        const elementRef = useRef(null);

        useEffect(() => {
            if (!elementRef.current) return;

            const element = elementRef.current;
            const directions = {
                up: { y: 50, x: 0 },
                down: { y: -50, x: 0 },
                left: { y: 0, x: 50 },
                right: { y: 0, x: -50 },
                fade: { y: 0, x: 0 }
            };

            const { x, y } = directions[direction] || directions.up;

            gsap.fromTo(element, 
                {
                    opacity: 0,
                    x: x,
                    y: y
                },
                {
                    opacity: 1,
                    x: 0,
                    y: 0,
                    duration: 1,
                    delay: delay,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: element,
                        start: 'top 80%',
                        end: 'bottom 20%',
                        toggleActions: 'play none none reverse'
                    }
                }
            );
        }, []);

        return React.createElement('div', {
            ref: elementRef,
            className: `scroll-reveal ${className}`
        }, children);
    };

    // ============================================
    // WORD SPLIT ANIMATION (Reactbits-style)
    // ============================================
    const WordSplit = ({ text, className = '' }) => {
        const containerRef = useRef(null);
        const words = text.split(' ');

        useEffect(() => {
            if (!containerRef.current) return;

            const wordElements = containerRef.current.querySelectorAll('.word');
            
            gsap.fromTo(wordElements,
                {
                    opacity: 0,
                    y: 30,
                    rotationX: -90
                },
                {
                    opacity: 1,
                    y: 0,
                    rotationX: 0,
                    duration: 0.8,
                    stagger: 0.1,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: containerRef.current,
                        start: 'top 80%'
                    }
                }
            );
        }, [text]);

        return React.createElement('div', {
            ref: containerRef,
            className: `word-split ${className}`,
            style: {
                fontSize: 'clamp(2rem, 5vw, 3rem)',
                fontWeight: '700',
                color: '#111827',
                lineHeight: '1.3',
                textAlign: 'center',
                marginBottom: '2rem'
            }
        }, words.map((word, i) => 
            React.createElement('span', {
                key: i,
                className: 'word',
                style: {
                    display: 'inline-block',
                    marginRight: '0.5rem'
                }
            }, word)
        ));
    };

    // ============================================
    // ANIMATED STAT CARD
    // ============================================
    const AnimatedStat = ({ number, label, suffix = '', duration = 2 }) => {
        const [count, setCount] = useState(0);
        const statRef = useRef(null);

        useEffect(() => {
            if (!statRef.current) return;

            ScrollTrigger.create({
                trigger: statRef.current,
                start: 'top 80%',
                onEnter: () => {
                    const target = parseInt(number);
                    const increment = target / (duration * 60);
                    let current = 0;

                    const timer = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            setCount(target);
                            clearInterval(timer);
                        } else {
                            setCount(Math.floor(current));
                        }
                    }, 1000 / 60);
                }
            });
        }, [number]);

        return React.createElement('div', {
            ref: statRef,
            style: {
                textAlign: 'center',
                padding: '2rem',
                background: 'white',
                borderRadius: '12px',
                boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
                transition: 'transform 0.3s'
            },
            onMouseEnter: (e) => {
                gsap.to(e.currentTarget, { scale: 1.05, duration: 0.3 });
            },
            onMouseLeave: (e) => {
                gsap.to(e.currentTarget, { scale: 1, duration: 0.3 });
            }
        }, [
            React.createElement('div', {
                key: 'number',
                style: {
                    fontSize: '3rem',
                    fontWeight: '800',
                    color: 'var(--corporate-primary)',
                    marginBottom: '0.5rem'
                }
            }, count + suffix),
            React.createElement('div', {
                key: 'label',
                style: {
                    fontSize: '1.1rem',
                    color: '#6b7280',
                    fontWeight: '500'
                }
            }, label)
        ]);
    };

    // ============================================
    // ANIMATED CARD WITH HOVER
    // ============================================
    const AnimatedCard = ({ children, title, icon, delay = 0 }) => {
        const cardRef = useRef(null);

        useEffect(() => {
            if (!cardRef.current) return;

            gsap.fromTo(cardRef.current,
                {
                    opacity: 0,
                    y: 30,
                    scale: 0.9
                },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.6,
                    delay: delay,
                    ease: 'back.out(1.7)',
                    scrollTrigger: {
                        trigger: cardRef.current,
                        start: 'top 85%'
                    }
                }
            );
        }, []);

        const handleMouseEnter = () => {
            gsap.to(cardRef.current, {
                y: -10,
                scale: 1.02,
                boxShadow: '0 20px 40px rgba(0,0,0,0.15)',
                duration: 0.3
            });
        };

        const handleMouseLeave = () => {
            gsap.to(cardRef.current, {
                y: 0,
                scale: 1,
                boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
                duration: 0.3
            });
        };

        return React.createElement('div', {
            ref: cardRef,
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            style: {
                padding: '2.5rem',
                background: 'white',
                borderRadius: '12px',
                boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
                transition: 'all 0.3s'
            }
        }, [
            icon && React.createElement('div', {
                key: 'icon',
                style: {
                    fontSize: '3rem',
                    marginBottom: '1rem',
                    color: 'var(--corporate-primary)'
                }
            }, icon),
            title && React.createElement('h3', {
                key: 'title',
                style: {
                    fontSize: '1.5rem',
                    fontWeight: '700',
                    color: '#111827',
                    marginBottom: '1rem',
                    marginTop: 0
                }
            }, title),
            React.createElement('div', { key: 'content' }, children)
        ]);
    };

    // ============================================
    // MAIN COMPONENTS
    // ============================================

    // Hero with Hyperspeed
    const HeroSection = () => {
        return React.createElement('div', {
            style: { textAlign: 'center' }
        }, [
            React.createElement(HyperspeedText, {
                key: 'title',
                text: 'About Educational Platform',
                speed: 30
            }),
            React.createElement(ScrollReveal, {
                key: 'subtitle',
                direction: 'up',
                delay: 0.3
            }, React.createElement('p', {
                style: {
                    fontSize: '1.25rem',
                    color: '#6b7280',
                    maxWidth: '700px',
                    margin: '0 auto',
                    lineHeight: '1.8'
                }
            }, 'Empowering students to achieve academic excellence through innovative learning experiences and personalized education.')),
            React.createElement(ScrollReveal, {
                key: 'cta',
                direction: 'up',
                delay: 0.6
            }, React.createElement('div', {
                style: { marginTop: '2rem' }
            }, React.createElement('a', {
                href: 'register.php',
                style: {
                    display: 'inline-block',
                    padding: '1rem 2rem',
                    background: 'var(--corporate-primary)',
                    color: 'white',
                    textDecoration: 'none',
                    borderRadius: '8px',
                    fontWeight: '600',
                    fontSize: '1.1rem',
                    transition: 'all 0.3s'
                },
                onMouseEnter: (e) => {
                    gsap.to(e.currentTarget, { scale: 1.05, duration: 0.2 });
                },
                onMouseLeave: (e) => {
                    gsap.to(e.currentTarget, { scale: 1, duration: 0.2 });
                }
            }, 'Get Started Today')))
        ]);
    };

    // Mission Section
    const MissionSection = () => {
        return React.createElement('div', null, [
            React.createElement(WordSplit, {
                key: 'title',
                text: 'Our Mission',
                className: 'section-title'
            }),
            React.createElement(ScrollReveal, {
                key: 'content',
                direction: 'up',
                delay: 0.2
            }, React.createElement('div', {
                style: {
                    maxWidth: '800px',
                    margin: '0 auto',
                    textAlign: 'center'
                }
            }, [
                React.createElement('p', {
                    key: 'p1',
                    style: {
                        fontSize: '1.2rem',
                        color: '#4b5563',
                        lineHeight: '1.8',
                        marginBottom: '1.5rem'
                    }
                }, 'Our mission is to provide accessible, high-quality education that empowers students to reach their full potential. We believe in creating an inclusive learning environment where every student can thrive.'),
                React.createElement('p', {
                    key: 'p2',
                    style: {
                        fontSize: '1.2rem',
                        color: '#4b5563',
                        lineHeight: '1.8'
                    }
                }, 'Through innovative teaching methods, personalized learning paths, and cutting-edge technology, we aim to transform the educational experience for students worldwide.')
            ]))
        ]);
    };

    // Values Section
    const ValuesSection = () => {
        const values = [
            { icon: '🎯', title: 'Excellence', desc: 'We strive for the highest standards in everything we do.' },
            { icon: '🤝', title: 'Integrity', desc: 'We build trust through honesty, transparency, and ethical practices.' },
            { icon: '💡', title: 'Innovation', desc: 'We embrace new ideas and technologies to enhance learning.' },
            { icon: '❤️', title: 'Empowerment', desc: 'We empower students to take control of their educational journey.' },
            { icon: '🌍', title: 'Inclusivity', desc: 'We welcome and support students from all backgrounds.' },
            { icon: '🚀', title: 'Growth', desc: 'We foster continuous learning and personal development.' }
        ];

        return React.createElement('div', null, [
            React.createElement(WordSplit, {
                key: 'title',
                text: 'Our Core Values',
                className: 'section-title'
            }),
            React.createElement('div', {
                key: 'grid',
                className: 'values-grid'
            }, values.map((value, i) =>
                React.createElement(AnimatedCard, {
                    key: i,
                    title: value.title,
                    icon: value.icon,
                    delay: i * 0.1
                }, React.createElement('p', {
                    style: {
                        color: '#6b7280',
                        lineHeight: '1.7',
                        fontSize: '1rem'
                    }
                }, value.desc))
            ))
        ]);
    };

    // Timeline Section
    const TimelineSection = () => {
        const milestones = [
            { year: '2020', title: 'Foundation', desc: 'Educational Platform was founded with a vision to revolutionize online education.' },
            { year: '2021', title: 'First 1000 Students', desc: 'We reached our first milestone with 1000 active students.' },
            { year: '2022', title: 'Platform Expansion', desc: 'Launched comprehensive learning management system.' },
            { year: '2023', title: 'Global Reach', desc: 'Expanded to serve students across multiple countries.' },
            { year: '2024', title: 'Innovation Leader', desc: 'Recognized as a leader in educational technology innovation.' }
        ];

        return React.createElement('div', null, [
            React.createElement(WordSplit, {
                key: 'title',
                text: 'Our Journey',
                className: 'section-title'
            }),
            React.createElement('div', {
                key: 'timeline',
                className: 'timeline'
            }, milestones.map((milestone, i) =>
                React.createElement(ScrollReveal, {
                    key: i,
                    direction: 'right',
                    delay: i * 0.1
                }, React.createElement('div', {
                    className: 'timeline-item'
                }, [
                    React.createElement('div', {
                        key: 'year',
                        style: {
                            fontSize: '1.5rem',
                            fontWeight: '700',
                            color: 'var(--corporate-primary)',
                            marginBottom: '0.5rem'
                        }
                    }, milestone.year),
                    React.createElement('h3', {
                        key: 'title',
                        style: {
                            fontSize: '1.3rem',
                            fontWeight: '600',
                            color: '#111827',
                            marginBottom: '0.5rem',
                            marginTop: 0
                        }
                    }, milestone.title),
                    React.createElement('p', {
                        key: 'desc',
                        style: {
                            color: '#6b7280',
                            lineHeight: '1.7'
                        }
                    }, milestone.desc)
                ]))
            ))
        ]);
    };

    // Team Section
    const TeamSection = () => {
        const team = [
            { name: 'Dr. Sarah Ahmed', role: 'Founder & CEO', desc: 'Education visionary with 15+ years of experience.' },
            { name: 'Mohamed Hassan', role: 'CTO', desc: 'Tech innovator passionate about educational technology.' },
            { name: 'Amina Ali', role: 'Head of Curriculum', desc: 'Expert in curriculum design and student success.' },
            { name: 'Omar Khaled', role: 'Head of Student Services', desc: 'Dedicated to ensuring exceptional student experience.' }
        ];

        return React.createElement('div', null, [
            React.createElement(WordSplit, {
                key: 'title',
                text: 'Meet Our Team',
                className: 'section-title'
            }),
            React.createElement('div', {
                key: 'grid',
                className: 'team-grid'
            }, team.map((member, i) =>
                React.createElement(AnimatedCard, {
                    key: i,
                    title: member.name,
                    delay: i * 0.1
                }, [
                    React.createElement('div', {
                        key: 'role',
                        style: {
                            fontSize: '1.1rem',
                            fontWeight: '600',
                            color: 'var(--corporate-primary)',
                            marginBottom: '1rem'
                        }
                    }, member.role),
                    React.createElement('p', {
                        key: 'desc',
                        style: {
                            color: '#6b7280',
                            lineHeight: '1.7'
                        }
                    }, member.desc)
                ])
            ))
        ]);
    };

    // Stats Section
    const StatsSection = () => {
        return React.createElement('div', null, [
            React.createElement(WordSplit, {
                key: 'title',
                text: 'By The Numbers',
                className: 'section-title'
            }),
            React.createElement('div', {
                key: 'stats',
                className: 'stats-showcase'
            }, [
                React.createElement(AnimatedStat, {
                    key: 'students',
                    number: '10000',
                    suffix: '+',
                    label: 'Active Students'
                }),
                React.createElement(AnimatedStat, {
                    key: 'teachers',
                    number: '500',
                    suffix: '+',
                    label: 'Expert Teachers'
                }),
                React.createElement(AnimatedStat, {
                    key: 'courses',
                    number: '1000',
                    suffix: '+',
                    label: 'Online Courses'
                }),
                React.createElement(AnimatedStat, {
                    key: 'countries',
                    number: '50',
                    suffix: '+',
                    label: 'Countries Served'
                })
            ])
        ]);
    };

    // CTA Section
    const CTASection = () => {
        return React.createElement(ScrollReveal, {
            direction: 'up'
        }, React.createElement('div', {
            style: {
                textAlign: 'center',
                padding: '4rem 2rem',
                background: 'linear-gradient(135deg, var(--corporate-primary) 0%, var(--corporate-secondary) 100%)',
                borderRadius: '20px',
                color: 'white'
            }
        }, [
            React.createElement('h2', {
                key: 'title',
                style: {
                    fontSize: 'clamp(2rem, 5vw, 3rem)',
                    fontWeight: '700',
                    marginBottom: '1.5rem',
                    marginTop: 0
                }
            }, 'Ready to Start Your Learning Journey?'),
            React.createElement('p', {
                key: 'desc',
                style: {
                    fontSize: '1.2rem',
                    marginBottom: '2rem',
                    opacity: 0.95
                }
            }, 'Join thousands of students who are already transforming their futures with Educational Platform.'),
            React.createElement('a', {
                key: 'button',
                href: 'register.php',
                style: {
                    display: 'inline-block',
                    padding: '1.2rem 3rem',
                    background: 'white',
                    color: 'var(--corporate-primary)',
                    textDecoration: 'none',
                    borderRadius: '8px',
                    fontWeight: '700',
                    fontSize: '1.1rem',
                    transition: 'all 0.3s',
                    boxShadow: '0 4px 12px rgba(0,0,0,0.2)'
                },
                onMouseEnter: (e) => {
                    gsap.to(e.currentTarget, { scale: 1.05, y: -3, duration: 0.2 });
                },
                onMouseLeave: (e) => {
                    gsap.to(e.currentTarget, { scale: 1, y: 0, duration: 0.2 });
                }
            }, 'Get Started Now')
        ]));
    };

    // Render all sections
    const heroRoot = ReactDOM.createRoot(document.getElementById('hero-hyperspeed'));
    heroRoot.render(React.createElement(HeroSection));

    const missionRoot = ReactDOM.createRoot(document.getElementById('mission-scroll-reveal'));
    missionRoot.render(React.createElement(MissionSection));

    const valuesRoot = ReactDOM.createRoot(document.getElementById('values-section'));
    valuesRoot.render(React.createElement(ValuesSection));

    const timelineRoot = ReactDOM.createRoot(document.getElementById('timeline-section'));
    timelineRoot.render(React.createElement(TimelineSection));

    const teamRoot = ReactDOM.createRoot(document.getElementById('team-section'));
    teamRoot.render(React.createElement(TeamSection));

    const statsRoot = ReactDOM.createRoot(document.getElementById('stats-section'));
    statsRoot.render(React.createElement(StatsSection));

    const ctaRoot = ReactDOM.createRoot(document.getElementById('cta-section'));
    ctaRoot.render(React.createElement(CTASection));
</script>

<!-- Hyperspeed Background Effect -->
<?php hyperspeed_cdn_scripts(); ?>
<script src="<?php echo get_setting('site_url', SITE_URL); ?>/assets/js/hyperspeed-component.js"></script>
<script>
    // Initialize Hyperspeed background effect
    window.addEventListener('load', () => {
        if (typeof HyperspeedEffect !== 'undefined') {
            HyperspeedEffect('hyperspeed-bg', {
                preset: 'one',
                colors: {
                    roadColor: 0x1a1a2e,
                    islandColor: 0x16213e,
                    background: 0x0f0f1e,
                    shoulderLines: 0x2a2a3e,
                    brokenLines: 0x2a2a3e,
                    leftCars: [0x3b82f6, 0x2563eb, 0x1d4ed8],
                    rightCars: [0x10b981, 0x059669, 0x047857],
                    sticks: 0x3b82f6
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>


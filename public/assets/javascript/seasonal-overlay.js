/**
 * Seasonal Overlay
 * High-performance falling sakura petals (March-April) and snow (December)
 * Supports interactive physics, 3D rotations, and mouse-based wind currents.
 */

(function () {
    const CANVAS_ID = 'seasonal-overlay-canvas';
    
    // Check if script has already run to prevent duplicate overlays
    if (document.getElementById(CANVAS_ID)) return;

    // Detect mobile for performance tuning
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.innerWidth < 768;
    
    // Season detection (0-indexed: 2 = March, 3 = April, 11 = December)
    const urlParams = new URLSearchParams(window.location.search);
    const forceSeason = urlParams.get('force-season') || localStorage.getItem('force-season');
    
    const currentMonth = new Date().getMonth();
    const isSakuraSeason = forceSeason === 'sakura' || (forceSeason === null && (currentMonth === 2 || currentMonth === 3));
    const isSnowSeason = forceSeason === 'snow' || (forceSeason === null && currentMonth === 11);

    // If not in season, exit early and do nothing
    if (!isSakuraSeason && !isSnowSeason) return;

    const MAX_PARTICLES = isSakuraSeason 
        ? (isMobile ? 20 : 60) 
        : (isMobile ? 40 : 120); // Snow is smaller, so we can draw more of them
    
    let canvas, ctx;
    let width = window.innerWidth;
    let height = window.innerHeight;
    let particles = [];
    let animationFrameId;
    let globalWind = 0.2;
    let targetWind = 0.2;
    let windChangeTime = 0;

    // Mouse interaction coordinates
    let mouse = { x: -1000, y: -1000, radius: isMobile ? 80 : 130 };

    class Petal {
        constructor() {
            this.reset(true);
        }

        reset(init = false) {
            this.x = Math.random() * width;
            this.y = init ? Math.random() * height : -20;
            this.z = Math.random() * 0.8 + 0.2; // Depth factor: scales speed, size, and opacity
            this.size = (Math.random() * 12 + 6) * this.z;
            
            // Random pink/rose palettes
            this.color = this.getRandomSakuraColor();
            
            this.vy = (Math.random() * 1.2 + 0.8) * this.z; // Vertical speed
            this.vx = (Math.random() * 1.5 - 0.75) * this.z; // Horizontal baseline
            
            // Swaying motion (sine wave overlay)
            this.swayAngle = Math.random() * Math.PI * 2;
            this.swaySpeed = Math.random() * 0.02 + 0.01;
            this.swayRadius = Math.random() * 12 + 8;
            
            // 3D Rotation simulation
            this.rotation = Math.random() * Math.PI * 2;
            this.rotationSpeed = (Math.random() * 0.02 + 0.005) * (Math.random() > 0.5 ? 1 : -1);
            
            this.flip = Math.random() * Math.PI * 2;
            this.flipSpeed = Math.random() * 0.03 + 0.01;
        }

        getRandomSakuraColor() {
            const colors = [
                'rgba(255, 183, 197, 0.85)', // Classic cherry blossom pink
                'rgba(255, 160, 180, 0.85)', // Rosy pink
                'rgba(255, 140, 165, 0.8)',  // Deep pink
                'rgba(253, 203, 210, 0.9)',  // Soft pastel pink
                'rgba(255, 192, 203, 0.85)', // Light pink
                'rgba(250, 128, 146, 0.75)'  // Salmon rose
            ];
            return colors[Math.floor(Math.random() * colors.length)];
        }

        update() {
            // Apply velocities & wind
            this.y += this.vy;
            this.swayAngle += this.swaySpeed;
            this.x += this.vx + Math.sin(this.swayAngle) * 0.3 + globalWind;
            
            // Rotations
            this.rotation += this.rotationSpeed;
            this.flip += this.flipSpeed;

            // Mouse avoidance force field
            const dx = this.x - mouse.x;
            const dy = this.y - mouse.y;
            const dist = Math.sqrt(dx * dx + dy * dy);
            if (dist < mouse.radius) {
                const force = (mouse.radius - dist) / mouse.radius; // 0 to 1
                const angle = Math.atan2(dy, dx);
                this.x += Math.cos(angle) * force * 4 * this.z;
                this.y += Math.sin(angle) * force * 3 * this.z;
            }

            // Recycle if off screen
            if (this.y > height + 20 || this.x < -20 || this.x > width + 20) {
                this.reset();
            }
        }

        draw() {
            ctx.save();
            
            // Sway calculation
            const currentX = this.x + Math.sin(this.swayAngle) * (this.swayRadius * 0.1);
            ctx.translate(currentX, this.y);
            ctx.rotate(this.rotation);
            
            // 3D flipping simulation
            const scaleX = Math.sin(this.flip);
            ctx.scale(scaleX, 1);

            // Sakura petal path drawing
            ctx.beginPath();
            ctx.fillStyle = this.color;

            // Drop shadow
            ctx.shadowColor = 'rgba(255, 183, 197, 0.25)';
            ctx.shadowBlur = 3;

            const w = this.size;
            const h = this.size * 1.35;
            
            ctx.moveTo(0, 0);
            ctx.bezierCurveTo(-w/2, -h/3, -w*0.8, -h*0.8, -w/3, -h);
            ctx.lineTo(0, -h * 0.82); // Top notch
            ctx.lineTo(w/3, -h);
            ctx.bezierCurveTo(w*0.8, -h*0.8, w/2, -h/3, 0, 0);
            
            ctx.fill();
            ctx.restore();
        }
    }

    class Snowflake {
        constructor() {
            this.reset(true);
        }

        reset(init = false) {
            this.x = Math.random() * width;
            this.y = init ? Math.random() * height : -15;
            this.z = Math.random() * 0.8 + 0.2; // Depth
            this.size = (Math.random() * 4.5 + 1.5) * this.z;
            
            // Soft white/blue shades for premium look
            this.color = `rgba(255, 255, 255, ${0.45 + this.z * 0.45})`;
            
            this.vy = (Math.random() * 1.4 + 0.6) * this.z; // Vertical falling speed
            this.vx = (Math.random() * 0.8 - 0.4) * this.z; // Horizontal baseline
            
            this.swayAngle = Math.random() * Math.PI * 2;
            this.swaySpeed = Math.random() * 0.015 + 0.005;
            this.swayRadius = Math.random() * 8 + 4;
        }

        update() {
            this.y += this.vy;
            this.swayAngle += this.swaySpeed;
            this.x += this.vx + Math.sin(this.swayAngle) * 0.25 + globalWind;

            // Mouse avoidance force field
            const dx = this.x - mouse.x;
            const dy = this.y - mouse.y;
            const dist = Math.sqrt(dx * dx + dy * dy);
            if (dist < mouse.radius) {
                const force = (mouse.radius - dist) / mouse.radius;
                const angle = Math.atan2(dy, dx);
                this.x += Math.cos(angle) * force * 3 * this.z;
                this.y += Math.sin(angle) * force * 2 * this.z;
            }

            // Recycle if off screen
            if (this.y > height + 15 || this.x < -15 || this.x > width + 15) {
                this.reset();
            }
        }

        draw() {
            ctx.save();
            ctx.beginPath();
            ctx.fillStyle = this.color;
            
            // Soft snow glow
            ctx.shadowColor = 'rgba(255, 255, 255, 0.5)';
            ctx.shadowBlur = 4;
            
            const currentX = this.x + Math.sin(this.swayAngle) * (this.swayRadius * 0.1);
            ctx.arc(currentX, this.y, this.size, 0, Math.PI * 2);
            
            ctx.fill();
            ctx.restore();
        }
    }

    function init() {
        canvas = document.createElement('canvas');
        canvas.id = CANVAS_ID;
        
        canvas.style.position = 'fixed';
        canvas.style.top = '0';
        canvas.style.left = '0';
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        canvas.style.pointerEvents = 'none';
        canvas.style.zIndex = '9999';
        
        document.body.appendChild(canvas);
        ctx = canvas.getContext('2d');
        
        resize();
        
        // Spawn appropriate particles
        const ParticleClass = isSakuraSeason ? Petal : Snowflake;
        for (let i = 0; i < MAX_PARTICLES; i++) {
            particles.push(new ParticleClass());
        }

        // Event listeners
        window.addEventListener('resize', resize);
        window.addEventListener('mousemove', handleMouseMove);
        window.addEventListener('mouseleave', handleMouseLeave);
        document.addEventListener('visibilitychange', handleVisibilityChange);

        // Start loop
        animate();
    }

    function resize() {
        width = window.innerWidth;
        height = window.innerHeight;
        const dpr = window.devicePixelRatio || 1;
        
        canvas.width = width * dpr;
        canvas.height = height * dpr;
        
        ctx.scale(dpr, dpr);
    }

    function handleMouseMove(e) {
        mouse.x = e.clientX;
        mouse.y = e.clientY;
    }

    function handleMouseLeave() {
        mouse.x = -1000;
        mouse.y = -1000;
    }

    function handleVisibilityChange() {
        if (document.hidden) {
            cancelAnimationFrame(animationFrameId);
        } else {
            animate();
        }
    }

    function updateWind() {
        const now = Date.now();
        if (now - windChangeTime > 4000) {
            // Sakura has slightly stronger winds than snow
            const windRange = isSakuraSeason ? 0.8 : 0.4;
            targetWind = Math.random() * windRange - (windRange / 2);
            windChangeTime = now;
        }
        
        globalWind += (targetWind - globalWind) * 0.01;
    }

    function animate() {
        ctx.clearRect(0, 0, width, height);
        
        updateWind();

        // Update and draw particles
        for (let i = 0; i < particles.length; i++) {
            particles[i].update();
            particles[i].draw();
        }

        animationFrameId = requestAnimationFrame(animate);
    }

    // Initialize once page or body is ready
    if (document.body) {
        init();
    } else {
        document.addEventListener('DOMContentLoaded', init);
    }
})();

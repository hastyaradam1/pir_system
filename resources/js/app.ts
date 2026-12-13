import '../css/app.css';


import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h, ref } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { initializeTheme } from './composables/useAppearance';
import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfToken = document.querySelector('meta[name="csrf-token"]');
if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken.getAttribute('content');
}

// Automatically retry the request if we hit a 419 CSRF Token mismatch error
window.axios.interceptors.response.use(
    (response) => response,
    async (error) => {
        if (error.response && error.response.status === 419 && !error.config._retry) {
            error.config._retry = true;
            try {
                // Fetch a fresh CSRF token
                await window.axios.get('/sanctum/csrf-cookie');
                
                // Remove the old hardcoded token so Axios uses the fresh XSRF-TOKEN cookie
                delete error.config.headers['X-CSRF-TOKEN'];
                delete window.axios.defaults.headers.common['X-CSRF-TOKEN'];
                
                // Retry the original request
                return window.axios.request(error.config);
            } catch (retryError) {
                // If the retry also fails, reload the page to refresh session state
                window.location.reload();
                return Promise.reject(retryError);
            }
        }
        
        // If it's a 419 and we already retried, reload to prevent infinite loop
        if (error.response && error.response.status === 419 && error.config._retry) {
            window.location.reload();
        }
        
        return Promise.reject(error);
    }
);

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';


// Global loader state
const isLoading = ref(false);


// Refresh CSRF token automatically when user comes back to the tab
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        window.axios.get('/sanctum/csrf-cookie').catch(() => {});
    }
});

// Handle Inertia 419 Page Expired errors globally
router.on('invalid', (event) => {
    if (event.detail.response.status === 419) {
        event.preventDefault();
        // If it's a 419, force a page reload instead of showing the error modal
        window.location.reload();
    }
});

// Inertia navigation events to show/hide the loader
router.on('start', (event: any) => {
    const visit = event?.detail?.visit;
    if (visit?.showProgress === false || visit?.headers?.['X-No-Loader'] === '1') {
        return;
    }
    isLoading.value = true;
    const loader = document.getElementById('route-loader');
    if (loader) loader.style.display = 'flex';
});


router.on('finish', () => {
    isLoading.value = false;
    const loader = document.getElementById('route-loader');
    if (loader) loader.style.display = 'none';
});


createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue')
        ),


    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        // This is the thin progress bar at the top of the page.
        color: '#4B5563',
    },
});


// --- NEW LOADER DESIGN ---


// 1. Create the main loader container element
const loaderDiv = document.createElement('div');
loaderDiv.id = 'route-loader';


loaderDiv.style.cssText = `
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5); /* A slightly darker, more modern overlay */
  backdrop-filter: blur(4px); /* Adds a nice blur effect to the background */
  z-index: 9999;
  align-items: center;
  justify-content: center;
`;


// 3. Define the HTML for the gradient ring loader and animated text
// Each dot is wrapped in a <span> to be animated individually.
loaderDiv.innerHTML = `
  <div class="loader-container">
    <div class="spinner-ring"></div>
    <div class="loader-text">
      <span class="dot">.</span>
      <span class="dot">.</span>
      <span class="dot">.</span>
      <span> چاوەڕوان بە</span>
    </div>
  </div>
`;


// 4. Define the CSS styles and animations for the loader
const style = document.createElement('style');
style.textContent = `
.loader-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 24px;
}


.spinner-ring {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  border: 4px solid rgba(255, 255, 255, 0.1);
  border-top-color: #3B82F6;
  border-right-color: #8B5CF6;
  animation: spin 1s cubic-bezier(0.68, -0.55, 0.265, 1.55) infinite;
}


.loader-text {
  color: #E5E7EB;
  font-family: nrt, sans-serif;
  font-size: 1.25rem;
  font-weight: 500;
  letter-spacing: 0.5px;
  display: flex;
  align-items: flex-end;
}

/* New styles for the bouncing dots */
.loader-text .dot {
    display: inline-block; /* Required for transform animation */
    animation: bounce 1.4s infinite ease-in-out both;
    margin: 0 1px;
}

.loader-text .dot:nth-of-type(2) {
  animation-delay: -0.32s;
}

.loader-text .dot:nth-of-type(3) {
  animation-delay: -0.16s;
}


@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* New keyframe animation for the text dots */
@keyframes bounce {
  0%, 80%, 100% {
    transform: translateY(0);
  }
  40% {
    transform: translateY(-6px);
  }
}
`;


document.head.appendChild(style);
document.body.appendChild(loaderDiv);


initializeTheme();

// --- Interactive Dot Canvas Effect ---
document.addEventListener('DOMContentLoaded', () => {
    const dotCanvas = document.getElementById('interactive-dots-bg') as HTMLCanvasElement;
    if (dotCanvas) {
        const ctx = dotCanvas.getContext('2d');
        
        let dots: any[] = [];
        let mouse = { x: -1000, y: -1000 };
        
        // Setup canvas size and dots
        function initDots() {
            dotCanvas.width = window.innerWidth;
            dotCanvas.height = window.innerHeight;
            dots = [];
            
            // Create grid of dots
            const spacing =   30;
            for (let x = spacing / 2; x < dotCanvas.width; x += spacing) {
                for (let y = spacing / 2; y < dotCanvas.height; y += spacing) {
                    dots.push({
                        baseX: x,
                        baseY: y,
                        x: x,
                        y: y,
                        radius: 1.5,
                        color: 'rgba(14, 165, 233, 0.1)' // Soft, faint blue dots
                    });
                }
            }
        }
        
        window.addEventListener('resize', initDots);
        
        document.addEventListener('mousemove', (e) => {
            mouse.x = e.clientX;
            mouse.y = e.clientY;
        });
        
        document.addEventListener('mouseleave', () => {
            mouse.x = -1000;
            mouse.y = -1000;
        });
        
        function animateDots() {
            if (!ctx) return;
            ctx.clearRect(0, 0, dotCanvas.width, dotCanvas.height);
            
            for (let i = 0; i < dots.length; i++) {
                let dot = dots[i];
                
                // Calculate distance to mouse
                let dx = mouse.x - dot.x;
                let dy = mouse.y - dot.y;
                let distance = Math.sqrt(dx * dx + dy * dy);
                
                // Interaction radius (reduced circle size)
                let maxDistance = 60;
                
                if (distance < maxDistance) {
                    // "Shake" or push away strongly
                    let force = (maxDistance - distance) / maxDistance;
                    let pushX = (dx / distance) * force * 15;
                    let pushY = (dy / distance) * force * 15;
                    
                    dot.x -= pushX;
                    dot.y -= pushY;
                } else {
                    // Return to base smoothly
                    dot.x -= (dot.x - dot.baseX) * 0.08;
                    dot.y -= (dot.y - dot.baseY) * 0.08;
                }
                
                // Draw dot
                ctx.beginPath();
                ctx.arc(dot.x, dot.y, dot.radius, 0, Math.PI * 2);
                ctx.fillStyle = dot.color;
                ctx.fill();
            }
            
            requestAnimationFrame(animateDots);
        }
        
        // Wait a small tick to ensure layout is done
        setTimeout(() => {
            initDots();
            animateDots();
        }, 100);
    }
});

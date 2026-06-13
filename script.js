// --- 1. موس سفارشی ---
const cursorDot = document.querySelector('.cursor-dot');
const cursorOutline = document.querySelector('.cursor-outline');

if(cursorDot && cursorOutline) {
    window.addEventListener('mousemove', (e) => {
        cursorDot.style.left = e.clientX + 'px';
        cursorDot.style.top = e.clientY + 'px';
        cursorOutline.animate({
            left: e.clientX + 'px',
            top: e.clientY + 'px'
        }, { duration: 400, fill: "forwards" });
    });
}

// --- 2. پارتیکل‌های پس‌زمینه ---
const canvas = document.getElementById('gaming-bg');
if(canvas) {
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    let particles = [];
    
    class Particle {
        constructor() {
            this.x = Math.random() * canvas.width;
            this.y = Math.random() * canvas.height;
            this.size = Math.random() * 2;
            this.speedX = Math.random() * 1 - 0.5;
            this.speedY = Math.random() * 1 - 0.5;
            this.color = '#00ff88';
        }
        update() {
            this.x += this.speedX; this.y += this.speedY;
            if (this.x < 0 || this.x > canvas.width) this.speedX *= -1;
            if (this.y < 0 || this.y > canvas.height) this.speedY *= -1;
        }
        draw() {
            ctx.fillStyle = this.color;
            ctx.beginPath(); ctx.arc(this.x, this.y, this.size, 0, Math.PI*2); ctx.fill();
        }
    }
    for(let i=0; i<50; i++) particles.push(new Particle());
    
    function animate() {
        ctx.clearRect(0,0,canvas.width,canvas.height);
        particles.forEach(p => { p.update(); p.draw(); });
        requestAnimationFrame(animate);
    }
    animate();
}

// --- 3. تابع Fetch Data (هوشمند) ---
async function fetchData(action, containerId, renderFunc) {
    const container = document.getElementById(containerId);
    if(!container) return;

    try {
        const response = await fetch(`api.php?action=${action}`);
        const text = await response.text();
        
        try {
            const data = JSON.parse(text);
            renderFunc(data, container);
        } catch(e) {
            console.warn("API returned non-JSON:", text);
            // container.innerHTML = '<p class="error">داده‌ای یافت نشد</p>';
        }
    } catch (err) {
        console.error("Fetch Error:", err);
    }
}

// --- 4. رندر کردن لیست‌ها ---
function renderRankings(data, container) {
    container.innerHTML = '';
    if(data.length === 0) { container.innerHTML = '<p>لیست خالی است</p>'; return; }
    
    data.forEach((p, i) => {
        const row = document.createElement('div');
        row.className = 'rank-row';
        row.innerHTML = `
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-weight:bold; color:var(--cyan)">#${i+1}</span>
                <span>${p.username}</span>
                <span style="font-size:0.8rem; color:#666; border:1px solid #333; padding:2px 5px; border-radius:4px;">${p.player_rank}</span>
            </div>
            <span style="color:var(--primary)">${p.xp_level} XP</span>`;
        container.appendChild(row);
    });
}

// اجرا
document.addEventListener('DOMContentLoaded', () => {
    fetchData('get_rankings', 'ranking-list', renderRankings);
});

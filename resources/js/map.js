// Module scripts run before DOMContentLoaded, when the views ask for their maps.
// Leaflet and the map tiles are only downloaded when the map is about to be seen.
window.whenMapVisible = (id, draw) => {
    const observer = new IntersectionObserver(async (entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;
        observer.disconnect();
        const { default: L } = await import('./leaflet.js');
        draw(L);
    }, { rootMargin: '400px' });

    observer.observe(document.getElementById(id));
};

document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('themeToggle');
    const body = document.body;
    function render(dark) {
        body.classList.toggle('dark-mode',dark);
        button?.setAttribute('aria-checked',String(dark));
    }
    render(localStorage.getItem('theme') === 'dark');
    if (!button) return;
    button.setAttribute('role','switch');
    button.setAttribute('aria-label',document.documentElement.lang === 'en' ? 'Dark mode' : 'Karanlık mod');
    button.innerHTML = '<span class="mode-track" aria-hidden="true"><span class="mode-knob"></span></span>';
    let timer;
    button.addEventListener('click', () => {
        const dark = !body.classList.contains('dark-mode');
        body.classList.add('mode-changing');
        render(dark);
        localStorage.setItem('theme',dark ? 'dark' : 'light');
        clearTimeout(timer);
        timer = setTimeout(()=>body.classList.remove('mode-changing'),330);
    });
});

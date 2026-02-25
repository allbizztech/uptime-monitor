/**
 * Dark Mode Toggle Logic
 * Handles theme switching, persistence, and system preference detection.
 */

const DarkMode = {
    toggleBtnId: 'dark-mode-toggle',
    storageKey: 'theme',
    
    init() {
        this.applySavedTheme();
        this.setupEventListeners();
    },

    getPreferredTheme() {
        const storedTheme = localStorage.getItem(this.storageKey);
        if (storedTheme) {
            return storedTheme;
        }
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    },

    setTheme(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem(this.storageKey, theme);
        this.updateToggleButton(theme);
    },

    toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        this.setTheme(newTheme);
    },

    applySavedTheme() {
        const theme = this.getPreferredTheme();
        this.setTheme(theme);
    },

    updateToggleButton(theme) {
        const btn = document.getElementById(this.toggleBtnId);
        if (!btn) return;
        
        const icon = btn.querySelector('i');
        if (icon) {
            if (theme === 'dark') {
                icon.classList.remove('bi-moon-stars-fill');
                icon.classList.add('bi-sun-fill');
            } else {
                icon.classList.remove('bi-sun-fill');
                icon.classList.add('bi-moon-stars-fill');
            }
        }
        btn.setAttribute('title', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        btn.setAttribute('aria-label', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
    },

    setupEventListeners() {
        // Wait for DOM to load to attach event listeners to buttons
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById(this.toggleBtnId);
            if (btn) {
                btn.addEventListener('click', () => this.toggleTheme());
                // Update button state on load
                this.updateToggleButton(document.documentElement.getAttribute('data-bs-theme'));
            }
        });

        // Listen for system preference changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            if (!localStorage.getItem(this.storageKey)) {
                this.setTheme(e.matches ? 'dark' : 'light');
            }
        });
    }
};

// Initialize immediately to prevent flash of wrong theme
DarkMode.init();

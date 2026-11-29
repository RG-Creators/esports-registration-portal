class CustomHeader extends HTMLElement {
    connectedCallback() {
        this.attachShadow({ mode: 'open' });
        this.shadowRoot.innerHTML = `
            <style>
                :host {
                    display: block;
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    z-index: 1000;
                    transition: all 0.3s ease;
                }
                
                .scrolled {
                    background-color: rgba(17, 24, 39, 0.95);
                    backdrop-filter: blur(10px);
                    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
                }
                
                .nav-link {
                    position: relative;
                }
                
                .nav-link::after {
                    content: '';
                    position: absolute;
                    bottom: -2px;
                    left: 0;
                    width: 0;
                    height: 2px;
                    background-color: #8099fa;
                    transition: width 0.3s ease;
                }
                
                .nav-link:hover::after {
                    width: 100%;
                }
                
                .mobile-menu {
                    max-height: 0;
                    overflow: hidden;
                    transition: max-height 0.3s ease-out;
                }
                
                .mobile-menu.open {
                    max-height: 1000px;
                    transition: max-height 0.5s ease-in;
                }
                
                @media (min-width: 1024px) {
                    .mobile-menu {
                        max-height: none !important;
                    }
                }
            </style>
            
            <header class="py-4 px-6 lg:px-12">
                <div class="container mx-auto flex justify-between items-center">
                    <a href="/" class="flex items-center">
                        <span class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-royal-300 to-royal-600">AnimeRoyale</span>
                    </a>
                    
                    <div class="hidden lg:flex items-center space-x-8">
                        <nav>
                            <ul class="flex space-x-6">
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Home</a></li>
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Categories</a></li>
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Trending</a></li>
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Characters</a></li>
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Seasons</a></li>
                                <li><a href="#" class="nav-link text-gray-300 hover:text-white">Top Picks</a></li>
                            </ul>
                        </nav>
                        
                        <div class="flex items-center space-x-4">
                            <button class="p-2 rounded-full hover:bg-gray-800 transition-colors">
                                <i data-feather="search" class="text-gray-300"></i>
                            </button>
                            <a href="#" class="px-4 py-2 bg-royal-600 hover:bg-royal-700 rounded-full text-sm font-medium transition-colors">Login</a>
                        </div>
                    </div>
                    
                    <button class="lg:hidden p-2 focus:outline-none" id="mobile-menu-button">
                        <i data-feather="menu" class="text-gray-300"></i>
                    </button>
                </div>
                
                <div class="mobile-menu lg:hidden bg-gray-900 mt-2 rounded-lg" id="mobile-menu">
                    <div class="px-6 py-4">
                        <nav>
                            <ul class="space-y-4">
                                <li><a href="#" class="block text-gray-300 hover:text-white">Home</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Categories</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Trending</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Characters</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Seasons</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Top Picks</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">News</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Gallery</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Reviews</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Community</a></li>
                                <li><a href="#" class="block text-gray-300 hover:text-white">Contact</a></li>
                            </ul>
                        </nav>
                        
                        <div class="mt-6 pt-6 border-t border-gray-800">
                            <a href="#" class="block w-full text-center px-4 py-2 bg-royal-600 hover:bg-royal-700 rounded-full text-sm font-medium transition-colors mb-3">Login</a>
                            <div class="flex justify-center space-x-4">
                                <button class="p-2 rounded-full hover:bg-gray-800 transition-colors">
                                    <i data-feather="search" class="text-gray-300"></i>
                                </button>
                                <button class="p-2 rounded-full hover:bg-gray-800 transition-colors">
                                    <i data-feather="user" class="text-gray-300"></i>
                                </button>
                                <button class="p-2 rounded-full hover:bg-gray-800 transition-colors">
                                    <i data-feather="heart" class="text-gray-300"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
        `;
        
        // Initialize mobile menu toggle
        const mobileMenuButton = this.shadowRoot.getElementById('mobile-menu-button');
        const mobileMenu = this.shadowRoot.getElementById('mobile-menu');
        
        mobileMenuButton.addEventListener('click', () => {
            mobileMenu.classList.toggle('open');
            const icon = mobileMenuButton.querySelector('i');
            if (mobileMenu.classList.contains('open')) {
                feather.icons['x'].toSvg().then(svg => {
                    icon.outerHTML = svg;
                });
            } else {
                feather.icons['menu'].toSvg().then(svg => {
                    icon.outerHTML = svg;
                });
            }
        });
        
        // Add scroll effect
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                this.shadowRoot.querySelector('header').classList.add('scrolled');
            } else {
                this.shadowRoot.querySelector('header').classList.remove('scrolled');
            }
        });
        
        // Initialize feather icons in shadow DOM
        feather.replace({ shadowRoot: this.shadowRoot });
    }
}

customElements.define('custom-header', CustomHeader);
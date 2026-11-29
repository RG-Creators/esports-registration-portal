class CustomFooter extends HTMLElement {
    connectedCallback() {
        this.attachShadow({ mode: 'open' });
        this.shadowRoot.innerHTML = `
            <style>
                :host {
                    display: block;
                    background-color: #111827;
                }
                
                .footer-link {
                    transition: color 0.2s ease, transform 0.2s ease;
                }
                
                .footer-link:hover {
                    color: #8099fa;
                    transform: translateX(4px);
                }
                
                .social-icon {
                    transition: all 0.3s ease;
                }
                
                .social-icon:hover {
                    background-color: #3b43ce;
                    transform: translateY(-3px);
                }
            </style>
            
            <footer class="pt-16 pb-8 px-6 lg:px-12">
                <div class="container mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
                        <div>
                            <h3 class="text-xl font-bold mb-6 bg-clip-text text-transparent bg-gradient-to-r from-royal-300 to-royal-600">AnimeRoyale</h3>
                            <p class="text-gray-400 mb-6">The ultimate premium anime experience with curated collections and exclusive content.</p>
                            <div class="flex space-x-4">
                                <a href="#" class="social-icon w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center">
                                    <i data-feather="twitter" class="text-gray-300"></i>
                                </a>
                                <a href="#" class="social-icon w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center">
                                    <i data-feather="facebook" class="text-gray-300"></i>
                                </a>
                                <a href="#" class="social-icon w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center">
                                    <i data-feather="instagram" class="text-gray-300"></i>
                                </a>
                                <a href="#" class="social-icon w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center">
                                    <i data-feather="youtube" class="text-gray-300"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div>
                            <h4 class="text-lg font-semibold mb-6">Navigation</h4>
                            <ul class="space-y-3">
                                <li><a href="#" class="footer-link text-gray-400">Home</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Categories</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Trending</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Characters</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Seasons</a></li>
                            </ul>
                        </div>
                        
                        <div>
                            <h4 class="text-lg font-semibold mb-6">Legal</h4>
                            <ul class="space-y-3">
                                <li><a href="#" class="footer-link text-gray-400">Terms of Service</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Privacy Policy</a></li>
                                <li><a href="#" class="footer-link text-gray-400">Cookie Policy</a></li>
                                <li><a href="#" class="footer-link text-gray-400">DMCA</a></li>
                                <li><a href="#" class="footer-link text-gray-400">GDPR</a></li>
                            </ul>
                        </div>
                        
                        <div>
                            <h4 class="text-lg font-semibold mb-6">Newsletter</h4>
                            <p class="text-gray-400 mb-4">Subscribe to get updates on new releases and special offers.</p>
                            <form class="flex">
                                <input type="email" placeholder="Your email" class="bg-gray-800 text-white px-4 py-2 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-royal-500 w-full">
                                <button type="submit" class="bg-royal-600 hover:bg-royal-700 px-4 py-2 rounded-r-lg transition-colors">
                                    <i data-feather="send" class="text-white"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="pt-8 border-t border-gray-800 flex flex-col md:flex-row justify-between items-center">
                        <p class="text-gray-500 text-sm mb-4 md:mb-0">© 2023 AnimeRoyale. All rights reserved.</p>
                        <div class="flex space-x-6">
                            <a href="#" class="text-gray-500 hover:text-gray-300 text-sm">Privacy Policy</a>
                            <a href="#" class="text-gray-500 hover:text-gray-300 text-sm">Terms of Service</a>
                            <a href="#" class="text-gray-500 hover:text-gray-300 text-sm">Contact Us</a>
                        </div>
                    </div>
                </div>
            </footer>
        `;
        
        // Initialize feather icons in shadow DOM
        feather.replace({ shadowRoot: this.shadowRoot });
    }
}

customElements.define('custom-footer', CustomFooter);
<!-- Footer Section -->
<footer class="text-slate-600 body-font bg-white border-t border-slate-200">
    <div class="container px-5 py-12 mx-auto">
        <div class="flex flex-wrap md:text-left text-center -mb-10 -mx-4">
            <!-- Company Info -->
            <div class="lg:w-1/4 md:w-1/2 w-full px-4 mb-10">
                <div class="flex title-font font-medium items-center md:justify-start justify-center text-slate-900 mb-6">
                    <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="h-10 w-10 object-contain">
                    <span class="ml-3 text-xl font-bold">Qslab <span class="text-brand-600">Sistemas</span></span>
                </div>
                <p class="mt-2 text-base text-slate-500">
                    Soluciones tecnológicas especializadas para laboratorios clínicos. Mejoramos la eficiencia y
                    precisión en el procesamiento de muestras y resultados.
                </p>
                <div class="mt-6">
                    <span class="inline-flex justify-center md:justify-start">
                        <a class="social-icon text-slate-500 hover:text-brand-600 mx-2">
                            <i aria-hidden="true" class="fab fa-facebook-f text-lg"></i>
                        </a>
                        <a class="social-icon text-slate-500 hover:text-brand-600 mx-2">
                            <i aria-hidden="true" class="fab fa-twitter text-lg"></i>
                        </a>
                        <a class="social-icon text-slate-500 hover:text-brand-600 mx-2">
                            <i aria-hidden="true" class="fab fa-linkedin-in text-lg"></i>
                        </a>
                        <a class="social-icon text-slate-500 hover:text-brand-600 mx-2">
                            <i aria-hidden="true" class="fab fa-instagram text-lg"></i>
                        </a>
                    </span>
                </div>
            </div>

            <!-- Solutions Links -->
            <div class="lg:w-1/4 md:w-1/2 w-full px-4 mb-10">
                <h2 class="title-font font-medium text-slate-900 tracking-widest text-sm mb-4">SOLUCIONES</h2>
                <nav class="mb-6">
                    <ul class="list-none space-y-3">
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Software de Laboratorio
                            </a>
                        </li>
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Plataforma Web Integradora
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Support Links -->
            <div class="lg:w-1/4 md:w-1/2 w-full px-4 mb-10">
                <h2 class="title-font font-medium text-slate-900 tracking-widest text-sm mb-4">SOPORTE</h2>
                <nav class="mb-6">
                    <ul class="list-none space-y-3">
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Centro de Ayuda
                            </a>
                        </li>
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Documentación
                            </a>
                        </li>
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Capacitaciones
                            </a>
                        </li>
                        <li>
                            <a class="footer-link text-slate-500 hover:text-brand-600 cursor-pointer flex items-center">
                                <i aria-hidden="true" class="fas fa-chevron-right text-xs text-brand-600 mr-2"></i>
                                Contactar Soporte
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Contact Info -->
            <div class="lg:w-1/4 md:w-1/2 w-full px-4 mb-10">
                <h2 class="title-font font-medium text-slate-900 tracking-widest text-sm mb-4">CONTACTO</h2>
                <div class="mb-6 space-y-3">
                    <p class="flex items-center text-slate-500">
                        <i aria-hidden="true" class="fas fa-map-marker-alt text-brand-600 mr-3"></i>
                        Av. Principal #123, Ciudad, Estado
                    </p>
                    <p class="flex items-center text-slate-500">
                        <i aria-hidden="true" class="fas fa-phone-alt text-brand-600 mr-3"></i>
                        +1 (234) 567-8900
                    </p>
                    <p class="flex items-center text-slate-500">
                        <i aria-hidden="true" class="fas fa-envelope text-brand-600 mr-3"></i>
                        info@labsoft.com
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Copyright Section -->
    <div class="border-t border-slate-200">
        <div class="container px-5 py-6 mx-auto flex items-center sm:flex-row flex-col">
            <p class="text-sm text-slate-500 sm:ml-6 sm:mt-0 mt-4">© {{ now()->year }} Qslab Sistemas —
                <a href="#" class="text-slate-600 ml-1" rel="noopener noreferrer" target="_blank">Todos los
                    derechos reservados</a>
            </p>
            <span class="inline-flex sm:ml-auto sm:mt-0 mt-4 justify-center sm:justify-start">
                <a class="text-slate-500">
                    <i aria-hidden="true" class="fab fa-facebook-f"></i>
                </a>
                <a class="ml-3 text-slate-500">
                    <i aria-hidden="true" class="fab fa-twitter"></i>
                </a>
                <a class="ml-3 text-slate-500">
                    <i aria-hidden="true" class="fab fa-instagram"></i>
                </a>
                <a class="ml-3 text-slate-500">
                    <i aria-hidden="true" class="fab fa-linkedin-in"></i>
                </a>
            </span>
        </div>
    </div>
</footer>

<!-- Header/Navigation -->
<header class="text-slate-600 body-font w-full bg-white/95 backdrop-blur border-b border-slate-200 fixed top-0 z-50">
    <div class="container mx-auto flex flex-wrap p-3 flex-col md:flex-row items-center">
        <div class="flex items-center justify-between w-full md:w-auto">
            <a href="{{ url('/') }}" class="flex title-font font-medium items-center text-slate-900 mb-0">
                <img src="{{ asset('plantilla/logo.png') }}" alt="{{ config('app.name') }}" class="h-10 w-10 object-contain">
                <span class="ml-3 text-xl font-bold">Qslab <span class="text-brand-600">Sistemas</span></span>
            </a>

            <!-- Mobile menu button -->
            <button id="mobile-menu-button" type="button" aria-label="Abrir menú" aria-controls="mobile-menu"
                aria-expanded="false"
                class="md:hidden rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-600">
                <svg class="w-6 h-6" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </div>

        <nav id="nav-menu"
            class="md:ml-auto md:mr-auto flex-wrap items-center text-base justify-center hidden md:flex">
            <a href="/#inicio" class="mr-5 hover:text-brand-600 font-medium">Inicio</a>            
            <a href="/#caracteristicas" class="mr-5 hover:text-brand-600 font-medium">Características</a>
            <a href="/#soluciones" class="mr-5 hover:text-brand-600 font-medium">Soluciones</a>
            <a href="/#contacto" class="mr-5 hover:text-brand-600 font-medium">Contacto</a>
            <a href="{{ url('consulta') }}" class="mr-5 hover:text-brand-600 font-medium">Consulta Resultados</a>
            <a href="{{ route('catalogo.index') }}" class="mr-5 hover:text-brand-600 font-medium">Catálogo</a>
        </nav>

        <div class="items-center text-base justify-center mt-4 md:mt-0 hidden md:flex">
            @if (Route::has('login'))
                @auth
                    <a href="{{ url('dashboard') }}"
                        class="inline-flex items-center bg-brand-600 text-white border-0 py-2 px-4 focus:outline-none hover:bg-brand-700 rounded-lg text-base">
                        Dashboard
                        <svg fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                            stroke-width="2" class="w-4 h-4 ml-1" viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7"></path>
                        </svg>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center bg-slate-50 border border-brand-600 text-brand-600 py-2 px-4 focus:outline-none hover:bg-brand-700 hover:text-white rounded-lg text-base mr-2">
                        Inicio de sesión
                    </a>
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center bg-brand-600 border-0 py-2 px-4 focus:outline-none hover:bg-brand-700 text-white rounded-lg text-base">
                        Registrarse
                    </a>
                @endauth
            @endif
        </div>
    </div>

    <!-- Mobile menu (hidden by default) -->
    <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-slate-200">
        <div class="container mx-auto py-4 px-4">
            <a href="/#inicio" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Inicio</a>
            <a href="/#caracteristicas" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Características</a>
            <a href="/#soluciones" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Soluciones</a>
            <a href="/#contacto" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Contacto</a>
            <a href="{{ url('consulta') }}" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Consulta Resultados</a>
            <a href="{{ route('catalogo.index') }}" class="block py-2 px-4 hover:bg-slate-100 rounded-lg">Catálogo</a>

            <div class="pt-4 mt-4 border-t border-slate-200">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('dashboard') }}"
                            class="block py-2 px-4 bg-brand-600 text-white text-center rounded-lg">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="block py-2 px-4 bg-slate-50 border border-brand-600 text-brand-600 text-center rounded-lg mb-2">
                            Inicio de sesión
                        </a>
                        <a href="{{ route('register') }}"
                            class="block py-2 px-4 bg-brand-600 text-white text-center rounded-lg">
                            Registrarse
                        </a>
                    @endauth
                @endif
            </div>
        </div>
    </div>
</header>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-button').addEventListener('click', function() {
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenu.classList.toggle('hidden');
        this.setAttribute('aria-expanded', String(!mobileMenu.classList.contains('hidden')));

        // Change icon based on menu state
        const iconSvg = this.querySelector('svg');
        if (mobileMenu.classList.contains('hidden')) {
            iconSvg.innerHTML = '<path d="M4 6h16M4 12h16M4 18h16"></path>';
        } else {
            iconSvg.innerHTML = '<path d="M6 18L18 6M6 6l12 12"></path>';
        }
    });

    // Close mobile menu when clicking on a link
    document.querySelectorAll('#mobile-menu a').forEach(link => {
        link.addEventListener('click', () => {
            document.getElementById('mobile-menu').classList.add('hidden');
            document.getElementById('mobile-menu-button').setAttribute('aria-expanded', 'false');
            document.getElementById('mobile-menu-button').querySelector('svg').innerHTML =
                '<path d="M4 6h16M4 12h16M4 18h16"></path>';
        });
    });
</script>

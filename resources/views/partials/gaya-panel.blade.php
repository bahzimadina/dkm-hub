{{-- Gaya bersama panel pengurus & posko (dipindah dari admin-sidebar + admin). --}}
<style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .material-symbols-outlined.filled {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Sidebar scrollbar */
        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #1e3547;
            border-radius: 4px;
        }

        .sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: #2d4f65;
        }

        /* Nav item active glow */
        .nav-item-active {
            background: linear-gradient(135deg, #1C3328, #1e5570) !important;
            border-left: 3px solid #D4A843 !important;
            color: #e2eef4 !important;
        }

        /* Collapsible group animation */
        [x-cloak] {
            display: none !important;
        }

        /* Topbar shadow */
        .topbar-shadow {
            box-shadow: 0 1px 4px rgba(15, 48, 64, 0.08), 0 2px 12px rgba(15, 48, 64, 0.04);
        }

        /* Badge pulse */
        @keyframes badge-pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        .badge-pulse {
            animation: badge-pulse 2s infinite;
        }
    
        /* --- gaya bersama dari layouts/admin (dulu shell kedua) --- */
.nav-link {
            position: relative;
            padding-bottom: 2px;
        }
.nav-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            width: 0;
            height: 2px;
            background-color: #003626;
            border-radius: 9999px;
            transition: width 0.25s ease, left 0.25s ease;
        }
.nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
            left: 0;
        }
.nav-link.active {
            color: #003626 !important;
            font-weight: 700;
        }
    </style>

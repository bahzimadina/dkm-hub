<?php

use App\Mcp\Servers\DkmHubServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| Rute MCP (Model Context Protocol)
|--------------------------------------------------------------------------
|
| Server lokal `dkm-hub` dipakai bot WhatsApp (Hermes) lewat stdio:
|   php artisan mcp:start dkm-hub
|
| Jalankannya DARI FOLDER PROYEK INI. Seluruh tool memakai jalur data dalam
| aplikasi (bukan jaringan/tunnel), jadi bot tetap hidup walau alamat publik
| sedang mati. Gerbang peran (super admin / marbot) tetap ditegakkan
| middleware `kas.write.admin` / `kas.write.tunai` / `kas.key` seperti web.
|
*/

Mcp::local('dkm-hub', DkmHubServer::class);

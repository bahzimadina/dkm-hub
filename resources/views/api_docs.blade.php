<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>DKM Hub API: Dokumentasi (Swagger UI)</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
    <style>
        html { box-sizing: border-box; overflow-y: scroll; }
        *, *:before, *:after { box-sizing: inherit; }
        body { margin: 0; background: #fafafa; }
        .topbar { background: #0f5132; color: #fff; padding: 12px 24px; font-family: sans-serif; display: flex; align-items: center; gap: 10px; }
        .topbar h1 { font-size: 18px; margin: 0; }
        .topbar small { opacity: .85; }
        #swagger-ui { padding: 16px; }
    </style>
</head>
<body>
    <div class="topbar">
        <h1>🕌 DKM Hub API</h1>
        <small>Dokumentasi OpenAPI: FR-API-01 (PRD v1.1)</small>
    </div>
    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-standalone-preset.js"></script>
    <script>
        window.onload = function () {
            window.ui = SwaggerUIBundle({
                url: '/docs/openapi.yaml',
                dom_id: '#swagger-ui',
                deepLinking: true,
                presets: [SwaggerUIBundle.presets.apis, SwaggerUIStandalonePreset],
                layout: 'StandaloneLayout',
            });
        };
    </script>
</body>
</html>

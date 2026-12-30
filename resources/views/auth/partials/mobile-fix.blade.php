<style>
    html, body {
        margin: 0;
        padding: 0;
        max-width: 100%;
        overflow-x: hidden;
        background-color: #eef2ff;
    }
    body.auth-page {
        min-height: 100vh;
        min-height: 100dvh;
    }
    body.auth-page #content,
    body.auth-page main {
        margin: 0 !important;
        padding: 0 !important;
        min-height: 0 !important;
        background: transparent !important;
    }
    .app-auth {
        width: 100%;
        min-height: 100vh;
        min-height: 100dvh;
        display: grid !important;
        place-items: center;
        padding: 16px 14px;
        box-sizing: border-box;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }
    .app-auth__card { margin: auto; width: 100%; }
    @media (max-width: 991.98px) {
        .app-auth { min-height: 100vh; min-height: 100dvh; padding: 14px 12px; }
        .app-auth__card { min-height: auto !important; display: block !important; }
        .app-auth__form { min-height: auto !important; padding: 24px 20px 20px !important; }
        .app-auth__brand { display: none !important; }
    }
</style>

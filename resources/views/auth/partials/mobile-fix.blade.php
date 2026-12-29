<style>
    html, body {
        margin: 0;
        padding: 0;
        max-width: 100%;
        overflow-x: hidden !important;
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
    }
    .app-auth__card { margin: auto; }
    @media (max-width: 900px) {
        .app-auth { min-height: 100vh; min-height: 100dvh; padding: 16px 14px; }
        .app-auth__card { min-height: auto !important; }
        .app-auth__form { min-height: auto !important; }
        .app-auth__brand { display: none !important; }
    }
</style>

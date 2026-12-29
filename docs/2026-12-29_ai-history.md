# Historial del projecte i de les converses amb l'IA

Aquest document recull el context, els prompts de l'usuari, les decisions i les accions fetes el 29 de desembre de 2026 al projecte `turisme-livewire`.

## 29 de desembre de 2026

### Prompts de l'usuari (registre cronològic)

1. `Hola Ia`
2. `Entens el caralà?`
3. `Ok. Cal que et llegeixis primer l'arxiu situat al ./docs/2026.12.15_ai-hiory-md`
4. `Primer el que vull, es que desis en un nou fitxer que anomenaràs 2026-12-29_ai-history.md la nostre conversa`
5. `Si, al final acrualirzarem la conversa. Pero també vull que tinguis clar que aquest es un proyecte nou que herederá funcionalitats del proyecte situal a E:laragon/www/ecommerce-livewire. El veus? O he d'alguna manera incloure'l al workspace?`
6. `Primer caldria configurar Laravel Boost.`
7. `Ajusta la ruta de php. Traballarem alb bootstrap, no amb tailwind`
8. `Pots baixar-te la skill de boostrap?`
9. `Si, creala, si us plau`
10. `verificar i revisar turisme-livewire`
11. `Podria veure la web, tal com está a turisme-livewere.test? Tinc laragon2 iniciat`
12. `no facis res d'aixó encara. Caldria pujar-lo a github`
13. `EL repositori es https://github.com/TonMallol/turisme.git`
14. `Uauuu! Estic inmpressionat!`
15. `Ho deixem per avui. Demà analitzarem la secció de vols del projecte antic i tratarem de replicar-lo al nou. Desa els promps al arxiu historic de'avui`

### Resum del que s'ha fet i decisions preses

1. **Context i referència del projecte antic:**
   - S'ha llegit `docs/2026-12-15_ai-history.md` (fitxer real corresponent a `2026.12.15_ai-hiory-md`).
   - S'ha confirmat que l'IA té accés directe (només lectura) a `E:\laragon\www\ecommerce-livewire`, sense necessitat d'afegir-lo al workspace.
   - Nota: dins de `E:\laragon\www\ecommerce-livewire` també existeixen `ecommerce-livewire-final` i `turisme-livewire.no`; s'ha acordat usar l'arrel com a referència tret que s'indiqui el contrari.

2. **Configuració de Laravel Boost:**
   - `laravel/boost` (`2.11.1`) ja estava instal·lat, però només configurat per a `claude_code`.
   - S'ha afegit `antigravity` a `boost.json` (mantenint `claude_code`) i s'ha executat `artisan boost:install --no-interaction` amb PHP 8.5.9.
   - S'han actualitzat `AGENTS.md` i `CLAUDE.md` amb 8 directrius (`boost`, `deployments`, `foundation`, `laravel/core`, `livewire/core`, `php`, `phpunit/core`, `pint/core`) i 5 skills (`deploying-to-cloud`, `infer-conventions`, `laravel-best-practices`, `livewire-development`, `testing-best-practices`).
   - S'ha actualitzat la comanda de `laravel-boost` tant a `.agents/mcp_config.json` com a `.mcp.json` a `E:/laragon2/bin/php/php-8.5.9-Win32-vs17-x64/php.exe` (verificat amb `artisan boost:mcp --help`), perquè el PHP global de Windows continua sent `8.1.12`.
   - *Recordatori:* si es torna a executar `php artisan boost:install`, podria tornar a posar `"command": "php"`.

3. **Decisió de frontend (Bootstrap 5.3 en comptes de Tailwind CSS):**
   - S'ha decidit treballar amb **Bootstrap 5.3.9** i **no** amb Tailwind CSS (canvi respecte a l'historial del 15/12).
   - Al Marketplace no hi havia cap skill de Bootstrap i les skills oficials de `twbs/bootstrap` apunten a Bootstrap 6 (alpha), incompatible amb Bootstrap 5.3.9.
   - S'ha creat la skill local `bootstrap-5-development` a:
     - `.agents/skills/bootstrap-5-development/SKILL.md`
     - `.claude/skills/bootstrap-5-development/SKILL.md`

4. **Verificació de `turisme-livewire`:**
   - **Entorn Laragon2:** PHP `8.5.9` (`E:\laragon2\bin\php\php-8.5.9-Win32-vs17-x64\php.exe`), Composer (`E:\laragon2\bin\composer\composer.phar`) i Node.js `v22.22.0` (`E:\laragon2\bin\nodejs\node-v22\node.exe`).
   - **Entorn global Windows (no modificat):** `php` és `8.1.12`, `composer` usa PHP `8.1.12`, i `node`/`npm` no estan al `PATH` global.
   - **Stack real instal·lat:** Laravel `13.47.0`, Livewire `4.4.13`, Laravel Boost `2.11.1`, PHPUnit `12.5.48`, Pint `1.32.4`, Pail `1.3.0`, Pao `1.1.6`, Tinker `3.2.0`, Bootstrap `^5.3.9`, `@popperjs/core ^2.11.8`, Vite `^8.0.0`, `laravel-vite-plugin ^3.1`.
   - **Assets Vite:** `resources/css/app.css` i `resources/js/app.js` ja carreguen Bootstrap (`window.bootstrap`) i `public/build/manifest.json` està compilat.
   - **Base de dades (`.env`):** ja configurada amb **MySQL** (`127.0.0.1:3306`, BD `turisme`, usuari `root`), no SQLite com constava el 15/12. Les 3 migracions base (`users`, `cache`, `jobs`) estan executades.
   - **Tests:** `phpunit.xml` usa SQLite `:memory:`. Resultat: `2/2` tests passats (`2 assertions`).
   - **Rutes:** `14` en total (`/`, `/up`, `_boost/browser-logs`, `storage/*` i rutes internes de Livewire 4).
   - **Previsualització web:** comprovada `http://turisme-livewire.test` al navegador amb Laragon2 (`200 OK`, CSS i JS compilats carregats correctament, mostra `<h1>Laravel</h1>`).

5. **Repositori GitHub:**
   - Inicialitzat Git localment a la branca `main`.
   - Remote `origin`: `https://github.com/TonMallol/turisme.git`.
   - Commit inicial `c0bdb73` (*"Initial commit: Laravel 13, Livewire 4, Bootstrap 5.3, Boost setup"*, 140 fitxers), excloent `.env`, `vendor/`, `node_modules/` i `public/build/`.
   - Pujat a `origin/main`.
   - Nota: `.mcp.json`, `.agents/mcp_config.json` i `turisme-livewire.code-workspace` han quedat versionats; si més endavant es treballa des d'un altre equip es pot valorar ignorar-los.

### Pendent / Pla per a demà

- Analitzar la secció de vols (`flights`) del projecte antic a `E:\laragon\www\ecommerce-livewire`.
- Dissenyar i començar a replicar la funcionalitat de vols a `turisme-livewire` amb arquitectura neta (Laravel 13, Livewire 4, Bootstrap 5.3, servei/DTO per a l'API amb claus al `.env`, i tests PHPUnit).
- Més endavant (quan es decideixi): ajustar `.env` (`APP_URL=http://turisme-livewire.test`, `APP_NAME`, `APP_LOCALE=ca`) i crear el layout base Bootstrap.

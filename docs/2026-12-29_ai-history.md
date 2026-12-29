# Historial del projecte i de les converses amb l'IA

Aquest document recull el context i el registre de la conversa mantinguda el 29 de desembre de 2026 sobre el projecte `turisme-livewire`.

## 29 de desembre de 2026

### Resum de la conversa

1. **Salutació inicial i idioma:**
   - L'usuari ha saludat i ha preguntat si l'IA entén el català (`"Entens el caralà?"`).
   - L'IA ha confirmat que entén i parla català i s'ha posat a disposició per treballar en el projecte.

2. **Lectura de l'historial anterior:**
   - L'usuari ha demanat llegir el fitxer `./docs/2026.12.15_ai-hiory-md`.
   - En revisar el directori `docs/`, s'ha localitzat i llegit el fitxer real `docs/2026-12-15_ai-history.md`.
   - L'IA ha resumit el context del projecte:
     - **Origen:** migració i reconstrucció neta de `E:\laragon\www\ecommerce-livewire` (Laravel 10 + Livewire 3) a `E:\laragon2\www\turisme-livewire`.
     - **Stack objectiu:** Laravel 13, Livewire 4, Tailwind CSS amb Vite, PHPUnit 12 i PHP 8.5.9 (`E:\laragon2\bin\php\php-8.5.9-Win32-vs17-x64\php.exe`), sense modificar el PHP global de Windows.
     - **Decisions principals:** esquelet net, sense importar encara la base de dades MySQL `ecommerce_livewire` (ara SQLite), credencials d'API sempre al `.env`, i arquitectura modular/provable.
     - **Primer mòdul:** `flights` (cercador de vols), que servirà de plantilla per a hotels, creuers, excursions i altres serveis turístics.
     - **Pendents registrats a 15/12/2026:** verificació de l'entorn a la nova ubicació, instal·lació de Livewire 4 i Tailwind CSS, ajust de PHPUnit, creació del mòdul de vols i configuració/migració posterior de la BD.
   - L'IA ha mencionat també que `AGENTS.md` indica configurar Laravel Boost abans de fer canvis a l'aplicació, i ha preguntat per quin pas es volia començar.

3. **Registre d'aquesta conversa:**
   - L'usuari ha demanat desar la conversa actual en un nou fitxer `docs/2026-12-29_ai-history.md`.

### Estat actual i següents passos

- No s'han fet canvis al codi font ni a les dependències de l'aplicació.
- Pendent decidir el següent pas (verificació de l'entorn PHP 8.5.9 / Composer / Laravel, instal·lació de Laravel Boost segons `AGENTS.md`, Livewire 4, Tailwind CSS, etc.).

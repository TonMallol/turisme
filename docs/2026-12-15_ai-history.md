# Historial del projecte i de les converses amb Copilot

Aquest document recull el context, les decisions i els passos acordats durant
la creació del projecte `turisme-livewire`.

## 15 de desembre de 2026

### Context inicial

El projecte original es troba a `E:\laragon\www\ecommerce-livewire` i és una
aplicació Laravel 10 amb Livewire 3. El codi està encara en desenvolupament i
conté diverses rutes que no són funcionals.

La funcionalitat principal analitzada és:

- Una botiga de productes a `/shop`.
- Un cercador de vols a `/flights`.
- Components inicials de hotels, encara no funcionals.
- La idea de continuar amb altres tipus de servei: hotels, creuers,
  excursions i altres activitats turístiques.

### Diagnosi del projecte anterior

El projecte original s'ha considerat massa acotat i difícil de reutilitzar.
Les principals observacions són:

- Hi ha rutes experimentals i components sense ús.
- La ruta `/flights` s'ha utilitzat com a base de referència.
- La consulta de vols està acoblada al component que mostra els resultats.
- La clau d'accés de l'API externa estava escrita directament al codi i
  hauria d'estar en variables d'entorn.
- Hi ha codi comentat i diverses implementacions duplicades o incompletes.
- Els filtres i la persistència de les cerques poden ser més clars si es
  separen en serveis i components amb responsabilitats concretes.

### Objectiu del nou projecte

Crear un projecte nou i net a:

`E:\laragon2\www\turisme-livewire`

Amb aquestes tecnologies:

- Laravel en la versió més recent compatible.
- Livewire.
- Tailwind CSS.
- PHPUnit.
- PHP 8.5.9.

La primera funcionalitat a implementar serà el cercador de vols. Aquesta
funcionalitat servirà de plantilla per als futurs mòduls de hotels, creuers,
excursions i altres serveis turístics.

### Decisions acordades

- El nou projecte es crearà en un directori independent.
- La base de dades antiga no s'importarà inicialment.
- La base de dades eventualment serà la mateixa que la del projecte anterior,
  però aquesta migració es farà en una fase posterior.
- El projecte es generarà amb PHP 8.5.9 de `E:\laragon2`, sense canviar el PHP
  global de Windows ni els altres projectes.
- El projecte inicialment serà un esquelet net, sense portar el codi marcat
  del projecte anterior.
- El mòdul `flights` s'haurà de reconstruir amb una arquitectura més clara,
  valida i provable.
- Les credencials i claus d'API s'han de guardar en `.env`, mai al codi font.
- El projecte ha de disposar de proves PHPUnit.

### Creació del projecte

El PHP actiu del sistema era inicialment PHP 8.1.12, i el sistema disposava
també de PHP 8.2. Aquesta versió no permetia instal·lar la versió més recent
de Laravel.

S'ha localitzat una segona instal·lació de Laragon a:

`E:\laragon2`

La instal·lació conté diferents versions de PHP, entre elles PHP 8.5.9.
S'ha utilitzat el binari:

`E:\laragon2\bin\php\php-8.5.9-Win32-vs17-x64\php.exe`

El projecte es va generar inicialment a:

`E:\laragon\www\ecommerce-livewire\turisme-livewire`

Després es va desplaçar manualment a:

`E:\laragon2\www\turisme-livewire`

No cal moure la base de dades per fer aquest desplaçament, sempre que tota la
carpeta es mogui juntament i no hi hagi processos que l'estiguin utilitzant.

### Estat actual

El nou projecte ja conté:

- Laravel 13.
- PHP `^8.3` al manifest de Composer.
- PHPUnit 12.
- Laravel Tinker.
- Laravel Pint.
- Laravel Pail.
- Laravel Pao.
- Configuració inicial de Vite.
- Fitxer `.env` local.
- Dependències instal·lades a `vendor`.

Encara no s'han instal·lat ni configurat:

- Livewire.
- Tailwind CSS.
- La configuració definitiva de la base de dades.
- El mòdul de vols.
- Les proves específiques del cercador de vols.

### Base de dades

La configuració inicial generada per Laravel utilitza SQLite. La base de dades
existent del projecte anterior utilitza MySQL i té el nom
`ecommerce_livewire`.

La migració de dades i la configuració de MySQL es deixaran per després.
Quan es faci, caldrà decidir si:

- S'utilitza la mateixa base de dades i s'afegeixen les noves taules.
- Es crea una base de dades nova amb les mateixes dades importades.
- Es fa una migració gradual dels models i de les dades.

### Arquitectura prevista

La implementació futura del cercador de vols hauria de separar:

- La pàgina Livewire que representa la cerca.
- El formulari de cerca i la seva validació.
- El servei que consulta l'API externa.
- El DTO o la representació de cada oferta de vol.
- El component que mostra els resultats.
- Els models i migracions que guarden les cerques i els resultats.
- Els tests de validació, consulta i renderització.

Aquest mateix patró es podrà reutilitzar per a:

- Hotels.
- Creuers.
- Excursions.
- Altres serveis turístics.

### Proxims passos

1. Verificar que el projecte funciona des de la nova ubicació.
2. Instalar Livewire 4 i configurar-lo per a Laravel 13.
3. Instal·lar i configurar Tailwind CSS amb Vite.
4. Revisar i ajustar la configuració de PHPUnit.
5. Crear una estructura inicial per al mòdul `flights`.
6. Definir la configuració i el contracte de l'API de vols.
7. Migrar o recrear les taules necessàries.
8. Implementar la cerca, els resultats i les proves.
9. Repetir l'estructura per als altres tipus de servei.

### Notes sobre aquest historial

Aquest fitxer és un registre manual del context del projecte. La conversa
original de Copilot no es trasllada automàticament quan es mou una carpeta.
Els canvis importants, decisions i prompts haurien d'anar-se registrant aquí
per conservar el context entre sessions.

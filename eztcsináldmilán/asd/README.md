# Kamrapp – Node.js + Express + MySQL

Ez a verzió a PHP-s `login.php` POST helyett Express API-t használ, így megszűnik a `Cannot POST /login.php` hiba.

## Mappastruktúra

```text
Kamrapp/
├── package.json
├── server.js
├── routes/
│   └── routes.js
├── controller/
│   └── controller.js
├── model/
│   └── model.js
└── public/
    ├── index.html
    ├── register.html
    ├── vevo.html
    └── futar.html
```

## Indítás

1. Másold át a fenti mappastruktúrát a projektedbe. A `routes`, `controller` és `model` mappákban cseréld a korábbi fájlokat az új változatokra.
2. A korábbi PHP-s bejelentkezési űrlap helyett a `public/index.html` fájlt használd.
3. A projekt főmappájában futtasd:

```bash
npm install
npm start
```

4. Böngészőben nyisd meg: `http://localhost:3000`
5. A MySQL-ben előtte futtasd le a meglévő `kamrapp` adatbázis SQL-sémáját.

## Alapértelmezett adatbázis-beállítások

- Host: `localhost`
- Port: `3306`
- Felhasználó: `root`
- Jelszó: üres
- Adatbázis: `kamrapp`

Környezeti változókkal felülírhatók: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`.

## API

- `POST /api/auth/login` – bejelentkezés
- `POST /api/auth/register` – regisztráció
- `GET /api/auth/me` – aktuális munkamenet
- `POST /api/auth/logout` – kijelentkezés
- `GET /api/products` – a bejelentkezett felhasználó saját termékei

A meglévő SQL `nev` oszlopa szolgál belépési névként, mert a táblában nincs külön `felhasznalonev` mező. A regisztrált `user_id` értéket a modell a meglévő táblában kiosztja; a felhasználói rekordokhoz nem kell külön táblát létrehozni.

A régi adatbázis mintarekordjaiban sima szöveges jelszó szerepel. A belépés ezeket elfogadja, majd sikeres belépéskor bcrypt hash-re cseréli. Az új regisztrációk eleve bcrypt hash-t mentenek.

## Megjegyzések

- A `vevo.html` a bejelentkezett vevő saját `termekek` rekordjait táblázatban jeleníti meg.
- A `futar.html` jelenleg a futár belépési céloldala. A feltöltött adatbázisban még nincs futárrendelés-tábla, ezért rendeléslista nem jeleníthető meg.
- Fejlesztéshez az Express beépített memória-session tárolója megfelelő lehet, éles használathoz tartós session store, HTTPS és egyedi `SESSION_SECRET` szükséges.
- A régi `login.php`, `register.php`, `db.php` fájlokat ez a Node.js rendszer nem használja.

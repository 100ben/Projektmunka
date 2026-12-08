const bcrypt = require("bcryptjs");
const model = require("../model/model");

const VALID_ROLES = ["v", "f"];
const BCRYPT_HASH = /^\$2[aby]\$/;

function publicUser(user) {
  return {
    user_id: Number(user.user_id),
    felhasznalo_tipus: user.felhasznalo_tipus,
    nev: user.nev,
    szuletesi_datum: user.szuletesi_datum,
    kiszallitasi_hely: user.kiszallitasi_hely,
  };
}

async function passwordMatches(plainPassword, storedPassword) {
  // Az adatbázis jelenlegi mintarekordjai sima szöveges jelszavakat tartalmaznak.
  // Belépéskor ezeket ellenőrizzük, majd azonnal bcrypt hash-re cseréljük.
  if (BCRYPT_HASH.test(storedPassword)) {
    // A korábbi PHP password_hash() által készített $2y$ hash-eket is kezeljük.
    const normalizedHash = storedPassword.startsWith("$2y$")
      ? `$2b$${storedPassword.slice(4)}`
      : storedPassword;
    return bcrypt.compare(plainPassword, normalizedHash);
  }

  return plainPassword === storedPassword;
}

exports.login = async (req, res, next) => {
  try {
    const nev = String(req.body.nev || "").trim();
    const jelszo = String(req.body.jelszo || "");
    const felhasznaloTipus = String(req.body.felhasznalo_tipus || "");

    if (!nev || !jelszo || !VALID_ROLES.includes(felhasznaloTipus)) {
      return res.status(400).json({
        success: false,
        message: "Add meg a nevedet, jelszavadat és a felhasználó típusát.",
      });
    }

    const user = await model.findUserByNameAndType(nev, felhasznaloTipus);
    if (!user || !(await passwordMatches(jelszo, String(user.jelszo)))) {
      return res.status(401).json({
        success: false,
        message: "Hibás felhasználónév, jelszó vagy felhasználói típus.",
      });
    }

    // Régi, sima szöveges jelszó migrálása biztonságos bcrypt hash-re.
    if (!BCRYPT_HASH.test(String(user.jelszo))) {
      const passwordHash = await bcrypt.hash(jelszo, 12);
      await model.updatePasswordHash(user.user_id, passwordHash);
    }

    await new Promise((resolve, reject) => {
      req.session.regenerate((error) => (error ? reject(error) : resolve()));
    });

    req.session.user = publicUser(user);

    return res.status(200).json({
      success: true,
      message: "Sikeres bejelentkezés.",
      user: req.session.user,
      redirectUrl: felhasznaloTipus === "f" ? "/futar.html" : "/vevo.html",
    });
  } catch (error) {
    return next(error);
  }
};

exports.register = async (req, res, next) => {
  try {
    const nev = String(req.body.nev || "").trim();
    const szuletesiDatum = String(req.body.szuletesi_datum || "").trim();
    const kiszallitasiHely = String(req.body.kiszallitasi_hely || "").trim();
    const jelszo = String(req.body.jelszo || "");
    const jelszoUjra = String(req.body.jelszo_ujra || "");
    const felhasznaloTipus = String(req.body.felhasznalo_tipus || "");

    if (!nev || !szuletesiDatum || !kiszallitasiHely || !jelszo || !jelszoUjra) {
      return res.status(400).json({ success: false, message: "Minden mező kitöltése kötelező." });
    }
    if (!VALID_ROLES.includes(felhasznaloTipus)) {
      return res.status(400).json({ success: false, message: "Válassz vevő vagy futár szerepkört." });
    }
    if (nev.length > 100 || kiszallitasiHely.length > 255) {
      return res.status(400).json({ success: false, message: "A név vagy a cím túl hosszú." });
    }
    if (jelszo.length < 8) {
      return res.status(400).json({ success: false, message: "A jelszónak legalább 8 karakter hosszúnak kell lennie." });
    }
    if (jelszo !== jelszoUjra) {
      return res.status(400).json({ success: false, message: "A két jelszó nem egyezik." });
    }

    const date = new Date(`${szuletesiDatum}T00:00:00.000Z`);
    const today = new Date(`${new Date().toISOString().slice(0, 10)}T00:00:00.000Z`);
    const validDate = /^\d{4}-\d{2}-\d{2}$/.test(szuletesiDatum) &&
      !Number.isNaN(date.getTime()) &&
      date.toISOString().slice(0, 10) === szuletesiDatum &&
      date <= today;

    if (!validDate) {
      return res.status(400).json({
        success: false,
        message: "Adj meg egy érvényes, nem jövőbeli születési dátumot.",
      });
    }

    const passwordHash = await bcrypt.hash(jelszo, 12);
    await model.createUser({
      nev,
      felhasznaloTipus,
      szuletesiDatum,
      kiszallitasiHely,
      passwordHash,
    });

    return res.status(201).json({
      success: true,
      message: "Sikeres regisztráció! Most már bejelentkezhetsz.",
    });
  } catch (error) {
    if (error.code === "DUPLICATE_USER") {
      return res.status(409).json({ success: false, message: error.message });
    }
    return next(error);
  }
};

exports.getCurrentUser = (req, res) => {
  if (!req.session.user) {
    return res.status(401).json({ success: false, message: "Nem vagy bejelentkezve." });
  }
  return res.json({ success: true, user: req.session.user });
};

exports.logout = (req, res, next) => {
  req.session.destroy((error) => {
    if (error) return next(error);
    res.clearCookie("kamrapp.sid");
    return res.json({ success: true, message: "Sikeres kijelentkezés." });
  });
};

exports.getProducts = async (req, res, next) => {
  try {
    const products = await model.getProductsByUserId(req.session.user.user_id);
    return res.status(200).json({ success: true, count: products.length, data: products });
  } catch (error) {
    return next(error);
  }
};

exports.requireAuth = (req, res, next) => {
  if (!req.session.user) {
    return res.status(401).json({ success: false, message: "A művelethez be kell jelentkezned." });
  }
  next();
};

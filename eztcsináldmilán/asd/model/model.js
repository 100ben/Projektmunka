const mysql = require("mysql2/promise");

// Kapcsolat a meglévő kamrapp adatbázishoz.
const db = mysql.createPool({
  host: process.env.DB_HOST || "localhost",
  port: Number(process.env.DB_PORT || 3306),
  user: process.env.DB_USER || "root",
  password: process.env.DB_PASSWORD || "",
  database: process.env.DB_NAME || "kamrapp",
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0,
  charset: "utf8mb4",
});

async function findUserByNameAndType(nev, felhasznaloTipus) {
  const [rows] = await db.execute(
    `SELECT user_id, felhasznalo_tipus, nev, szuletesi_datum,
            kiszallitasi_hely, jelszo
       FROM felhasznalok
      WHERE nev = ? AND felhasznalo_tipus = ?
      LIMIT 1`,
    [nev, felhasznaloTipus]
  );

  return rows[0] || null;
}

async function updatePasswordHash(userId, passwordHash) {
  await db.execute(
    "UPDATE felhasznalok SET jelszo = ? WHERE user_id = ?",
    [passwordHash, userId]
  );
}

/**
 * Új felhasználó létrehozása.
 * A feltöltött SQL-ben a user_id PRIMARY KEY, de nincs AUTO_INCREMENT.
 * Ezért MySQL GET_LOCK segítségével biztonságosan osztunk ki új azonosítót.
 */
async function createUser({ nev, felhasznaloTipus, szuletesiDatum, kiszallitasiHely, passwordHash }) {
  const connection = await db.getConnection();
  let lockAcquired = false;
  let transactionStarted = false;

  try {
    const [lockRows] = await connection.query(
      "SELECT GET_LOCK('kamrapp_user_id_lock', 10) AS acquired"
    );
    lockAcquired = Number(lockRows[0]?.acquired) === 1;

    if (!lockAcquired) {
      const error = new Error("Nem sikerült új felhasználói azonosítót lefoglalni.");
      error.code = "USER_ID_LOCK_FAILED";
      throw error;
    }

    await connection.beginTransaction();
    transactionStarted = true;

    const [existingUsers] = await connection.execute(
      `SELECT user_id FROM felhasznalok
        WHERE nev = ? AND felhasznalo_tipus = ?
        LIMIT 1`,
      [nev, felhasznaloTipus]
    );

    if (existingUsers.length > 0) {
      const error = new Error("Ezzel a névvel és felhasználói típussal már létezik fiók.");
      error.code = "DUPLICATE_USER";
      throw error;
    }

    const [idRows] = await connection.query(
      "SELECT COALESCE(MAX(user_id), 0) + 1 AS nextId FROM felhasznalok"
    );
    const userId = Number(idRows[0].nextId);

    await connection.execute(
      `INSERT INTO felhasznalok
        (user_id, felhasznalo_tipus, nev, szuletesi_datum, kiszallitasi_hely, jelszo)
       VALUES (?, ?, ?, ?, ?, ?)`,
      [userId, felhasznaloTipus, nev, szuletesiDatum, kiszallitasiHely, passwordHash]
    );

    await connection.commit();
    transactionStarted = false;
    return userId;
  } catch (error) {
    if (transactionStarted) {
      try {
        await connection.rollback();
      } catch (_) {
        // A kapcsolat hibája esetén a MySQL lezáráskor visszagörgeti a tranzakciót.
      }
    }
    throw error;
  } finally {
    if (lockAcquired) {
      try {
        await connection.query("SELECT RELEASE_LOCK('kamrapp_user_id_lock')");
      } catch (_) {
        // A kapcsolat lezárásakor a MySQL is feloldja a név szerinti zárat.
      }
    }
    connection.release();
  }
}

async function getProductsByUserId(userId) {
  const [rows] = await db.execute(
    `SELECT user_id, termek_nev, lejarat, allergenek, vegan_e, mennyiseg, mertekegyseg
       FROM termekek
      WHERE user_id = ?
      ORDER BY lejarat IS NULL, lejarat ASC, termek_nev ASC`,
    [userId]
  );

  return rows;
}

module.exports = {
  db,
  findUserByNameAndType,
  updatePasswordHash,
  createUser,
  getProductsByUserId,
};

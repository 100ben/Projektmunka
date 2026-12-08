const mysql = require("mysql2/promise");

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

async function getAllProducts() {
  const [rows] = await db.execute(`
    SELECT
      user_id,
      termek_nev,
      lejarat,
      allergenek,
      vegan_e,
      mennyiseg,
      mertekegyseg
    FROM termekek
    ORDER BY lejarat IS NULL, lejarat ASC, termek_nev ASC
  `);

  return rows;
}

module.exports = {
  getAllProducts,
  db,
};

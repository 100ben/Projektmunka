const path = require("path");
const express = require("express");
const session = require("express-session");
const apiRoutes = require("./routes/routes");

const app = express();
const PORT = Number(process.env.PORT || 3000);
const isProduction = process.env.NODE_ENV === "production";
const sessionSecret = process.env.SESSION_SECRET || "kamrapp-local-development-secret-change-this";

if (isProduction && sessionSecret === "kamrapp-local-development-secret-change-this") {
  throw new Error("Éles környezetben állíts be egyedi SESSION_SECRET környezeti változót.");
}

app.disable("x-powered-by");
app.use(express.json({ limit: "20kb" }));
app.use(express.urlencoded({ extended: false, limit: "20kb" }));

app.use(session({
  name: "kamrapp.sid",
  secret: sessionSecret,
  resave: false,
  saveUninitialized: false,
  cookie: {
    httpOnly: true,
    sameSite: "lax",
    secure: isProduction,
    maxAge: 1000 * 60 * 60 * 8,
  },
}));

app.use("/api", apiRoutes);
app.use(express.static(path.join(__dirname, "public")));

app.get("/", (req, res) => res.sendFile(path.join(__dirname, "public", "index.html")));

app.use((req, res) => {
  res.status(404).json({ success: false, message: "A keresett oldal vagy útvonal nem található." });
});

app.use((error, req, res, next) => {
  console.error("Kamrapp server error:", error);
  if (res.headersSent) return next(error);
  return res.status(500).json({
    success: false,
    message: "Szerverhiba történt. Ellenőrizd az adatbázis-kapcsolatot és a szerver naplóját.",
  });
});

app.listen(PORT, () => {
  console.log(`Kamrapp szerver fut: http://localhost:${PORT}`);
});

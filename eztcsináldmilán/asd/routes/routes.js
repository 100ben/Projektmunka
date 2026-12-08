const express = require("express");
const controller = require("../controller/controller");

const router = express.Router();

// Bejelentkezés és regisztráció.
router.post("/auth/login", controller.login);
router.post("/auth/register", controller.register);
router.get("/auth/me", controller.getCurrentUser);
router.post("/auth/logout", controller.logout);

// A felhasználó csak a saját készletét kérheti le.
router.get("/products", controller.requireAuth, controller.getProducts);

// Régi útvonal kompatibilitás: ez is csak a bejelentkezett saját készletét adja vissza.
router.get("/example", controller.requireAuth, controller.getProducts);

module.exports = router;

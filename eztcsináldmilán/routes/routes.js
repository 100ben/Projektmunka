const express = require("express");
const controller = require("../controller/controller");

const router = express.Router();

router.get("/products", controller.getProducts);
router.get("/example", controller.getProducts);

module.exports = router;

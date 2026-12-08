const controller = require("../controller/controller")
const express = require("express")
const router = express.Router()

router.get('/example', controller.getExample)

module.exports = router

const express = require("express")
const routes = require("./routes/routes")
const app = express()
app.use(express.static('public'))
app.use(express.json())
app.use('/', routes)
app.get("/", (req, res) => {
    res.sendFile(__dirname+"/public/index.html")
})
app.listen(3000, (req, res) =>{
    console.log("http://localhost:3000")
})
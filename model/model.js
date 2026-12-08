const mysql = require("mysql2/promise")
const kapcsolat = mysql.createPool({
    host: "localhost",
    user: "root",
    password: "",
    database: "kamrapp"
})
module.exports={
    example: async () => {
        const[rows] = await kapcsolat.query(
            `SELECT * FROM termekek;`
        )
        return rows
    }
}
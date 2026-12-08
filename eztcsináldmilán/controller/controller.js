const model = require("../model/model")

exports.getExample = async (req, res) => {
    const example = await model.example()
    res.json(example)
}
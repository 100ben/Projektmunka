const model = require("../model/model");

exports.getProducts = async (req, res, next) => {
  try {
    const products = await model.getAllProducts();

    return res.status(200).json({
      success: true,
      count: products.length,
      data: products,
    });
  } catch (error) {
    return next(error);
  }
};

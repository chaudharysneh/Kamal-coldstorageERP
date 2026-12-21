function productWholesalePrice(product) {
    // The API's first wholesale option can belong to an extra selling rate.
    var rates = product.selling_prices;
    if (typeof rates === 'string') {
        try { rates = JSON.parse(rates); } catch (_) { rates = []; }
    }
    var main = Array.isArray(rates) && rates.find(function(rate) {
        return rate && /wholesale/i.test(rate.name) && rate.price != null && rate.price !== '';
    });
    if (main) return main.price;
    var price = product.wholesale_price;
    if (price != null && price !== '') return price;

    // Older records used the label reference before wholesale became a selling rate.
    var legacy = parseFloat(product.label_reference);
    return Number.isFinite(legacy) ? legacy : '';
}

var config = {
    config: {
        mixins: {
            'Magento_SalesRule/js/view/cart/totals/discount': {
                'LeanCommerce_DiscountLabel/js/view/cart-discount-mixin': true
            },
            'Magento_SalesRule/js/view/summary/discount': {
                'LeanCommerce_DiscountLabel/js/view/checkout-discount-mixin': true
            }
        }
    }
};

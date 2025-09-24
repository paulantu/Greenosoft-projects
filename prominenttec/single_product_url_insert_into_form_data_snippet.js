jQuery(document).ready(function() {
    var $productUrlField = jQuery('input[id="form-field-product_url"]');
    if ($productUrlField.length) {
        $productUrlField.val(window.location.href);
    }
});
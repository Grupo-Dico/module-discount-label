<?php
declare(strict_types=1);

namespace LeanCommerce\DiscountLabel\Block;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Admin text field with a jQuery color picker.
 */
class ColorPicker extends Field
{
    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $html = $element->getElementHtml();
        $value = (string)$element->getData('value');
        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value)) {
            $value = '';
        }
        $htmlId = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$element->getHtmlId());

        $html .= '<script type="text/javascript">
            require(["jquery","jquery/colorpicker/js/colorpicker"], function ($) {
                $(document).ready(function () {
                    var thisElement = $("#' . $htmlId . '");
                    var initial = "' . $value . '";
                    if (initial) {
                        thisElement.css("backgroundColor", initial);
                    }
                    thisElement.ColorPicker({
                        color: initial || "#ffffff",
                        onChange: function (hsb, hex, rgb) {
                            thisElement.css("backgroundColor", "#" + hex).val("#" + hex);
                        }
                    });
                });
            });
            </script>';

        return $html;
    }
}

<?php
// includes/forms.php
// Form fields shared by every page that has a form (the public pages and the volunteer pages).
// Each function prints one label + field pair, using lolo's form classes
// (.formgroup, .formlabel, .formfield, .formselect from css/style.css).
//
// Example: field('Phone', 'phone', '024 123 4567', 'tel', ['required' => true, 'maxlength' => 15]);
//
// @author King Kwabenna

require_once __DIR__ . '/common.php';

// Turns ['required' => true, 'maxlength' => 15] into ' required maxlength="15"'.
function html_attributes($attrs)
{
    $text = '';
    foreach ($attrs as $name => $value) {
        if ($value === true) {
            $text .= ' ' . $name;
        } elseif ($value !== false && $value !== null) {
            $text .= ' ' . $name . '="' . h($value) . '"';
        }
    }
    return $text;
}

// A small grey help line under a field. Returns '' when there is no hint.
function field_hint($name, $hint)
{
    return $hint === '' ? '' : '<p class="formhint" id="' . h($name) . '-hint">' . h($hint) . '</p>';
}

// A one-line text box. $type can be text, email, tel, password ...
function field($label, $name, $value = '', $type = 'text', $attrs = [], $hint = '')
{
    if ($hint !== '') {
        $attrs['aria-describedby'] = $name . '-hint';
    }
    echo '<div class="formgroup"><label class="formlabel" for="' . h($name) . '">' . h($label) . '</label>'
        . '<input class="formfield" type="' . h($type) . '" id="' . h($name) . '" name="' . h($name)
        . '" value="' . h($value) . '"' . html_attributes($attrs) . '>' . field_hint($name, $hint) . '</div>';
}

// A larger text area.
function textarea_field($label, $name, $rows, $value = '', $attrs = [], $hint = '')
{
    if ($hint !== '') {
        $attrs['aria-describedby'] = $name . '-hint';
    }
    echo '<div class="formgroup"><label class="formlabel" for="' . h($name) . '">' . h($label) . '</label>'
        . '<textarea class="formfield" id="' . h($name) . '" name="' . h($name) . '" rows="' . (int) $rows . '"'
        . html_attributes($attrs) . '>' . h($value) . '</textarea>' . field_hint($name, $hint) . '</div>';
}

// A dropdown. $choices is a plain list of texts. $placeholder is the first, empty option
// ("Select focus area"); leave it '' when there should be no empty option.
function select_field($label, $name, $choices, $value = '', $attrs = [], $placeholder = '')
{
    echo '<div class="formgroup"><label class="formlabel" for="' . h($name) . '">' . h($label) . '</label>'
        . '<select class="formfield formselect" id="' . h($name) . '" name="' . h($name) . '"' . html_attributes($attrs) . '>';
    if ($placeholder !== '') {
        echo '<option value="">' . h($placeholder) . '</option>';
    }
    foreach ($choices as $choice) {
        echo '<option value="' . h($choice) . '"' . ($choice === $value ? ' selected' : '') . '>' . h($choice) . '</option>';
    }
    echo '</select></div>';
}

<?php
/**
 * Small server-side validator shared by api/ endpoints and the dashboard.
 *
 *   $v = new Validator($_POST);
 *   $name = $v->text('name', 'Name', 2, 100);
 *   if ($v->fails()) { ... $v->errors() ... }
 */
class Validator
{
  private $data;
  private $errors = [];

  public function __construct(array $data)
  {
    $this->data = $data;
  }

  public function raw($field)
  {
    $value = $this->data[$field] ?? '';
    return is_string($value) ? trim($value) : '';
  }

  /** Required (or optional) single-line/multi-line text with length limits. Returns the trimmed value or null. */
  public function text($field, $label, $min, $max, $required = true)
  {
    $value = $this->raw($field);
    if ($value === '') {
      if ($required) {
        $this->errors[$field] = "$label is required.";
      }
      return null;
    }
    $len = mb_strlen($value);
    if ($len < $min) {
      $this->errors[$field] = "$label must be at least $min characters.";
    } elseif ($len > $max) {
      $this->errors[$field] = "$label must be at most $max characters.";
    }
    return $value;
  }

  public function email($field, $label = 'Email')
  {
    $value = $this->raw($field);
    if ($value === '') {
      $this->errors[$field] = "$label is required.";
      return null;
    }
    if (mb_strlen($value) > 190 || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
      $this->errors[$field] = "Please enter a valid email address.";
    }
    return strtolower($value);
  }

  public function phone($field, $label = 'Phone', $required = false)
  {
    $value = $this->raw($field);
    if ($value === '') {
      if ($required) {
        $this->errors[$field] = "$label is required.";
      }
      return null;
    }
    if (!preg_match('/^[0-9+()\-\s]{7,30}$/', $value)) {
      $this->errors[$field] = "Please enter a valid phone number (digits, spaces, + - ( ) only).";
    }
    return $value;
  }

  public function integer($field, $label, $min, $max)
  {
    $value = $this->raw($field);
    if ($value === '' || filter_var($value, FILTER_VALIDATE_INT) === false) {
      $this->errors[$field] = "$label is required.";
      return null;
    }
    $int = (int) $value;
    if ($int < $min || $int > $max) {
      $this->errors[$field] = "$label must be between $min and $max.";
    }
    return $int;
  }

  public function slug($field, $label, $fallbackText, $max)
  {
    $value = $this->raw($field);
    $slug = slugify($value !== '' ? $value : $fallbackText);
    if ($slug === '') {
      $this->errors[$field] = "$label is required.";
    } elseif (mb_strlen($slug) > $max) {
      $this->errors[$field] = "$label must be at most $max characters.";
    }
    return $slug;
  }

  public function in($field, $label, array $allowed)
  {
    $value = $this->raw($field);
    if (!in_array($value, $allowed, true)) {
      $this->errors[$field] = "Please choose a valid $label.";
      return null;
    }
    return $value;
  }

  public function datetime($field, $label)
  {
    $value = $this->raw($field);
    $dt = $value !== '' ? DateTime::createFromFormat('Y-m-d\TH:i', $value) : false;
    if (!$dt) {
      $this->errors[$field] = "$label is required.";
      return null;
    }
    return $dt->format('Y-m-d H:i:00');
  }

  public function addError($field, $message)
  {
    $this->errors[$field] = $message;
  }

  public function fails()
  {
    return !empty($this->errors);
  }

  public function errors()
  {
    return $this->errors;
  }
}

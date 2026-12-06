# Classification Marking Plugin

**Plugin type:** `local_classification`  
**Version:** 0.1.0  
**Requires:** Moodle 5.3+

## Purpose

Provides classification marking display for security-aware content in Moodle.

## Features

- Render classification pills/banners (top, bottom, inline)
- Wrap content with classification markings
- Validation helpers
- Theme-agnostic (styling controlled by theme CSS)

## Usage

```php
// Render a single marking
$html = local_classification_render_marking('UNCLASSIFIED', 'top');

// Wrap content
$wrapped = local_classification_wrap_content('PROTECTED B', $content);

// Validate
if (local_classification_is_valid($marking)) {
    // ...
}
```

## Styling

The plugin outputs HTML with `.govern-marking` CSS class. Themes control the visual appearance:

```css
.govern-marking {
    /* Theme styles here */
}
```

The RAPTOR theme hides markings by default (`display: none`).

## Installation

1. Copy to `local/classification/`
2. Visit Site administration → Notifications
3. Install the plugin

## Dependencies

None. Can be used by any plugin that needs classification display.

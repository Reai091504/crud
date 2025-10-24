# Student CRUD App (PHP + MySQL)

A simple PHP single-file CRUD app for managing students, styled with a single CSS file. This README explains how to run it, what features it has, and walks through the codebase with short annotations you can study.


## Overview
- Single entry point: `index.php`
- Styles: `styles.css`
- Database: MySQL table `students(id, full_name, age, student_id, grade_level)`
- PHP uses PDO with prepared statements and basic XSS escaping


## Features / Functionalities
- Add one student
- Edit many students at once (batch edit)
- Add many students at once (batch add)
- Delete one student
- Delete selected students (bulk delete)
- Select-all checkbox with indeterminate state


## Local Setup
1. Requirements
   - XAMPP (PHP + Apache + MySQL) or any PHP server with PDO MySQL
   - MySQL database
2. Place project in: `c:\xampp\htdocs\zzz` (already done)
3. Create database and table
   ```sql
   CREATE DATABASE zzz_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE zzz_db;
   CREATE TABLE students (
     id INT AUTO_INCREMENT PRIMARY KEY,
     full_name VARCHAR(255) NOT NULL,
     age INT NULL,
     student_id VARCHAR(64) NULL,
     grade_level VARCHAR(64) NULL
   );
   ```
4. Open in browser: http://localhost/zzz/


## How to Use
- Add one: Fill the left form and click Submit.
- Edit many: Check rows on the right, click Edit Selected, edit fields on the left, click Apply Updates.
- Add many: Click Batch on the left, fill multiple cards, click Submit. Use Add more for more rows.
- Delete one: Click Delete in the Action column (browser confirm).
- Delete many: Check rows and click Delete Selected.


## Codebase Walkthrough (index.php)
Short annotations using the format: `(code part) ---- explanation`

- `DB config ($DB_HOST, $DB_NAME, $DB_USER, $DB_PASS)` ---- Database connection settings used by PDO.
- `new PDO($dsn, ... [ERRMODE_EXCEPTION, DEFAULT_FETCH_MODE])` ---- Creates a PDO connection, throws exceptions on errors, returns rows as associative arrays.
- `function validate($data)` ---- Basic validation: requires non-empty `fullName`.
- `// DIRI AND CRUD //` ---- Marker: start of CRUD helper functions.
- `insert_row($data)` ---- Inserts a student using prepared statements; returns new `id`.
- `update_row($id, $data)` ---- Updates a student by `id`.
- `delete_row($id)` ---- Deletes a student by `id`.
- `fetch_all_rows()` ---- Returns all students ordered by newest first.
- `fetch_row($id)` ---- Returns one student, used to prefill editing.
- `h($s)` ---- HTML-escapes output to prevent XSS.

- `$action = $_POST['action'] ?? ($_GET['action'] ?? null)` ---- Determines what the user wants to do; POST overrides GET.
- `if ($_SERVER['REQUEST_METHOD'] === 'POST') { ... } else { ... }` ---- POST branch changes data; GET branch navigates screens or triggers delete/edit state.

POST actions
- `action=add` ---- This is how we can enter a data (single add). Reads form inputs and calls `insert_row($data)` if valid.
- `action=delete_selected` ---- Deletes all checked rows in the table.
- `action=update_batch` (per-row arrays) ---- Updates many rows individually using `fullName[id]`, `age[id]`, etc.
- `action=update_batch` (apply-one-to-many) ---- If scalar inputs are present, applies the same values to every `selected[]` id.
- `action=add_batch_submit` ---- This is how we can enter data in bulk. Iterates over arrays and inserts each valid row.

GET actions
- `action=delete&id=X` ---- Deletes a single record (with client-side confirm before navigating).
- `action=edit&id=X` ---- Loads a row so the left form can be pre-filled for editing.
- `action=batch_edit&selected[]=...` ---- Enters batch edit mode; the left panel renders mini forms for each selected row.
- `action=batch_add` ---- Shows the batch add panel with multiple input cards.

Rendering and Forms
- `<?php if ($batchMode === 'edit'): ?>` ---- Shows the Batch Edit panel with one small form per selected row.
- `<?php elseif ($batchMode === 'add'): ?>` ---- Shows the Batch Add panel; has Add more button to duplicate input cards.
- `<?php else: ?>` ---- Shows the single record form (add one). The button label switches between Submit/Update based on state.
- `<form id="addForm" method="post"> <input type="hidden" name="action" value="add" /> ... </form>` ---- The single form posts with `action=add`.
- `<form method="post" id="tableForm"> <input type="hidden" name="action" value="delete_selected" /> ... </form>` ---- The table wrapper form handles bulk deletion.

Table and Actions
- `<table class="list" id="employeeList">` ---- Main table listing students.
- `Edit` link ---- Navigates to `?action=edit&id=...` to prefill the left form.
- `Delete` link ---- Navigates to `?action=delete&id=...` (server will delete on GET).

Client-side JavaScript (at the bottom)
- `const selectAll = document.getElementById('selectAll')` ---- Select-all checkbox element.
- `updateSelectAllState()` ---- Keeps the indeterminate state correct based on row selections.
- `selectAll.addEventListener('change', ...)` ---- Toggles all row checkboxes.
- `document.getElementById('employeeList')?.addEventListener('change', ...)` ---- Updates select-all state when any row is toggled.
- `editSelectedBtn?.addEventListener('click', ...)` ---- Builds a URL to `batch_edit` with all selected ids and navigates.
- `hydrateBatchSelection()` ---- When in batch edit mode via URL, tucks all selected ids into hidden inputs in the form so POST knows which rows to update.
- `enableBatchAddDynamicRows()` ---- Adds more input cards to the batch add panel when clicking Add more.


## Codebase Walkthrough (styles.css)
- `body > table { width: 100%; ... }` ---- Two-column layout: left (forms), right (table).
- `body > table > td:first-child { width: 35% }` ---- Wider left column for forms.
- `#employeeList thead th { position: sticky; top: 0 }` ---- Sticky table header while scrolling.
- `.editor-card`, `.editor-row` ---- Cards and rows used in batch edit/add panels.
- `#tableForm, #addForm, #multiEdit, #batchAdd { max-height: 85vh; overflow: auto }` ---- Scrollable panels to avoid page jumping.


## Notes, Limitations, and Ideas
- Validation is minimal (only requires `fullName`). Consider age range checks and unique `student_id`.
- Destructive actions occur via GET (`action=delete`). Consider converting to POST + CSRF token.
- DB credentials are in PHP file. Consider moving to env/config file.
- Single-form edit labels show "Update" when editing, but the form posts `action=add`. If you want single-record editing, wire an `update_one` action with a hidden `id`.


## Quick Reference: How data is entered
- `(action=add)` ---- This is how we can enter a data (single add).
- `(action=add_batch_submit)` ---- This is how we can enter data in bulk.


## Database Credentials (current, in code)
- Host: `127.0.0.1`
- DB: `zzz_db`
- User: `root`
- Password: empty


## Where to Start Studying
1. Read `index.php` top-to-bottom once.
2. Revisit the sections above and match the annotations to the code.
3. Try each feature in the UI; watch how the action names correspond to the PHP branches.
4. Optional: add improvements (validation, CSRF, edit-one wiring) as exercises.


## Functionalities in Detail (What each action does)
- **Add one (action=add)**
  - Reads single-value inputs from the left form and inserts a new row if `fullName` is present.
- **Edit many (action=update_batch)**
  - Per-row mode: Updates each selected row with values from its own inputs `fullName[id]`, `age[id]`, etc.
  - Apply-one-to-many mode: If scalar `fullName`, `age`, etc. are present, applies them to all `selected[]` ids.
- **Add many (action=add_batch_submit)**
  - Iterates over parallel arrays (`fullName[]`, `age[]`, ...) and inserts valid rows.
- **Delete one (action=delete&id=X)**
  - Deletes a single row on GET (server-side) after a client confirm.
- **Delete many (action=delete_selected)**
  - Deletes all rows whose checkboxes are selected.
- **Batch navigation (action=batch_edit, action=batch_add)**
  - Switches the left panel to the appropriate batch UI.


## Detailed Line-by-Line Annotations

Below are compact, per-line explanations for the most important parts of `index.php`.

### insert_row($data)
```php
// Add a new student into the database
$stmt = $pdo->prepare('INSERT INTO students (full_name, age, student_id, grade_level) VALUES (:full_name, :age, :student_id, :grade_level)');
// ---- Prepare a parameterized INSERT query with named placeholders (prevents SQL injection).

$stmt->execute([
  ':full_name' => trim($data['fullName'] ?? ''),
  // ---- Bind the form's Full Name; trim removes spaces; ?? '' ensures a string even if key is missing.

  ':age' => trim($data['age'] ?? ''),
  // ---- Bind Age; stored as provided. Could cast to int for strictness.

  ':student_id' => trim($data['studentId'] ?? ''),
  // ---- Bind Student ID.

  ':grade_level' => trim($data['gradeLevel'] ?? ''),
  // ---- Bind Grade Level.
]);
// ---- Execute the prepared SQL with the bindings above.

return (int)$pdo->lastInsertId();
// ---- Return the auto-increment primary key of the newly inserted record.
```

### update_row($id, $data)
```php
$stmt = $pdo->prepare('UPDATE students SET full_name = :full_name, age = :age, student_id = :student_id, grade_level = :grade_level WHERE id = :id');
// ---- Prepare a parameterized UPDATE targeting a specific id.

$stmt->execute([
  ':full_name' => trim($data['fullName'] ?? ''),
  // ---- New full name for this row.
  ':age' => trim($data['age'] ?? ''),
  // ---- New age value.
  ':student_id' => trim($data['studentId'] ?? ''),
  // ---- New student id.
  ':grade_level' => trim($data['gradeLevel'] ?? ''),
  // ---- New grade level.
  ':id' => (int)$id,
  // ---- Row identifier cast to int.
]);
// ---- Execute the update.
```

### delete_row($id)
```php
$stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
// ---- Prepare a delete statement for a specific id.
$stmt->execute([':id' => (int)$id]);
// ---- Bind the id and execute.
```

### fetch_all_rows()
```php
$stmt = $pdo->query('SELECT id, full_name, age, student_id, grade_level FROM students ORDER BY id DESC');
// ---- Run a SELECT to retrieve all students, newest first.
return $stmt->fetchAll();
// ---- Return as an array of associative arrays.
```

### fetch_row($id)
```php
$stmt = $pdo->prepare('SELECT id, full_name, age, student_id, grade_level FROM students WHERE id = :id');
// ---- Prepare a SELECT for a single row.
$stmt->execute([':id' => (int)$id]);
// ---- Bind the id and execute.
return $stmt->fetch();
// ---- Return the row as an associative array (or false if not found).
```

### Validation and Escaping
```php
function validate($data) {
  return isset($data['fullName']) && trim($data['fullName']) !== '';
}
// ---- Minimal validation requiring Full Name.

function h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
// ---- Escapes output for HTML contexts to prevent XSS (escapes single and double quotes).
```

### Request Handling: Choosing an Action
```php
$action = $_POST['action'] ?? ($_GET['action'] ?? null);
// ---- Decide the intended action; POST overrides GET.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // ---- Mutating operations happen on POST.
  if ($action === 'add') {
    // ---- This is how we can enter a data (single add).
  } elseif ($action === 'delete_selected') {
    // ---- Bulk delete selected ids.
  } elseif ($action === 'update_batch') {
    // ---- Update many rows (per-row arrays or apply-one-to-many).
  } elseif ($action === 'add_batch_submit') {
    // ---- This is how we can enter data in bulk.
  }
} else {
  // ---- Non-mutating navigation via GET.
  if ($action === 'delete') {
    // ---- Delete one by id (triggered by link + confirm).
  } elseif ($action === 'edit') {
    // ---- Load a row to prefill the left form.
  } elseif ($action === 'batch_edit') {
    // ---- Switch to batch edit mode and preload selected rows.
  } elseif ($action === 'batch_add') {
    // ---- Switch to batch add panel.
  }
}
```

### Rendering: Panels and Forms
```php
<?php if ($batchMode === 'edit'): ?>
  // ---- Render per-row mini forms for batch editing.
<?php elseif ($batchMode === 'add'): ?>
  // ---- Render batch add cards, with an Add more button.
<?php else: ?>
  // ---- Render single record form (posts action=add).
<?php endif; ?>
```

### JavaScript Helpers (selection + batch flows)
```js
const selectAll = document.getElementById('selectAll');
// ---- Select-all checkbox element.

function updateSelectAllState() {
  // ---- Keep the indeterminate state accurate based on row selection.
}

editSelectedBtn?.addEventListener('click', () => {
  // ---- Build a batch_edit URL with selected[] ids, then navigate.
});

(function hydrateBatchSelection() {
  // ---- When loaded via batch_edit URL, inject hidden selected[] inputs into the form before POST.
})();

(function enableBatchAddDynamicRows() {
  // ---- Dynamically append more input cards to the batch add panel.
})();
```


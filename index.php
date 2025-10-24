<?php
 $DB_HOST = '127.0.0.1';
 $DB_NAME = 'zzz_db';
 $DB_USER = 'root';
 $DB_PASS = '';
 $pdo = null;
 try {
   $dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
   // Make a DB connection we can use below
   $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
     // If DB has a problem, shout (throw error)
     PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     // When we read rows, give us key/value arrays
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
   ]);
 } catch (Throwable $e) {
   // If we can't connect to DB, tell the browser it's broken and stop
   http_response_code(500);
   echo 'Database connection failed.';
   exit;
 }

function validate($data) {
  // We need a name. No name = no save.
  return isset($data['fullName']) && trim($data['fullName']) !== '';
}

  // DIRI AND CRUD //

function insert_row($data) {
  global $pdo;
  // Add a new student into the database
  $stmt = $pdo->prepare('INSERT INTO students (full_name, age, student_id, grade_level) VALUES (:full_name, :age, :student_id, :grade_level)');
  $stmt->execute([
    ':full_name' => trim($data['fullName'] ?? ''),
    ':age' => trim($data['age'] ?? ''),
    ':student_id' => trim($data['studentId'] ?? ''),
    ':grade_level' => trim($data['gradeLevel'] ?? ''),
  ]);
  return (int)$pdo->lastInsertId();
}

function update_row($id, $data) {
  global $pdo;
  // Change all the fields for one student
  $stmt = $pdo->prepare('UPDATE students SET full_name = :full_name, age = :age, student_id = :student_id, grade_level = :grade_level WHERE id = :id');
  $stmt->execute([
    ':full_name' => trim($data['fullName'] ?? ''),
    ':age' => trim($data['age'] ?? ''),
    ':student_id' => trim($data['studentId'] ?? ''),
    ':grade_level' => trim($data['gradeLevel'] ?? ''),
    ':id' => (int)$id,
  ]);
}

function delete_row($id) {
  global $pdo;
  // Remove one student using their id
  $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
  $stmt->execute([':id' => (int)$id]);
}


// DIRI MAHUMAN ANG CRUD ^ //

function fetch_all_rows() {
  global $pdo;
  // Get all students to show in the table
  $stmt = $pdo->query('SELECT id, full_name, age, student_id, grade_level FROM students ORDER BY id DESC');
  return $stmt->fetchAll();
}

function fetch_row($id) {
  global $pdo;
  // Get just one student (used for editing)
  $stmt = $pdo->prepare('SELECT id, full_name, age, student_id, grade_level FROM students WHERE id = :id');
  $stmt->execute([':id' => (int)$id]);
  return $stmt->fetch();
}

$editId = null;
$batchMode = null; // 'edit' or 'add'
$errors = [];
// Figure out what the user wants to do (the action). POST beats GET.
$action = $_POST['action'] ?? ($_GET['action'] ?? null);
// Batch edit state
$batchSelectedIds = [];   // Which ids did we pick for batch edit?
$batchSelectedCount = 0;  // How many did we pick?
$batchRows = [];          // The actual rows we will edit on the left

// Do the thing the action says:
// - POST = change stuff (add / delete many / update many / batch add)
// - GET  = move around the page (delete link / edit / batch screens)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($action === 'add') { // Add one
    // Take values from the left form and save
    $data = [
      'fullName' => $_POST['fullName'] ?? '',
      'age' => $_POST['age'] ?? '',
      'studentId' => $_POST['studentId'] ?? '',
      'gradeLevel' => $_POST['gradeLevel'] ?? '',
    ];
    if (!validate($data)) {
      $errors[] = '';
    } else { // Looks good, save it
      insert_row($data);
    }
  } elseif ($action === 'delete_selected') { // Delete many
    // Remove all rows that were checked
    $selected = $_POST['selected'] ?? [];
    if (!empty($selected)) {
      foreach ($selected as $id) {
        delete_row((int)$id);
      }
    }
  } elseif ($action === 'update_batch') { // Change many
    // Two ways: each row has its own inputs OR apply one set to all
    $selected = $_POST['selected'] ?? [];
    if (isset($_POST['fullName']) && is_array($_POST['fullName'])) { // Per row
      $fullNames = $_POST['fullName'];
      $ages = $_POST['age'] ?? [];
      $studentIds = $_POST['studentId'] ?? [];
      $gradeLevels = $_POST['gradeLevel'] ?? [];
      foreach ($fullNames as $id => $fn) {
        $rowData = [
          'fullName' => $fn,
          'age' => $ages[$id] ?? '',
          'studentId' => $studentIds[$id] ?? '',
          'gradeLevel' => $gradeLevels[$id] ?? '',
        ];
        if (validate($rowData)) update_row((int)$id, $rowData);
      }
    } else {
      $data = [
        'fullName' => $_POST['fullName'] ?? '',
        'age' => $_POST['age'] ?? '',
        'studentId' => $_POST['studentId'] ?? '',
        'gradeLevel' => $_POST['gradeLevel'] ?? '',
      ];
      if (!validate($data)) {
        $errors[] = 'Full Name is required.';
      } else { // Update each picked id
        foreach ($selected as $id) {
          update_row((int)$id, $data);
        }
      }
    }
  } elseif ($action === 'add_batch_submit') { // Add many at once
    // Make lots of students in one go
    $fullNames = $_POST['fullName'] ?? [];
    $ages = $_POST['age'] ?? [];
    $studentIds = $_POST['studentId'] ?? [];
    $gradeLevels = $_POST['gradeLevel'] ?? [];

    $count = max(count($fullNames), count($ages), count($studentIds), count($gradeLevels));
    for ($i = 0; $i < $count; $i++) {
      $row = [
        'fullName' => $fullNames[$i] ?? '',
        'age' => $ages[$i] ?? '',
        'studentId' => $studentIds[$i] ?? '',
        'gradeLevel' => $gradeLevels[$i] ?? '',
      ];
      if (validate($row)) {
        insert_row($row);
      }
    }
  }
} else {
  if ($action === 'delete') { // Clicked delete link
    // Remove one student right away
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    if ($id !== null) delete_row($id);
  } elseif ($action === 'edit') { // Clicked edit link
    // Load that student into the left form
    $editId = isset($_GET['id']) ? (int)$_GET['id'] : null;
  } elseif ($action === 'batch_edit') { // Go to batch edit screen
    // Show small forms for each picked student
    $batchMode = 'edit';
    // Capture selected ids and load rows for per-row editing
    $batchSelectedIds = array_map('intval', (array)($_GET['selected'] ?? []));
    $batchSelectedIds = array_values(array_filter($batchSelectedIds, fn($v) => $v > 0));
    $batchSelectedCount = count($batchSelectedIds);
    if ($batchSelectedCount > 0) {
      foreach ($batchSelectedIds as $rid) {
        $row = fetch_row($rid);
        if ($row) {
          $batchRows[] = [
            'id' => (int)$row['id'],
            'fullName' => $row['full_name'] ?? '',
            'age' => $row['age'] ?? '',
            'studentId' => $row['student_id'] ?? '',
            'gradeLevel' => $row['grade_level'] ?? '',
          ];
        }
      }
    }
  } elseif ($action === 'batch_add') { // Go to batch add screen
    // Show the place to add many at once
    $batchMode = 'add';
  }
}

function h($s) {
  // Escape output for HTML contexts to prevent XSS; ENT_QUOTES escapes single and double quotes
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$editRow = null;
if ($editId !== null) {
  // If we are editing one student, fill the left form with their data
  $row = fetch_row($editId);
  if ($row) {
    $editRow = [
      'fullName' => $row['full_name'] ?? '',
      'age' => $row['age'] ?? '',
      'studentId' => $row['student_id'] ?? '',
      'gradeLevel' => $row['grade_level'] ?? '',
    ];
  }
}

$rows = fetch_all_rows();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>crud na hindi ko alam</title>
  <link rel="stylesheet" href="styles.css?v=2" />
</head>
<body>
  <!-- Left side: form(s). Right side: table. -->
  <h2>CRUD</h2>

  <?php if ($errors): ?>
    <div style="color:red; padding: 8px 10px;">
      <?php foreach ($errors as $e): ?>
        <div><?= h($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <table>
    <tr>
      <td>
        <div class="batch-actions">
          <a href="?action=batch_add"><button type="button">Batch</button></a>
        </div>

        <?php if ($batchMode === 'edit'): ?>
          <!-- Batch Edit: one small form for each picked row -->
          <div id="multiEdit">
            <h3 style="
            margin-bottom: -5px; 
            text-align: center;
            ">

            Batch Edit

            </h3>
            <form method="post" autocomplete="off">
              <input type="hidden" name="action" value="update_batch" />
              <div class="pangalan">
                <label></label>
                <input style="margin-left: 5px;" type="text" value="<?= (int)$batchSelectedCount ?> selected" readonly />
              </div>
              <?php foreach ($batchRows as $r): ?>
                <div class="editor-card">
                  <div class="editor-row">
                    <label>Full Name</label>
                    <input type="text" name="fullName[<?= (int)$r['id'] ?>]" placeholder="Enter full name" value="<?= h($r['fullName']) ?>" />
                  </div>
                  <div class="editor-row">
                    <label>Age</label>
                    <input type="number" name="age[<?= (int)$r['id'] ?>]" placeholder="Enter age" value="<?= h($r['age']) ?>" />
                  </div>
                  <div class="editor-row">
                    <label>Student ID</label>
                    <input type="text" name="studentId[<?= (int)$r['id'] ?>]" placeholder="Enter student ID" value="<?= h($r['studentId']) ?>" />
                  </div>
                  <div class="editor-row">
                    <label>Grade Level</label>
                    <input type="text" name="gradeLevel[<?= (int)$r['id'] ?>]" placeholder="Enter grade level" value="<?= h($r['gradeLevel']) ?>" />
                  </div>
                </div>
              <?php endforeach; ?>
              <div class="form-action-buttons">
                <input type="submit" value="Apply Updates" />
                <a href="./"><button type="button">Cancel</button></a>
              </div>
            </form>
          </div>

        <?php elseif ($batchMode === 'add'): ?>
          <!-- Batch Add: make many students at once -->
          <div id="batchAdd">
            <h3 style="
            margin-bottom: -5px; 
            text-align: center;">
            Batch Add
          </h3>
            <form method="post">
              <input type="hidden" name="action" value="add_batch_submit" />
              <div id="batchAddList">
                <?php for ($i=0; $i<3; $i++): ?>
                  <div class="editor-card">
                    <div class="editor-row">
                      <label>Full Name</label>
                      <input type="text" name="fullName[]" placeholder="Enter full name" />
                    </div>
                    <div class="editor-row">
                      <label>Age</label>
                      <input type="number" name="age[]" placeholder="Enter age" />
                    </div>
                    <div class="editor-row">
                      <label>Student ID</label>
                      <input type="text" name="studentId[]" placeholder="Enter student ID" />
                    </div>
                    <div class="editor-row">
                      <label>Grade Level</label>
                      <input type="text" name="gradeLevel[]" placeholder="Enter grade level" />
                    </div>
                  </div>
                <?php endfor; ?>
              </div>
              <div class="form-action-buttons">
                <button type="button" id="addRowBtn">Add more</button>
                <input type="submit" value="Submit" />
                <a href="./"><button type="button">Cancel</button></a>
              </div>
            </form>
          </div>

        <?php else: ?>
          <!-- Single form: add one (or edit one) student -->
          <form id="addForm" method="post" autocomplete="off">
            <input type="hidden" name="action" value="add" />
            <div class="pangalan">
              <label>Full Name</label>
              <label class="validation-error <?php echo $errors ? '' : 'hide'; ?>" id="fullNameValidationError">*This field is required.</label>
              <input type="text" name="fullName" id="fullName" placeholder="Enter your full name" value="<?= h($editRow['fullName'] ?? '') ?>" />
            </div>
            <div class="pangalan">
              <label>Age</label>
              <input type="number" name="age" id="age" placeholder="Enter your age" value="<?= h($editRow['age'] ?? '') ?>" />
            </div>
            <div class="pangalan">
              <label>Student ID</label>
              <input type="text" name="studentId" id="studentId" placeholder="Enter your Student ID" value="<?= h($editRow['studentId'] ?? '') ?>" />
            </div>
            <div class="pangalan">
              <label>Grade Level</label>
              <input type="text" name="gradeLevel" id="gradeLevel" placeholder="Enter your Grade" value="<?= h($editRow['gradeLevel'] ?? '') ?>" />
            </div>
            <div class="form-action-buttons">
              <input type="submit" id="submitBtn" value="<?= $editRow ? 'Update' : 'Submit' ?>" />
            </div>
          </form>
          <?php if ($editRow !== null): ?>
          <?php endif; ?>
        <?php endif; ?>
      </td>

      <td class="right">
        <form method="post" id="tableForm">
          <div class="batch-actions">
            <button type="button" id="editSelectedBtn">Edit Selected</button>
            <input type="hidden" name="action" value="delete_selected" />
            <button type="submit">Delete Selected</button>
          </div>

          <table class="list" id="employeeList">
            <thead class="line">
              <tr>
                <th class="line"><input type="checkbox" id="selectAll" title="Select all" /></th>
                <th class="line">Full Name</th>
                <th class="line">Age</th>
                <th class="line">Student ID</th>
                <th class="line">Grade Level</th>
                <th class="line">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><input type="checkbox" class="row-select" name="selected[]" value="<?= (int)$row['id'] ?>"></td>
                  <td><?= h($row['full_name']) ?></td>
                  <td><?= h($row['age']) ?></td>
                  <td><?= h($row['student_id']) ?></td>
                  <td><?= h($row['grade_level']) ?></td>
                  <td>
                    <a href="?action=edit&id=<?= (int)$row['id'] ?>">Edit</a>
                    <a href="?action=delete&id=<?= (int)$row['id'] ?>" onclick="return confirm('Are you sure to delete this record?')">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </form>
      </td>
    </tr>
  </table>

  <script>
    // Little helpers: select checkboxes, jump to batch edit
    const selectAll = document.getElementById('selectAll');
    const editSelectedBtn = document.getElementById('editSelectedBtn');

    function updateSelectAllState() {
      const boxes = document.querySelectorAll('.row-select');
      const checked = document.querySelectorAll('.row-select:checked');
      if (!selectAll) return;
      if (boxes.length === 0) {
        selectAll.checked = false;
        selectAll.indeterminate = false;
      } else if (checked.length === boxes.length) {
        selectAll.checked = true;
        selectAll.indeterminate = false;
      } else if (checked.length === 0) {
        selectAll.checked = false;
        selectAll.indeterminate = false;
      } else {
        selectAll.checked = false;
        selectAll.indeterminate = true;
      }
    }

    if (selectAll) {
      selectAll.addEventListener('change', (e) => {
        const checked = e.target.checked;
        document.querySelectorAll('.row-select').forEach(cb => cb.checked = checked);
        updateSelectAllState();
      });
    }

    document.getElementById('employeeList')?.addEventListener('change', (e) => {
      if (e.target && e.target.classList.contains('row-select')) updateSelectAllState();
    });

    editSelectedBtn?.addEventListener('click', () => {
      const selected = Array.from(document.querySelectorAll('.row-select:checked'));
      if (selected.length === 0) { alert('No rows selected.'); return; }
      const params = new URLSearchParams();
      params.set('action', 'batch_edit');
      selected.forEach(cb => params.append('selected[]', cb.value));
      window.location.href = `?${params.toString()}`;
    });

    (function hydrateBatchSelection() {
      // If we opened batch edit by URL, tuck the selected ids into the form we will submit
      const url = new URL(window.location.href);
      if (url.searchParams.get('action') !== 'batch_edit') return;
      const selected = url.searchParams.getAll('selected[]');
      const form = document.querySelector('#multiEdit form');
      if (!form) return;
      selected.forEach(val => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'selected[]';
        input.value = val;
        form.appendChild(input);
      });
    })();

    // Batch Add: dynamically append more rows
    (function enableBatchAddDynamicRows() {
      const addBtn = document.getElementById('addRowBtn');
      const list = document.getElementById('batchAddList');
      if (!addBtn || !list) return;
      addBtn.addEventListener('click', () => {
        const card = document.createElement('div');
        card.className = 'editor-card';
        card.innerHTML = `
          <div class="editor-row">
            <label>Full Name</label>
            <input type="text" name="fullName[]" placeholder="Enter full name" />
          </div>
          <div class="editor-row">
            <label>Age</label>
            <input type="number" name="age[]" placeholder="Enter age" />
          </div>
          <div class="editor-row">
            <label>Student ID</label>
            <input type="text" name="studentId[]" placeholder="Enter student ID" />
          </div>
          <div class="editor-row">
            <label>Grade Level</label>
            <input type="text" name="gradeLevel[]" placeholder="Enter grade level" />
          </div>
        `;
        list.appendChild(card);
        card.scrollIntoView({ behavior: 'smooth', block: 'end' });
      });
    })();
  </script>
</body>
</html>

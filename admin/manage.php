<?php
// Insert, update and delete for the tables listed in tables.php
ob_start(); // hold the HTML back so that header() redirects still work
require_once __DIR__ . '/top.php';
require_once __DIR__ . '/../includes/identifiers.php';

$t = $_GET['t'] ?? '';
if (!is_string($t) || !isset($tables[$t]) || !allowed($user, $tables[$t])) {
    deny($conn, $user);
}
$table  = $tables[$t];
$fields = $table['fields'];
$key    = $table['key'] ?? 'id';
$canAdd    = $table['add'] ?? true;
$canEdit   = $table['edit'] ?? true;
$canDelete = ($table['delete'] ?? true) && ($t !== 'messages' || can($conn, $user, 'messages.delete'));
$errors = [];
$edit = is_string($_GET['edit'] ?? '') ? ($_GET['edit'] ?? '') : ''; // row being edited
$data = array_fill_keys(array_keys($fields), '');

// List of faculties for the drop-down
$faculties = [];
foreach (mysqli_query($conn, "SELECT id, name, status FROM faculties ORDER BY name") as $f) {
    $faculties[$f['id']] = $f;
}

// Load the row being edited
if ($edit !== '' && $canEdit) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM $t WHERE $key = ?");
    mysqli_stmt_bind_param($stmt, "s", $edit);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($row) { $data = $row; } else { $edit = ''; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_token()) {
        $errors[] = 'The form expired. Please try again.';
    } elseif (isset($_POST['delete']) && $canDelete) {
        // DELETE
        $stmt = mysqli_prepare($conn, "DELETE FROM $t WHERE $key = ?");
        mysqli_stmt_bind_param($stmt, "s", $_POST['delete']);
        mysqli_stmt_execute($stmt);
        header("Location: manage.php?t=$t");
        exit;
    } elseif (isset($_POST['save']) && ($edit !== '' ? $canEdit : $canAdd)) {
        // Validate every field according to its type
        foreach ($fields as $col => [$label, $type]) {
            $value = trim($_POST[$col] ?? '');
            $data[$col] = $value;
            if ($value === '') {
                $errors[] = "$label is required.";
            } elseif (strlen($value) > ($type === 'textarea' ? 5000 : 100)) {
                $errors[] = "$label is too long.";
            } elseif ($type === 'number' && !ctype_digit($value)) {
                $errors[] = "$label must be a whole number.";
            } elseif ($type === 'slug' && !preg_match('/^[a-z0-9\-]{2,50}$/', $value)) {
                $errors[] = "$label: use small letters, numbers and hyphens.";
            } elseif ($type === 'link' && !preg_match('#^(https?://\S+|[\w\-./?=&]+)$#', $value)) {
                $errors[] = "$label must be a page such as news.php or a web address.";
            } elseif ($type === 'choice' && !isset($fields[$col][2][$value])) {
                $errors[] = "Choose a valid $label.";
            } elseif ($type === 'faculty' && (!isset($faculties[$value])
                || ($faculties[$value]['status'] !== 'active'
                    && !($edit !== '' && (int)$row['faculty_id'] === (int)$value)))) {
                $errors[] = 'Choose an active faculty.';
            }
        }
        if ($t === 'settings'
            && preg_match('/^(university_id_prefix_|faculty_code_prefix$|department_code_prefix$)/', $edit)
            && !preg_match('/^[A-Z0-9]{2,8}$/', $data['value'])) {
            $errors[] = 'Identifier prefixes must be 2 to 8 uppercase letters or numbers.';
        }
        if ($t === 'settings' && $edit === 'university_id_format'
            && (!preg_match('/^[A-Za-z0-9{}-]+$/', $data['value'])
                || substr_count($data['value'], '{prefix}') !== 1
                || substr_count($data['value'], '{year}') !== 1
                || substr_count($data['value'], '{sequence}') !== 1)) {
            $errors[] = 'University ID format must use {prefix}, {year}, and {sequence} exactly once.';
        }

        if (!$errors) {
            $values = [];
            foreach ($fields as $col => $info) { $values[] = $data[$col]; }
            $columns = array_keys($fields);
            $generatedCode = null;
            $transactionOpen = false;

            try {
                if ($edit !== '') {
                    if ($t === 'departments') {
                        mysqli_begin_transaction($conn);
                        $transactionOpen = true;
                    }
                    $sql = "UPDATE $t SET " . implode(' = ?, ', $columns) . " = ? WHERE $key = ?";
                    $values[] = $edit;
                } else {
                    if ($t === 'faculties' || $t === 'departments') {
                        mysqli_begin_transaction($conn);
                        $transactionOpen = true;
                        $generatedCode = $t === 'faculties'
                            ? generate_faculty_code($conn) : generate_department_code($conn);
                        $columns[] = 'code';
                        $values[] = $generatedCode;
                    }
                    $marks = implode(', ', array_fill(0, count($columns), '?'));
                    $sql = "INSERT INTO $t (" . implode(', ', $columns) . ") VALUES ($marks)";
                }
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, str_repeat('s', count($values)), ...$values);
                mysqli_stmt_execute($stmt);
                if ($t === 'departments' && $edit !== '') {
                    $departmentId = (int)$edit;
                    $stmt = mysqli_prepare($conn, "UPDATE user_scopes s
                        JOIN departments d ON d.id = s.department_id
                        SET s.faculty_id = d.faculty_id
                        WHERE s.department_id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $departmentId);
                    mysqli_stmt_execute($stmt);
                    $stmt = mysqli_prepare($conn, "UPDATE registrations r
                        JOIN departments d ON d.id = r.department_id
                        SET r.faculty_id = d.faculty_id
                        WHERE r.department_id = ?");
                    mysqli_stmt_bind_param($stmt, 'i', $departmentId);
                    mysqli_stmt_execute($stmt);
                }
                if ($transactionOpen) {
                    mysqli_commit($conn);
                }
                if ($t === 'faculties' || $t === 'departments') {
                    $action = ($edit !== '' ? 'Updated ' : 'Created ') . rtrim($t, 's');
                    if ($generatedCode !== null) { $action .= ' ' . $generatedCode; }
                    log_activity($conn, $user['id'], $action);
                }
                // Renaming the site also updates the old name inside saved text
                if ($t === 'settings' && $edit === 'site_name' && $row['value'] !== '') {
                    foreach (['settings' => 'value', 'pages' => 'title', 'pages ' => 'content', 'news' => 'title', 'news ' => 'body'] as $where => $col) {
                        $stmt = mysqli_prepare($conn, "UPDATE " . trim($where) . " SET $col = REPLACE($col, ?, ?)"
                            . (trim($where) === 'settings' ? " WHERE name <> 'site_name'" : ''));
                        mysqli_stmt_bind_param($stmt, "ss", $row['value'], $data['value']);
                        mysqli_stmt_execute($stmt);
                    }
                }
                header("Location: manage.php?t=$t");
                exit;
            } catch (mysqli_sql_exception $ex) {
                if ($transactionOpen) { mysqli_rollback($conn); }
                $errors[] = 'Could not save. That short name may already be used.';
            } catch (RuntimeException $ex) {
                if ($transactionOpen) { mysqli_rollback($conn); }
                $errors[] = 'Identifier settings are missing or invalid. Correct them before adding this record.';
            }
        }
    }
}

echo '<h2>' . e($table['label']) . '</h2>';
foreach ($errors as $error) {
    echo '<p class="error">' . e($error) . '</p>';
}

// Add / edit form
if ($edit !== '' ? $canEdit : $canAdd): ?>
<form method="post">
    <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fields as $col => [$label, $type]): ?>
        <label for="<?= $col ?>"><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?>
            <textarea id="<?= $col ?>" name="<?= $col ?>" rows="5" required><?= e($data[$col]) ?></textarea>
        <?php elseif ($type === 'choice'): ?>
            <select id="<?= $col ?>" name="<?= $col ?>">
                <?php foreach ($fields[$col][2] as $v => $text): ?>
                    <option value="<?= $v ?>" <?= $data[$col] === $v ? 'selected' : '' ?>><?= e($text) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'faculty'): ?>
            <select id="<?= $col ?>" name="<?= $col ?>" required>
                <?php foreach ($faculties as $id => $name): ?>
                    <option value="<?= $id ?>" <?= $data[$col] == $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <input id="<?= $col ?>" name="<?= $col ?>" type="<?= $type === 'number' ? 'number' : 'text' ?>"
                   maxlength="100" required value="<?= e($data[$col]) ?>">
        <?php endif; ?>
    <?php endforeach; ?>
    <button type="submit" name="save"><?= $edit !== '' ? 'Save changes' : 'Add' ?></button>
    <?php if ($edit !== ''): ?><a href="manage.php?t=<?= $t ?>">Cancel</a><?php endif; ?>
</form>
<?php endif; ?>

<div class="scroll"><table>
<tr>
    <th><?= !empty($table['identifier']) ? 'Code' : ($key === 'name' ? 'Setting' : 'ID') ?></th>
    <?php foreach ($fields as [$label, $type]): ?><th><?= e($label) ?></th><?php endforeach; ?>
    <th>Actions</th>
</tr>
<?php foreach (mysqli_query($conn, "SELECT * FROM $t ORDER BY $key") as $row): ?>
<tr>
    <td><?= e(!empty($table['identifier']) ? $row[$table['identifier']] : $row[$key]) ?></td>
    <?php foreach ($fields as $col => [$label, $type]): ?>
        <td><?= e($type === 'faculty' ? ($faculties[$row[$col]]['name'] ?? '') : $row[$col]) ?></td>
    <?php endforeach; ?>
    <td>
        <?php if ($canEdit): ?><a href="manage.php?t=<?= $t ?>&amp;edit=<?= urlencode($row[$key]) ?>">Edit</a><?php endif; ?>
        <?php if ($canDelete): ?>
            <form method="post" onsubmit="return confirm('Delete this item?')">
                <input type="hidden" name="token" value="<?= e(csrf_token()) ?>">
                <button type="submit" name="delete" value="<?= e($row[$key]) ?>">Delete</button>
            </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table></div>
</main>
</body>
</html>

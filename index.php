<?php
// 1.  HTML بدء الجلسة في أول السطر قبل أي
session_start();

// 2. تهيئة البيانات الأساسية
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// استخدام SESSION لتخزين الكتب لضمان بقائها عند الإضافة أو الحذف
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ['id' => 1, 'title' => 'To Kill a Mockingbird', 'author' => 'Harper Lee', 'genre' => 'Fiction', 'year' => 1960, 'pages' => 281],
        ['id' => 2, 'title' => '1984', 'author' => 'George Orwell', 'genre' => 'Fiction', 'year' => 1949, 'pages' => 328],
        ['id' => 3, 'title' => 'Sapiens', 'author' => 'Yuval Noah', 'genre' => 'History', 'year' => 2011, 'pages' => 443],
    ];
}

$books = &$_SESSION['books'];
$errors = [];
$submittedData = ['title' => '', 'author' => '', 'genre' => '', 'year' => '', 'pages' => ''];
$isEdit = false;
$editId = null;

// --- معالجة الحذف (Delete Logic) ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $idToDelete = $_POST['delete_id'];
    $_SESSION['books'] = array_filter($_SESSION['books'], function($b) use ($idToDelete) {
        return $b['id'] != $idToDelete;
    });
    $_SESSION['books'] = array_values($_SESSION['books']); // إعادة ترتيب الفهارس
    $_SESSION['success'] = "Book deleted successfully!";
    header("Location: index.php");
    exit();
}

// --- معالجة التعديل (تحميل بيانات الكتاب للفورم) ---
if (isset($_GET['edit_id'])) {
    $editId = $_GET['edit_id'];
    foreach ($books as $book) {
        if ($book['id'] == $editId) {
            $submittedData = $book;
            $isEdit = true;
            break;
        }
    }
}

// --- معالجة الإرسال (Add / Update Logic) ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST['delete_id'])) {
    
    // تنظيف البيانات
    foreach ($submittedData as $key => $val) {
        if (isset($_POST[$key])) {
            $submittedData[$key] = htmlspecialchars(trim($_POST[$key]));
        }
    }

    // شروط التحقق (Validation Rules)
    if (empty($submittedData['title']) || strlen($submittedData['title']) < 3 || strlen($submittedData['title']) > 120) {
        $errors['title'] = "Title is required (3-120 chars).";
    }

    if (empty($submittedData['author']) || count(explode(' ', $submittedData['author'])) < 2) {
        $errors['author'] = "Author must have at least two words.";
    }

    if (!in_array($submittedData['genre'], $genres)) {
        $errors['genre'] = "Invalid genre selected.";
    }

    $currentYear = date("Y");
    if (empty($submittedData['year']) || $submittedData['year'] < 1000 || $submittedData['year'] > $currentYear) {
        $errors['year'] = "Year must be between 1000 and $currentYear.";
    }

    if (empty($submittedData['pages']) || $submittedData['pages'] <= 0) {
        $errors['pages'] = "Pages must be a positive number.";
    }

    // إذا لم يوجد أخطاء
    if (empty($errors)) {
        if (isset($_POST['is_edit_mode']) && $_POST['is_edit_mode'] == '1') {
            // تحديث كتاب موجود
            foreach ($_SESSION['books'] as &$book) {
                if ($book['id'] == $_POST['edit_target_id']) {
                    $book = $submittedData;
                    $book['id'] = $_POST['edit_target_id']; // الحفاظ على نفس الـ ID
                    break;
                }
            }
            $_SESSION['success'] = "Book updated successfully!";
        } else {
            // إضافة كتاب جديد وتوليد ID (أكبر ID + 1)
            $maxId = 0;
            foreach ($books as $b) {
                if ($b['id'] > $maxId) $maxId = $b['id'];
            }
            $newBook = $submittedData;
            $newBook['id'] = $maxId + 1;
            $_SESSION['books'][] = $newBook;
            $_SESSION['success'] = "Book added successfully!";
        }
        
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Library Assignment</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://jsdelivr.net" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <header class="mb-5 text-center">
        <h1 class="display-5 fw-bold">My Personal Library</h1>
        <p class="text-muted">Manage your book collection easily</p>
    </header>

    <!-- تنبيه النجاح -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Done!</strong> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- قسم الفورم -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="mb-4"><?php echo $isEdit ? 'Update Book' : 'Add New Book'; ?></h4>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2">Please correct the errors.</div>
                    <?php endif; ?>

                    <form method="POST">
                        <?php if($isEdit): ?>
                            <input type="hidden" name="is_edit_mode" value="1">
                            <input type="hidden" name="edit_target_id" value="<?php echo $editId; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($submittedData['title']); ?>">
                            <div class="invalid-feedback"><?php echo $errors['title'] ?? ''; ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Author Name</label>
                            <input type="text" name="author" class="form-control <?php echo isset($errors['author']) ? 'is-invalid' : ''; ?>" 
                                   value="<?php echo htmlspecialchars($submittedData['author']); ?>">
                            <div class="invalid-feedback"><?php echo $errors['author'] ?? ''; ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Genre</label>
                            <select name="genre" class="form-select <?php echo isset($errors['genre']) ? 'is-invalid' : ''; ?>">
                                <option value="">Select Genre</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?php echo $g; ?>" <?php echo ($submittedData['genre'] == $g) ? 'selected' : ''; ?>>
                                        <?php echo $g; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?php echo $errors['genre'] ?? ''; ?></div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Year</label>
                                <input type="number" name="year" class="form-control <?php echo isset($errors['year']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo $submittedData['year']; ?>">
                                <div class="invalid-feedback"><?php echo $errors['year'] ?? ''; ?></div>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Pages</label>
                                <input type="number" name="pages" class="form-control <?php echo isset($errors['pages']) ? 'is-invalid' : ''; ?>" 
                                       value="<?php echo $submittedData['pages']; ?>">
                                <div class="invalid-feedback"><?php echo $errors['pages'] ?? ''; ?></div>
                            </div>
                        </div>

                        <button type="submit" class="btn <?php echo $isEdit ? 'btn-success' : 'btn-primary'; ?> w-100 py-2">
                            <?php echo $isEdit ? 'Update Book Info' : 'Add to Collection'; ?>
                        </button>
                        
                        <?php if($isEdit): ?>
                            <a href="index.php" class="btn btn-light w-100 mt-2 border">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- قسم الجدول -->
        <div class="col-lg-8">
            <div class="table-responsive bg-white rounded shadow-sm">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Year</th>
                            <th>Pages</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $book): ?>
                        <tr>
                            <td class="ps-3 fw-bold text-muted"><?php echo $book['id']; ?></td>
                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($book['genre']); ?></span></td>
                            <td><?php echo (int)$book['year']; ?></td>
                            <td><?php echo (int)$book['pages']; ?></td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="?edit_id=<?php echo $book['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delModal<?php echo $book['id']; ?>">Delete</button>
                                </div>

                                <!-- Modal تأكيد الحذف لكل صف -->
                                <div class="modal fade" id="delModal<?php echo $book['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Confirm Removal</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-start">
                                                Are you sure you want to remove <strong>"<?php echo htmlspecialchars($book['title']); ?>"</strong>?
                                            </div>
                                            <div class="modal-footer border-0">
                                                <form method="POST">
                                                    <input type="hidden" name="delete_id" value="<?php echo $book['id']; ?>">
                                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Keep Book</button>
                                                    <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://jsdelivr.net"></script>
</body>
</html>

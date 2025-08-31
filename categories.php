<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Redirect if not logged in
requireLogin();

$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = sanitizeInput($_POST['code']);
    $name = sanitizeInput($_POST['name']);
    $status = sanitizeInput($_POST['status']);
    $action = $_POST['action'];
    
    if ($action == 'create') {
        // First check if code already exists
        $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM master_category WHERE code = :code");
        $check_stmt->bindParam(':code', $code);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['error'] = 'Category code already exists. Please use a different code.';
        } else {
            // Create new category
            $stmt = $pdo->prepare("INSERT INTO master_category (code, name, status, created_by) VALUES (:code, :name, :status, :user_id)");
            $stmt->bindParam(':code', $code);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Category created successfully.';
            } else {
                $_SESSION['error'] = 'Error creating category.';
            }
        }
    } elseif ($action == 'update') {
        $id = $_POST['id'];
        
        // First check if code already exists
        $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM master_category WHERE code = :code AND id != :id");
        $check_stmt->bindParam(':code', $code);
        $check_stmt->bindParam(':id', $id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['error'] = 'Category code already exists. Please use a different code.';
        } else {
            // Update category
            $sql = "UPDATE master_category SET code = :code, name = :name, status = :status WHERE id = :id";
            if (!$is_admin) {
                $sql .= " AND created_by = :user_id";
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':code', $code);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $id);
            if (!$is_admin) {
                $stmt->bindParam(':user_id', $user_id);
            }
            
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Category updated successfully.';
            } else {
                $_SESSION['error'] = 'Error updating category.';
            }
        }
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        
        // First check if category is used in any items
        $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM master_item WHERE category_id = :id");
        $check_stmt->bindParam(':id', $id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['error'] = 'Cannot delete category. It is being used by one or more items.';
        } else {
            // Delete category
            $sql = "DELETE FROM master_category WHERE id = :id";
            if (!$is_admin) {
                $sql .= " AND created_by = :user_id";
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $id);
            if (!$is_admin) {
                $stmt->bindParam(':user_id', $user_id);
            }
            
            if ($stmt->execute() && $stmt->rowCount() > 0) {
                $_SESSION['success'] = 'Category deleted successfully.';
            } else {
                $_SESSION['error'] = 'Error deleting category or category not found.';
            }
        }
    }
    
    header("Location: categories.php");
    exit();
}

// Get all categories to the table
$categories = getUserCategories($user_id, $is_admin, $pdo);
?>

<?php include 'includes/header.php'; ?>
<h2 class="mb-4">Category Management</h2>

<div class="card shadow p-3 mb-5 bg-white bd_radius">
    <div class="card-header">
        <h5 class="mb-0">Add New Category</h5>
    </div>
    <div class="card-body">
        <form method="post" action="">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="code">Code</label>
                    <input type="text" class="form-control bd_radius" id="code" name="code" required placeholder="Enter the Category Code here">
                </div>
                <div class="form-group col-md-4">
                    <label for="name">Name</label>
                    <input type="text" class="form-control bd_radius" id="name" name="name" required placeholder="Enter the Category Name here">
                </div>
                <div class="form-group col-md-4">
                    <label for="status">Status</label>
                    <select class="form-control bd_radius" id="status" name="status">
                        <option class="bd_radius" value="Active">Active</option>
                        <option class="bd_radius" value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="glass-button-wrap-form">
                <button type="submit" class="glass-button-form">
                    <span class="text-success">Add Category</span>
                </button>
                <div class="glass-button-shadow-form"></div>                
            </div>
            <div class="glass-button-wrap-form">
                <button type="reset" class="glass-button-form">
                    <span class="text-danger">Reset</span>
                </button>
                <div class="glass-button-shadow-form"></div>                
            </div>
        </form>
    </div>
</div>

<div class="card p-3 mb-5 bg-white bd_radius">
    <div class="card-header">
        <h5 class="mb-0">Category List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped" id="categoriesTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?php echo $category['code']; ?></td>
                        <td><?php echo $category['name']; ?></td>
                        <td>
                            <span class="badge badge-<?php echo $category['status'] == 'Active' ? 'success' : 'danger'; ?>">
                                <?php echo $category['status']; ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y g:i:s A', strtotime($category['created_at'])); ?></td>
                        <td class="d-flex justify-content-around">
                            <button class="btn btn-sm btn-primary edit-category btn_radius" data-id="<?php echo $category['id']; ?>" 
                                data-code="<?php echo $category['code']; ?>" data-name="<?php echo $category['name']; ?>" 
                                data-status="<?php echo $category['status']; ?>">Edit</button>
                                
                            <form method="post" action="" class="delete-form" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                <input type="hidden" name="category_name" value="<?php echo $category['name']; ?>">
                                <button type="button" class="btn btn-sm btn-danger delete-category-btn btn_radius">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bd_radius">
            <div class="modal-header">
                <h5 class="modal-title">Edit Category</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="post" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_category_id">
                    <div class="form-group">
                        <label for="edit_code">Code</label>
                        <input type="text" class="form-control bd_radius" id="edit_code" name="code" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_name">Name</label>
                        <input type="text" class="form-control bd_radius" id="edit_name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status</label>
                        <select class="form-control bd_radius" id="edit_status" name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="glass-button-wrap-form">
                        <button type="button" class="glass-button-form" data-dismiss="modal">
                            <span class="text-secondary">Cancel</span>
                        </button>
                        <div class="glass-button-shadow-form"></div>                
                    </div>
                    <div class="glass-button-wrap-form">
                        <button type="submit" class="glass-button-form">
                            <span class="text-warning">Update Category</span>
                        </button>
                        <div class="glass-button-shadow-form"></div>                
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#categoriesTable').DataTable({
            "order": [[3, 'desc']],
            pageLength: 5
        });
        
        // Handle edit button click
        $('.edit-category').click(function() {
            var id = $(this).data('id');
            var code = $(this).data('code');
            var name = $(this).data('name');
            var status = $(this).data('status');
            
            $('#edit_category_id').val(id);
            $('#edit_code').val(code);
            $('#edit_name').val(name);
            $('#edit_status').val(status);
            
            $('#editCategoryModal').modal('show');
        });

        //confirmation before delete
        $('.delete-category-btn').click(function() {
            var form = $(this).closest('form');
            var categoryId = form.find('input[name="id"]').val();
            var categoryName = form.find('input[name="category_name"]').val();
            
            Swal.fire({
                title: 'Are you sure?',
                html: "You are about to delete the category: <b>" + categoryName + "</b>. This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
<?php include 'includes/footer.php'; ?>
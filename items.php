<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Redirect if not logged in
requireLogin();

$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Get brands and categories for dropdowns
$brands = getUserBrands($user_id, $is_admin, $pdo);
$categories = getUserCategories($user_id, $is_admin, $pdo);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand_id = sanitizeInput($_POST['brand_id']);
    $category_id = sanitizeInput($_POST['category_id']);
    $code = sanitizeInput($_POST['code']);
    $name = sanitizeInput($_POST['name']);
    $status = sanitizeInput($_POST['status']);
    $action = $_POST['action'];
    
    // Handle file upload
    $attachment = '';
    if (!empty($_FILES['attachment']['name'])) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Get the original file name and extension
        $original_file_name = basename($_FILES["attachment"]["name"]);
        $file_extension = pathinfo($original_file_name, PATHINFO_EXTENSION);
        $file_name_without_ext = pathinfo($original_file_name, PATHINFO_FILENAME);
        
        // Create a safe filename (remove special characters)
        $safe_file_name = preg_replace("/[^a-zA-Z0-9._-]/", "_", $file_name_without_ext);
        $target_file = $target_dir . $safe_file_name . '.' . $file_extension;
        
        // Check if file already exists and append a number if it does
        $counter = 1;
        while (file_exists($target_file)) {
            $target_file = $target_dir . $safe_file_name . '_' . $counter . '.' . $file_extension;
            $counter++;
        }
        
        if (move_uploaded_file($_FILES["attachment"]["tmp_name"], $target_file)) {
            $attachment = $target_file;
        }
    }
    
    if ($action == 'create') {
        // Create new item
        $stmt = $pdo->prepare("INSERT INTO master_item (brand_id, category_id, code, name, attachment, status, created_by) VALUES (:brand_id, :category_id, :code, :name, :attachment, :status, :user_id)");
        $stmt->bindParam(':brand_id', $brand_id);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':code', $code);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':attachment', $attachment);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':user_id', $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Item created successfully.';
        } else {
            $_SESSION['error'] = 'Error creating item.';
        }
    } elseif ($action == 'update') {
        $id = $_POST['id'];
        
        // If no new file uploaded, keep the existing attachment
        if (empty($attachment)) {
            $stmt = $pdo->prepare("SELECT attachment FROM master_item WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);
            $attachment = $existing_item['attachment'];
        }
        
        if (isset($_POST['delete_current_file']) && $_POST['delete_current_file'] == '1') {
            // Delete the current file from server
            if (!empty($attachment) && file_exists($attachment)) {
                unlink($attachment);
            }
            $attachment = ''; // Set attachment to empty
        }
        
        // Update item
        $sql = "UPDATE master_item SET brand_id = :brand_id, category_id = :category_id, code = :code, name = :name, attachment = :attachment, status = :status WHERE id = :id";
        if (!$is_admin) {
            $sql .= " AND created_by = :user_id";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':brand_id', $brand_id);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':code', $code);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':attachment', $attachment);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        if (!$is_admin) {
            $stmt->bindParam(':user_id', $user_id);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Item updated successfully.';
        } else {
            $_SESSION['error'] = 'Error updating item.';
        }
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        
        // First, get the attachment path to delete the file
        $stmt = $pdo->prepare("SELECT attachment FROM master_item WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete the file from server if it exists
        if (!empty($item['attachment']) && file_exists($item['attachment'])) {
            unlink($item['attachment']);
        }
        
        // Delete item
        $sql = "DELETE FROM master_item WHERE id = :id";
        if (!$is_admin) {
            $sql .= " AND created_by = :user_id";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        if (!$is_admin) {
            $stmt->bindParam(':user_id', $user_id);
        }
        
        if ($stmt->execute() && $stmt->rowCount() > 0) {
            $_SESSION['success'] = 'Item deleted successfully.';
        } else {
            $_SESSION['error'] = 'Error deleting item or item not found.';
        }
    }
    
    header("Location: items.php");
    exit();
}

// Get all items
$items = getUserItems($user_id, $is_admin, $pdo);

// Get active brands and categories for dropdowns
$brands = getUserActiveBrands($user_id, $is_admin, $pdo);
$categories = getUserActiveCategories($user_id, $is_admin, $pdo);
?>

<?php include 'includes/header.php'; ?>
<h2 class="mb-4">Item Management</h2>

<div class="card mb-4 shadow p-3 mb-5 bd_radius">
    <div class="card-header">
        <h5 class="mb-0">Add New Item</h5>
    </div>
    <div class="card-body">
        <form method="post" action="" enctype="multipart/form-data" id="itemForm">
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="brand_id">Brand</label>
                    <select class="form-control bd_radius" id="brand_id" name="brand_id" required>
                        <option selected disabled value="">Select Brand</option>
                        <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo $brand['id']; ?>"><?php echo $brand['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="category_id">Category</label>
                    <select class="form-control bd_radius" id="category_id" name="category_id" required>
                        <option selected disabled value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-2">
                    <label for="code">Code</label>
                    <input type="text" class="form-control bd_radius" id="code" name="code" placeholder="Enter the Item Code here" required>
                </div>
                <div class="form-group col-md-2">
                    <label for="name">Name</label>
                    <input type="text" class="form-control bd_radius" id="name" name="name" placeholder="Enter the Item Name here" required>
                </div>
                <div class="form-group col-md-2">
                    <label for="status">Status</label>
                    <select class="form-control bd_radius" id="status" name="status">
                        <option value="Active" selected>Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="attachment">Attachment</label>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="attachment" name="attachment">
                        <label class="custom-file-label bd_radius" for="attachment" id="attachmentLabel">Choose file</label>
                    </div>
                </div>
            </div>
            <div class="glass-button-wrap-form">
                <button type="submit" class="glass-button-form">
                    <span class="text-success">Add Item</span>
                </button>
                <div class="glass-button-shadow-form"></div>                
            </div>
            <div class="glass-button-wrap-form">
                <button type="reset" class="glass-button-form" id="resetButton">
                    <span class="text-danger">Reset</span>
                </button>
                <div class="glass-button-shadow-form"></div>                
            </div>
        </form>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm bd_radius">
            <div class="card-body py-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold">Export Items:</span>
                    <div>
                        <a href="export_items.php?format=csv" class="btn btn-success btn-sm bd_radius mr-2">
                            <i class="fa fa-download"></i> CSV
                        </a>
                        <a href="export_items.php?format=xls" class="btn btn-success btn-sm bd_radius mr-2">
                            <i class="fa fa-download"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card p-3 mb-5 bd_radius">
    <div class="card-header">
        <h5 class="mb-0">Item List</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped" id="itemsTable">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Attachment</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo $item['code']; ?></td>
                        <td><?php echo $item['name']; ?></td>
                        <td><?php echo $item['brand_name']; ?></td>
                        <td><?php echo $item['category_name']; ?></td>
                        <td>
                            <?php if (!empty($item['attachment'])): ?>
                            <a href="<?php echo $item['attachment']; ?>" target="_blank">View File</a>
                            <?php else: ?>
                            No file
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $item['status'] == 'Active' ? 'success' : 'danger'; ?>">
                                <?php echo $item['status']; ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y g:i:s A', strtotime($item['created_at'])); ?></td>
                        <td class="d-flex justify-content-around">
                            <button class="btn btn-sm btn-primary edit-item btn_radius" data-id="<?php echo $item['id']; ?>" 
                                data-brand_id="<?php echo $item['brand_id']; ?>" data-category_id="<?php echo $item['category_id']; ?>"
                                data-code="<?php echo $item['code']; ?>" data-name="<?php echo $item['name']; ?>" 
                                data-status="<?php echo $item['status']; ?>" data-attachment="<?php echo $item['attachment']; ?>">Edit</button>
                                
                            <form method="post" action="" data-delete-form style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-danger btn_radius">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Item Modal -->
<div class="modal fade" id="editItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bd_radius">
            <div class="modal-header">
                <h5 class="modal-title">Edit Item</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form method="post" action="" enctype="multipart/form-data" id="editItemForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_item_id">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="edit_brand_id">Brand</label>
                            <select class="form-control bd_radius" id="edit_brand_id" name="brand_id" required>
                                <option selected disabled value="">Select Brand</option>
                                <?php foreach ($brands as $brand): ?>
                                <option value="<?php echo $brand['id']; ?>"><?php echo $brand['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="edit_category_id">Category</label>
                            <select class="form-control bd_radius" id="edit_category_id" name="category_id" required>
                                <option selected disabled value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control bd_radius" id="edit_code" name="code" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="edit_name">Name</label>
                            <input type="text" class="form-control bd_radius" id="edit_name" name="name" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="edit_status">Status</label>
                            <select class="form-control bd_radius" id="edit_status" name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="edit_attachment">Attachment</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input bd_radius" id="edit_attachment" name="attachment">
                                <label class="custom-file-label bd_radius" for="edit_attachment" id="editAttachmentLabel">Choose file</label>
                            </div>
                            <div class="d-flex flex-row mt-2">
                                <small class="form-text text-muted mr-sm-2" id="current_attachment"></small>
                                <div id="deleteFileSection" class="mt-3 my-2 my-sm-0">
                                    <input type="hidden" name="delete_current_file" id="deleteCurrentFile" value="0">
                                    <button type="button" class="btn btn-danger" id="deleteFileButton">
                                        <i class="fa fa-trash" aria-hidden="true"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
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
                            <span class="text-warning">Update Item</span>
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
    $('#itemsTable').DataTable({
        "order": [[6, 'desc']],
            pageLength: 5
    });
    
    // Handle edit button click
    $('.edit-item').click(function() {
        var id = $(this).data('id');
        var brand_id = $(this).data('brand_id');
        var category_id = $(this).data('category_id');
        var code = $(this).data('code');
        var name = $(this).data('name');
        var status = $(this).data('status');
        var attachment = $(this).data('attachment');
        
        $('#edit_item_id').val(id);
        $('#edit_brand_id').val(brand_id);
        $('#edit_category_id').val(category_id);
        $('#edit_code').val(code);
        $('#edit_name').val(name);
        $('#edit_status').val(status);
        
        // Reset the file input label in edit modal
        $('#editAttachmentLabel').removeClass("selected").html("Choose file");
        $('#deleteCurrentFile').val('0');
        $('#deleteFileButton').removeClass('btn-success').addClass('btn-danger').html('<i class="fa fa-trash"></i> Delete');
        
        if (attachment) {
            // Show current file and delete button
            $('#current_attachment').html('Current file: <a href="' + attachment + '" target="_blank">' + attachment.split('/').pop() + '</a>');
            $('#deleteFileSection').show();
        } else {
            $('#current_attachment').html('No file attached yet');
            $('#deleteFileSection').hide();
        }
        
        $('#editItemModal').modal('show');
    });

    // Handle delete file button click
    $('#deleteFileButton').on('click', function() {
        if ($('#deleteCurrentFile').val() == '0') {
            // ask for confirmation
            Swal.fire({
                title: 'Are you sure?',
                text: "This will delete the current file. This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $('#deleteCurrentFile').val('1');
                    $('#deleteFileButton').removeClass('btn-danger').addClass('btn-success').html('<i class="fa fa-check"></i> File will be deleted');
                    $('#current_attachment').html('<span class="text-danger">Now, Click the update button to delete file</span>');
                }
            });
        } else {
            // cancel deletion
            $('#deleteCurrentFile').val('0');
            $('#deleteFileButton').removeClass('btn-success').addClass('btn-danger').html('<i class="fa fa-trash"></i> Delete Current File');
            
            var attachment = $('#edit_item_id').data('attachment');
            if (attachment) {
                $('#current_attachment').html('Current file: <a href="' + attachment + '" target="_blank">' + attachment.split('/').pop() + '</a>');
            } else {
                $('#current_attachment').html('No file attached yet');
                $('#deleteFileSection').hide();
            }
        }
    });

    // Reset delete file flag when modal is closed
    $('#editItemModal').on('hidden.bs.modal', function () {
        $('#editItemForm')[0].reset();
        $('#editAttachmentLabel').removeClass("selected").html("Choose file");
        $('#current_attachment').html('');
        $('#deleteCurrentFile').val('0');
        $('#deleteFileSection').hide();
    });

    // Store attachment data when opening modal
    $(document).on('click', '.edit-item', function() {
        var attachment = $(this).data('attachment');
        $('#edit_item_id').data('attachment', attachment);
    });

    // Handle file input change Show file name
    $('#attachment, #edit_attachment').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        var label = $(this).siblings('.custom-file-label');
        if (fileName) {
            label.addClass("selected").html(fileName);
        } else {
            label.removeClass("selected").html("Choose file");
        }
    });

    // Handle reset button click
    $('#resetButton').on('click', function() {
        // Reset the form
        $('#itemForm')[0].reset();
        
        // Reset the file input label
        $('#attachmentLabel').removeClass("selected").html("Choose file");
        
        // Reset the status to Active
        $('#status').val('Active');
        
        // Reset other select dropdowns
        $('#brand_id, #category_id').val('').trigger('change');
    });
});
</script>
<?php include 'includes/footer.php'; ?>
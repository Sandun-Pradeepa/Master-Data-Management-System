<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Redirect if not logged in
requireLogin();

// Get user data
$user_id = $_SESSION['user_id'];
$is_admin = isAdmin();

// Get counts for dashboard
$brands_count = count(getUserBrands($user_id, $is_admin, $pdo));
$categories_count = count(getUserCategories($user_id, $is_admin, $pdo));
$items_count = count(getUserItems($user_id, $is_admin, $pdo));
?>

<?php include 'includes/header.php'; ?>
<h2 class="mb-4">Dashboard</h2>

<div class="row">
    <div class="col-md-4">
        <div class="card text-white bg-primary shadow p-3 mb-5 bd_radius">
            <div class="card-body">
                <h5 class="card-title">Brands</h5>
                <p class="card-text display-4"><?php echo $brands_count; ?></p>
                <a href="brands.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-success shadow p-3 mb-5 bd_radius">
            <div class="card-body">
                <h5 class="card-title">Categories</h5>
                <p class="card-text display-4"><?php echo $categories_count; ?></p>
                <a href="categories.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-info shadow p-3 mb-5 bd_radius">
            <div class="card-body">
                <h5 class="card-title">Items</h5>
                <p class="card-text display-4"><?php echo $items_count; ?></p>
                <a href="items.php" class="text-white">View Details <i class="fa fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card p-3 mb-5 bd_radius">
            <div class="card-header">
                <h5 class="mb-0">Recent Items</h5>
            </div>
            <div class="card-body">
                <?php
                $items = getUserItems($user_id, $is_admin, $pdo);
                $recent_items = array_slice($items, 0, 5);
                ?>
                
                <?php if (count($recent_items) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped" id="recentItemsTable">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_items as $item): ?>
                            <tr>
                                <td><?php echo $item['code']; ?></td>
                                <td><?php echo $item['name']; ?></td>
                                <td><?php echo $item['brand_name']; ?></td>
                                <td><?php echo $item['category_name']; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $item['status'] == 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo $item['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p class="text-center">No items found yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('#recentItemsTable').DataTable({
        "order" : [[0, 'desc']],
            pageLength: 5
    });
})
</script>
<?php
// Sanitize input data
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Get brands
function getUserBrands($user_id, $is_admin = false, $pdo) {
    $sql = "SELECT * FROM master_brand";
    if (!$is_admin) {
        $sql .= " WHERE created_by = :user_id";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    if (!$is_admin) {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get categories
function getUserCategories($user_id, $is_admin = false, $pdo) {
    $sql = "SELECT * FROM master_category";
    if (!$is_admin) {
        $sql .= " WHERE created_by = :user_id";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    if (!$is_admin) {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get items
function getUserItems($user_id, $is_admin = false, $pdo) {
    $sql = "SELECT i.*, b.name as brand_name, c.name as category_name 
            FROM master_item i 
            LEFT JOIN master_brand b ON i.brand_id = b.id 
            LEFT JOIN master_category c ON i.category_id = c.id";
    if (!$is_admin) {
        $sql .= " WHERE i.created_by = :user_id";
    }
    $sql .= " ORDER BY i.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    if (!$is_admin) {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get active brands for dropdowns
function getUserActiveBrands($user_id, $is_admin = false, $pdo) {
    $sql = "SELECT * FROM master_brand WHERE status = 'Active'";
    if (!$is_admin) {
        $sql .= " AND created_by = :user_id";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    if (!$is_admin) {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get active categories for dropdowns
function getUserActiveCategories($user_id, $is_admin = false, $pdo) {
    $sql = "SELECT * FROM master_category WHERE status = 'Active'";
    if (!$is_admin) {
        $sql .= " AND created_by = :user_id";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    if (!$is_admin) {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
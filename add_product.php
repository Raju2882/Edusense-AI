<?php require_once 'frontend/includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg">
            <div class="card-body">
                <h3 class="card-title text-center mb-4">Add Product Details</h3>

                <?php
                // Display alerts for success or error messages
                if (isset($_GET['error'])):
                    $error_messages = [
                        'emptyfields' => 'Please fill in all fields.',
                        'invalidcode' => 'Product code must be alphanumeric and unique.',
                        'invalidquantity' => 'Quantity must be a positive integer.',
                        'invaliddate' => 'Date of manufacture cannot be in the future.',
                        'dberror' => 'A database error occurred. Please try again later.',
                        'duplicatecode' => 'Product code already exists.'
                    ];
                    $error_key = $_GET['error'];
                    $message = $error_messages[$error_key] ?? 'An unknown error occurred.';
                ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <?php if (isset($_GET['success']) && $_GET['success'] == 'added'): ?>
                    <div class="alert alert-success">Product added successfully!</div>
                <?php endif; ?>

                <form action="backend/php/add-product-handler.php" method="POST">
                    <div class="mb-3">
                        <label for="code" class="form-label">Product Code</label>
                        <input type="text" class="form-control" id="code" name="code" required placeholder="Enter unique product code">
                    </div>
                    <div class="mb-3">
                        <label for="date_of_manufacture" class="form-label">Date of Manufacture</label>
                        <input type="date" class="form-control" id="date_of_manufacture" name="date_of_manufacture" required>
                    </div>
                    <div class="mb-3">
                        <label for="quantity" class="form-label">Quantity</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" required placeholder="Enter quantity">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'frontend/includes/footer.php'; ?>

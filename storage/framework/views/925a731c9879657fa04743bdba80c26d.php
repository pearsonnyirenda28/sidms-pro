<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Password Protected File</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="max-w-md mx-auto mt-20 bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4">Password Required</h2>
        <p>This file is password protected. Please enter the password to download.</p>
        <form method="POST" action="<?php echo e(route('files.public-download', $token)); ?>" class="mt-4">
            <?php echo csrf_field(); ?>
            <input type="password" name="password" class="w-full border p-2 rounded" placeholder="Password">
            <button type="submit" class="mt-3 w-full bg-blue-600 text-white p-2 rounded">Submit</button>
        </form>
    </div>
</body>
</html><?php /**PATH C:\xampp\htdocs\sidms-pro\resources\views/public-file-password.blade.php ENDPATH**/ ?>